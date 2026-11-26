<?php

class FireBlock extends FlowableBlock implements LightingBlock{
	public static $blockID;
	public static $flammability = [];
	public static $fireCatchingChance = [];
	public static $fireEnabled = true;
	public static $fireSpreadEnabled = true;
	private static $initialized = false;
	
	public function __construct($meta = 0){
		parent::__construct(FIRE, $meta, "Fire");
		$this->isReplaceable = true;
		$this->breakable = false;
		$this->isFullBlock = true;
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->material = Material::$fire;
		$this->lightEmission = 15;
	}
	public static function getAABB(Level $level, $x, $y, $z){
		return null;
	}
	public static function setFlammabilityAndCatchingChance($blockID, $flammability, $v){
		self::$flammability[$blockID] = $flammability;
		self::$fireCatchingChance[$blockID] = $v;
	}
	
	public static function canBurn(Level $level, $x, $y, $z){
		return self::$flammability[$level->level->getBlockID($x, $y, $z)] > 0;
	}
	
	public static function init(){
		if(self::$initialized) return;
		self::$initialized = true;
		$server = ServerAPI::request();
		if($server !== false && isset($server->extraprops)){
			self::$fireEnabled = (bool)$server->extraprops->get("enable-fire");
			self::$fireSpreadEnabled = (bool)$server->extraprops->get("enable-fire-spread");
		}
		$defaults = [
			"PLANKS" => [5, 20], "WOOD" => [5, 5], "LEAVES" => [30, 60], "WOOL" => [30, 60],
			"TNT" => [15, 100], "BOOKSHELF" => [30, 20], "FENCE" => [5, 20], "WOODEN_STAIRS" => [5, 20],
			"BIRCH_WOODEN_STAIRS" => [5, 20], "SPRUCE_WOODEN_STAIRS" => [5, 20], "JUNGLE_WOODEN_STAIRS" => [5, 20],
			"COAL_BLOCK" => [5, 5], "HAY_BALE" => [60, 20], "CARPET" => [60, 20],
			"WOOD_SLAB" => [5, 20], "DOUBLE_WOOD_SLAB" => [5, 20],
			"VINES" => [15, 100], "DEAD_BUSH" => [60, 100],
		];
		foreach($defaults as $name => $v){
			if(defined($name)){
				self::setFlammabilityAndCatchingChance(constant($name), $v[0], $v[1]);
			}
		}
	}

	private static function canPlaceFireAt(Level $level, $x, $y, $z){
		self::init();
		if($y < 0 || $y > 127) return false;
		[$id, $meta] = $level->level->getBlock($x, $y, $z);
		if($id !== AIR && $id !== FIRE) return false;
		if(StaticBlock::getIsSolid($level->level->getBlockID($x, $y - 1, $z))) return true;
		foreach([[1,0,0],[-1,0,0],[0,1,0],[0,-1,0],[0,0,1],[0,0,-1]] as $d){
			if(self::canBurn($level, $x + $d[0], $y + $d[1], $z + $d[2])) return true;
		}
		return false;
	}

	public static function onRandomTick(Level $level, $x, $y, $z){
		self::init();
		if(!self::$fireEnabled){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
			return;
		}
		if($level->level->getBlockID($x, $y - 1, $z) !== NETHERRACK && mt_rand(0, 2) === 0){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
		}
	}

	public static function onPlace(Level $level, $x, $y, $z){
		self::init();
		if(!self::$fireEnabled){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
			return;
		}
		ServerAPI::request()->api->block->scheduleBlockUpdateXYZ($level, $x, $y, $z, BLOCK_UPDATE_SCHEDULED, 30);
	}

