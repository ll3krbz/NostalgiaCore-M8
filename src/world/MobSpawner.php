<?php

class MobSpawner{
	public static $spawnAnimals = false, $spawnMobs = false, $maxMobsNearPlayerAtOnce = 28;
	private $server;
	public $level;
	public $totalMobsPerPlayer;
	public $playerAffectedEIDS = [];
	public $entityAffectedPlayers = [];
	public static $MOB_LIMIT = 70;

	public function __construct(Level $level){
		$this->server = ServerAPI::request();
		$this->level = $level;
	}

	public function countEntities(){
		return $this->level->totalMobsAmount;
	}

	public function checkDespawn(Living $living){
		if(!isset($this->entityAffectedPlayers[$living->eid])){
			return false;
		}
		$playerID = $this->entityAffectedPlayers[$living->eid];
		$player = $this->level->entityList[$playerID] ?? false;
		if($player === false){
			return true;
		}
		$diffX = $living->x - $player->x;
		$diffZ = $living->z - $player->z;
		$dist = $diffX * $diffX + $diffZ * $diffZ;
		if($dist <= 512){
			return false;
		}
		return $dist > 4096 || mt_rand($dist, 4096) == $dist;
	}

	public function handle(){
		if($this->countEntities() > self::$MOB_LIMIT || count($this->level->players) <= 0){
			return false;
		}
		$this->totalMobsPerPlayer = min(ceil(self::$MOB_LIMIT / count($this->level->players)), self::$maxMobsNearPlayerAtOnce);
		return $this->spawnMobs();
	}

	private function pickAnimalForPos($x, $z){
		if($this->level->generator instanceof InfiniteGenerator && $this->level->generator->biomeSource !== null){
			$b = $this->level->generator->biomeSource->getBiome($x, $z);
			if($b === Biome::$tundra || $b === Biome::$iceDesert || $b === Biome::$icePeaks){
				return mt_rand(0, 1) === 0 ? MOB_POLAR_BEAR : MOB_SHEEP;
			}
			if($b === Biome::$taiga){
				$pool = [MOB_WOLF, MOB_FOX, MOB_SHEEP, MOB_PIG];
				return $pool[mt_rand(0, 3)];
			}
			if($b === Biome::$jungle || $b === Biome::$rainForest || $b === Biome::$equatorialRainforest){
				$pool = [MOB_OCELOT, MOB_CHICKEN, MOB_PIG, MOB_COW];
				return $pool[mt_rand(0, 3)];
			}
			if($b === Biome::$swampLand){
				$pool = [MOB_FROG, MOB_PIG, MOB_CHICKEN];
				return $pool[mt_rand(0, 2)];
			}
			if($b === Biome::$forest || $b === Biome::$birchForest || $b === Biome::$seasonalForest){
				$pool = [MOB_WOLF, MOB_FOX, MOB_COW, MOB_PIG, MOB_SHEEP, MOB_CHICKEN];
				return $pool[mt_rand(0, 5)];
			}
			if($b === Biome::$ocean){
				return MOB_TURTLE;
			}
		}
		return mt_rand(MOB_CHICKEN, MOB_SHEEP);
	}

	private function pickWaterMob(){
		$pool = [MOB_SQUID, MOB_COD, MOB_SALMON, MOB_PUFFERFISH, MOB_TROPICAL_FISH];
		return $pool[mt_rand(0, 4)];
	}

	private function pickMonsterForPos($x, $z){
		$r = mt_rand(1, 100);
		if($r <= 8){
			$b = $this->level->generator instanceof InfiniteGenerator && $this->level->generator->biomeSource !== null
				? $this->level->generator->biomeSource->getBiome($x, $z)
				: null;
			if($b === Biome::$swampLand || $b === Biome::$mushroom){
				return MOB_SLIME;
			}
			$r = mt_rand(9, 100);
		}
		if($r <= 14) return MOB_ZOMBIE;
		return mt_rand(MOB_ZOMBIE, MOB_SPIDER);
	}

	public function spawnMobs(){
		$phase = $this->server->api->time->getPhase($this->level);
		$isDay = ($phase == "day" || $phase == "sunrise");
		$isNight = ($phase == "night" || $phase == "sunset");

		$mode = 0;
		if(self::$spawnAnimals && $isDay){
			$mode = mt_rand(0, 2) === 0 ? 3 : 1;
		}elseif(self::$spawnMobs && $isNight && $this->server->difficulty > 0){
			$mode = 2;
		}else{
			return false;
		}

		foreach($this->level->players as $player){
			for($attempt = 0; $attempt < 4; ++$attempt){
				if(isset($this->playerAffectedEIDS[$player->entity->eid]) && count($this->playerAffectedEIDS[$player->entity->eid]) > $this->totalMobsPerPlayer){
					break;
				}

				$x = mt_rand((int)floor($player->entity->x - 32), (int)ceil($player->entity->x + 32));
				$z = mt_rand((int)floor($player->entity->z - 32), (int)ceil($player->entity->z + 32));
				$diffX = $x - $player->entity->x;
				$diffZ = $z - $player->entity->z;
				$dist = $diffX * $diffX + $diffZ * $diffZ;
				if($dist < 768){
					continue;
				}

				if($mode === 1){
					$type = $this->pickAnimalForPos($x, $z);
					$baby = false;
					$grassOnly = ($type !== MOB_POLAR_BEAR && $type !== MOB_TURTLE);
				}elseif($mode === 3){
					$type = $this->pickWaterMob();
					$baby = 2;
					$grassOnly = false;
				}else{
					$type = $this->pickMonsterForPos($x, $z);
					$baby = 2;
					$grassOnly = false;
				}

				$cnt = ($mode === 2) ? 1 : mt_rand(1, 3);
				if($type === MOB_WOLF || $type === MOB_FOX || $type === MOB_OCELOT){
					$cnt = 1;
				}
				for($i = 0; $i < $cnt; ++$i){
					$xMob = $x + mt_rand(-3, 3);
					$zMob = $z + mt_rand(-3, 3);

					if($mode === 3){
						$y = $this->getSafeWaterY($xMob, $zMob);
					}else{
						$isMonster = ($mode === 2);
						$y = $this->getSafeY($xMob, $zMob, $grassOnly, $isMonster && $type !== MOB_SPIDER && $type !== MOB_SLIME, $isMonster);
					}
					if(!$y || $y < 0){
						continue;
					}

					$data = $this->genPosData($xMob, $y + 0.5, $zMob);
					if($baby !== 2) $data["IsBaby"] = $baby;

					$e = $this->server->api->entity->add($this->level, ENTITY_MOB, $type, $data);
					if($e instanceof Entity){
						$this->server->api->entity->spawnToAll($e);
						if(!isset($this->playerAffectedEIDS[$player->entity->eid])){
							$this->playerAffectedEIDS[$player->entity->eid] = [$e->eid => true];
						}else{
							$this->playerAffectedEIDS[$player->entity->eid][$e->eid] = true;
						}
						$this->entityAffectedPlayers[$e->eid] = $player->entity->eid;
					}
				}
			}
		}

		return true;
	}

	private function genPosData($x, $y, $z){
		return [
			"x" => $x + 0.5,
			"y" => $y,
			"z" => $z + 0.5
		];
	}

	protected function getSafeWaterY($x, $z){
		for($y = 63; $y >= 30; --$y){
			$b = $this->level->level->getBlockID($x, $y, $z);
			if($b === WATER || $b === STILL_WATER){
				$above = $this->level->level->getBlockID($x, $y + 1, $z);
				if($above === WATER || $above === STILL_WATER || $above === AIR){
					return $y;
				}
			}
		}
		return -1;
	}

	protected function getSafeY($x, $z, $grassOnly = false, $highMob = false, $isMonster = false){
		$allowed = [];
		for($y = 1; $y < 126; ++$y){
			$b = $this->level->level->getBlockID($x, $y, $z);
			$b2 = $this->level->level->getBlockID($x, $y + 1, $z);
			$b1 = $this->level->level->getBlockID($x, $y - 1, $z);
			if(
				!StaticBlock::getIsSolid($b) && !StaticBlock::getIsLiquid($b) &&
				(StaticBlock::getIsSolid($b1) && (!$grassOnly || $b1 === GRASS || $b1 === SNOW_BLOCK || $b1 === SAND) &&
				(!$highMob || (!StaticBlock::getIsSolid($b2) && !StaticBlock::getIsLiquid($b2))))
			){
				if($isMonster && $this->level->getRawBrightness($x, $y, $z) > 8){
					continue;
				}
				$allowed[] = $y;
			}
		}
		return empty($allowed) ? -1 : $allowed[mt_rand(0, count($allowed) - 1)];
	}
}