	public function getDrops(Item $item, Player $player){
		return array();
	}
	public function getMaxLightValue(){
		return 15;
	}

	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		self::init();
		if(!self::$fireEnabled){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
			return;
		}
		if(!self::canPlaceFireAt($level, $x, $y, $z)){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
		}
	}

	public static function onUpdate(Level $level, $x, $y, $z, $type){
		if($type !== BLOCK_UPDATE_SCHEDULED) return;
		self::init();
		if(!self::$fireEnabled){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
			return;
		}

		[$id, $meta] = $level->level->getBlock($x, $y, $z);
		if($id !== FIRE){
			return;
		}
		$idBelow = $level->level->getBlockID($x, $y - 1, $z);
		$alwaysBurn = ($idBelow === NETHERRACK);

		if(!$alwaysBurn && !self::canPlaceFireAt($level, $x, $y, $z)){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
			return;
		}

		if($meta < 15){
			$newMeta = min(15, $meta + mt_rand(0, 2) + 1);
			if($newMeta !== $meta){
				$level->fastSetBlockUpdate($x, $y, $z, $id, $newMeta);
				$meta = $newMeta;
			}
		}

		$chance = self::$fireCatchingChance[$idBelow] ?? 0;
		if($chance > 0 && mt_rand(0, 249) < ($chance + ($meta * 2))){
			if($idBelow === TNT){
				$level->fastSetBlockUpdate($x, $y - 1, $z, 0, 0, true);
				$server = ServerAPI::request();
				$e = $server->api->entity->add($level, ENTITY_OBJECT, OBJECT_PRIMEDTNT, ["x" => $x + 0.5, "y" => $y - 0.5, "z" => $z + 0.5, "power" => 4, "fuse" => 80]);
				if($e instanceof Entity) $server->api->entity->spawnToAll($e);
			}else{
				$level->fastSetBlockUpdate($x, $y - 1, $z, 0, 0, true);
			}
		}

		if(self::$fireSpreadEnabled){
			foreach([[1,0,0],[-1,0,0],[0,1,0],[0,-1,0],[0,0,1],[0,0,-1]] as $d){
				$tx = $x + $d[0]; $ty = $y + $d[1]; $tz = $z + $d[2];
				$tid = $level->level->getBlockID($tx, $ty, $tz);
				$burnChance = self::$fireCatchingChance[$tid] ?? 0;
				if($burnChance > 0 && mt_rand(0, 299) < $burnChance){
					if($tid === TNT){
						$level->fastSetBlockUpdate($tx, $ty, $tz, 0, 0, true);
						$server = ServerAPI::request();
						$e = $server->api->entity->add($level, ENTITY_OBJECT, OBJECT_PRIMEDTNT, ["x" => $tx + 0.5, "y" => $ty + 0.5, "z" => $tz + 0.5, "power" => 4, "fuse" => 80]);
						if($e instanceof Entity) $server->api->entity->spawnToAll($e);
					}else{
						$level->fastSetBlockUpdate($tx, $ty, $tz, 0, 0, true);
						if(self::canPlaceFireAt($level, $tx, $ty, $tz)){
							$level->fastSetBlockUpdate($tx, $ty, $tz, FIRE, 0, true);
							ServerAPI::request()->api->block->scheduleBlockUpdateXYZ($level, $tx, $ty, $tz, BLOCK_UPDATE_SCHEDULED, 30 + mt_rand(0, 10));
						}
					}
				}elseif($tid === AIR && self::canPlaceFireAt($level, $tx, $ty, $tz) && mt_rand(0, 499) < 20){
					$level->fastSetBlockUpdate($tx, $ty, $tz, FIRE, 0, true);
					ServerAPI::request()->api->block->scheduleBlockUpdateXYZ($level, $tx, $ty, $tz, BLOCK_UPDATE_SCHEDULED, 30 + mt_rand(0, 10));
				}
			}
		}

		if(!$alwaysBurn && $meta >= 15 && mt_rand(0, 4) === 0){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
			return;
		}

		ServerAPI::request()->api->block->scheduleBlockUpdateXYZ($level, $x, $y, $z, BLOCK_UPDATE_SCHEDULED, 30 + mt_rand(0, 9));
	}

	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if(!self::$fireEnabled){
			return false;
		}
		parent::place($item, $player, $block, $target, $face, $fx, $fy, $fz);
		$this->level->scheduleBlockUpdate($this, 30, BLOCK_UPDATE_SCHEDULED);
	}
}