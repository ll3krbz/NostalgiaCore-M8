<?php

class Wolf extends Animal{
	const TYPE = MOB_WOLF;
	public $tame = false;
	public $sitting = false;
	public $angry = false;
	public $owner = "";

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.6, 0.8);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->tame = !empty($this->data["Tame"]);
		$this->sitting = !empty($this->data["Sitting"]);
		$this->angry = !empty($this->data["Angry"]);
		$this->owner = (string)($this->data["Owner"] ?? "");
		$this->setHealth($this->data["Health"] ?? ($this->tame ? 20 : 8), "generic", allowHarm: false);
		$this->setName("Wolf");
		$this->setSpeed(0.3);

		$this->ai->addTask(new TaskRandomWalk(1.0));
		$this->ai->addTask(new TaskLookAtPlayer(6));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskMate(1.0));
		$this->ai->addTask(new TaskFollowParent(1.1));
		$this->ai->addTask(new TaskFollowOwner(1.2));
	}

	public function isFood($id){
		return $id === RAW_BEEF || $id === STEAK || $id === RAW_PORKCHOP || $id === COOKED_PORKCHOP || $id === RAW_CHICKEN || $id === COOKED_CHICKEN;
	}

	public function interactWith(Entity $e, $action){
		if($e->isPlayer() && $action === InteractPacket::ACTION_HOLD){
			$slot = $e->player->getHeldItem();
			if(!$this->tame && $slot->getID() === BONE){
				$e->player->consumeSingleItem();
				if(mt_rand(0, 2) === 0){
					$this->tame = true;
					$this->angry = false;
					$this->sitting = true;
					$this->owner = $e->player->iusername;
					$this->setHealth(20, "generic", true, false);
					$this->updateMetadata();
				}
				return true;
			}elseif($this->tame){
				if($this->isFood($slot->getID()) && $this->getHealth() < 20){
					$e->player->consumeSingleItem();
					$this->heal(4, "feeding");
					return true;
				}
				if($this->owner === "" || $this->owner === $e->player->iusername){
					$this->sitting = !$this->sitting;
					$this->updateMetadata();
					return true;
				}
			}
		}
		return parent::interactWith($e, $action);
	}

	public function attackEntity($entity, $distance){
		if($distance < 2.0 && $entity->boundingBox->maxY > $this->boundingBox->minY && $entity->boundingBox->minY < $this->boundingBox->maxY){
			$entity->harm($this->tame ? 4 : 2, $this->eid);
			return true;
		}
		return false;
	}

	public function updateEntityMovement(){
		if($this->sitting){
			$this->moveForward = 0;
			$this->moveStrafing = 0;
			$this->speedX *= 0.5;
			$this->speedZ *= 0.5;
			$this->speedY -= 0.08;
			$this->move($this->speedX, $this->speedY, $this->speedZ);
			$this->speedY *= 0.98;
			return;
		}
		if($this->tame && $this->target instanceof Entity){
			if($this->target->dead || $this->target->closed || ($this->target->isPlayer() && (($this->target->player->gamemode & 0x01) === CREATIVE || $this->target->player->gamemode === SPECTATOR))){
				$this->target = false;
			}else{
				$dist = $this->distanceSquared($this->target);
				if($dist > 256){
					$this->target = false;
				}else{
					$this->ai->mobController->setLookPosition($this->target->x, $this->target->y + $this->target->getEyeHeight(), $this->target->z, 10, $this->getVerticalFaceSpeed());
					$this->ai->mobController->setMovingTarget($this->target->x, $this->target->y, $this->target->z, 1.2);
					if($dist < 4.0 && (!isset($this->attackCounter) || $this->attackCounter <= 0)){
						if($this->attackEntity($this->target, sqrt($dist))) $this->attackCounter = 20;
					}
				}
			}
		}
		if(isset($this->attackCounter) && $this->attackCounter > 0) --$this->attackCounter;
		parent::updateEntityMovement();
	}

	public function getMetadata(){
		$d = parent::getMetadata();
		$flags = 0;
		if($this->sitting) $flags |= 1;
		if($this->angry) $flags |= 2;
		if($this->tame) $flags |= 4;
		$d[16]["value"] = $flags;
		return $d;
	}

	public function createSaveData(){
		$data = parent::createSaveData();
		$data["Tame"] = $this->tame ? 1 : 0;
		$data["Sitting"] = $this->sitting ? 1 : 0;
		$data["Angry"] = $this->angry ? 1 : 0;
		$data["Owner"] = $this->owner;
		return $data;
	}
}

class Ocelot extends Animal{
	const TYPE = MOB_OCELOT;
	public $tame = false;
	public $sitting = false;
	public $owner = "";

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.6, 0.7);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->tame = !empty($this->data["Tame"]);
		$this->sitting = !empty($this->data["Sitting"]);
		$this->owner = (string)($this->data["Owner"] ?? "");
		$this->setHealth($this->data["Health"] ?? ($this->tame ? 20 : 10), "generic", allowHarm: false);
		$this->setName("Ocelot");
		$this->setSpeed(0.32);

		$this->ai->addTask(new TaskRandomWalk(1.0));
		$this->ai->addTask(new TaskLookAtPlayer(6));
		$this->ai->addTask(new TaskPanic(1.5));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskTempt(1.0));
		$this->ai->addTask(new TaskMate(1.0));
		$this->ai->addTask(new TaskFollowParent(1.1));
		$this->ai->addTask(new TaskFollowOwner(1.2));
	}

	public function isFood($id){
		return $id === RAW_FISH || $id === RAW_SALMON || $id === CLOWNFISH;
	}

	public function interactWith(Entity $e, $action){
		if($e->isPlayer() && $action === InteractPacket::ACTION_HOLD){
			$slot = $e->player->getHeldItem();
			if(!$this->tame && $this->isFood($slot->getID())){
				$e->player->consumeSingleItem();
				if(mt_rand(0, 2) === 0){
					$this->tame = true;
					$this->sitting = true;
					$this->owner = $e->player->iusername;
					$this->setHealth(20, "generic", true, false);
					$this->updateMetadata();
				}
				return true;
			}elseif($this->tame && ($this->owner === "" || $this->owner === $e->player->iusername)){
				$this->sitting = !$this->sitting;
				$this->updateMetadata();
				return true;
			}
		}
		return parent::interactWith($e, $action);
	}

	public function updateEntityMovement(){
		if($this->sitting){
			$this->moveForward = 0;
			$this->moveStrafing = 0;
			$this->speedX *= 0.5;
			$this->speedZ *= 0.5;
			$this->speedY -= 0.08;
			$this->move($this->speedX, $this->speedY, $this->speedZ);
			$this->speedY *= 0.98;
			return;
		}
		parent::updateEntityMovement();
	}

	public function getMetadata(){
		$d = parent::getMetadata();
		$flags = 0;
		if($this->sitting) $flags |= 1;
		if($this->tame) $flags |= 4;
		$d[16]["value"] = $flags;
		return $d;
	}

	public function createSaveData(){
		$data = parent::createSaveData();
		$data["Tame"] = $this->tame ? 1 : 0;
		$data["Sitting"] = $this->sitting ? 1 : 0;
		$data["Owner"] = $this->owner;
		return $data;
	}
}

class Fox extends Animal{
	const TYPE = MOB_FOX;
	public $tame = false;
	public $sitting = false;
	public $sleeping = false;
	public $owner = "";

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.6, 0.7);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->tame = !empty($this->data["Tame"]);
		$this->sitting = !empty($this->data["Sitting"]);
		$this->sleeping = !empty($this->data["Sleeping"]);
		$this->owner = (string)($this->data["Owner"] ?? "");
		$this->setHealth($this->data["Health"] ?? ($this->tame ? 20 : 10), "generic", allowHarm: false);
		$this->setName("Fox");
		$this->setSpeed(0.32);

		$this->ai->addTask(new TaskRandomWalk(1.0));
		$this->ai->addTask(new TaskLookAtPlayer(6));
		$this->ai->addTask(new TaskPanic(1.5));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskTempt(1.0));
		$this->ai->addTask(new TaskMate(1.0));
		$this->ai->addTask(new TaskFollowParent(1.1));
		$this->ai->addTask(new TaskFollowOwner(1.2));
	}

	public function isFood($id){
		return $id === SWEET_BERRIES;
	}

	public function interactWith(Entity $e, $action){
		if($e->isPlayer() && $action === InteractPacket::ACTION_HOLD){
			$slot = $e->player->getHeldItem();
			if(!$this->tame && $slot->getID() === SWEET_BERRIES){
				$e->player->consumeSingleItem();
				if(mt_rand(0, 2) === 0){
					$this->tame = true;
					$this->sitting = true;
					$this->owner = $e->player->iusername;
					$this->setHealth(20, "generic", true, false);
					$this->updateMetadata();
				}
				return true;
			}elseif($this->tame && ($this->owner === "" || $this->owner === $e->player->iusername)){
				$this->sitting = !$this->sitting;
				$this->sleeping = false;
				$this->updateMetadata();
				return true;
			}
		}
		return parent::interactWith($e, $action);
	}

	public function updateEntityMovement(){
		if($this->sitting || $this->sleeping){
			$this->moveForward = 0;
			$this->moveStrafing = 0;
			$this->speedX *= 0.5;
			$this->speedZ *= 0.5;
			$this->speedY -= 0.08;
			$this->move($this->speedX, $this->speedY, $this->speedZ);
			$this->speedY *= 0.98;
			return;
		}
		parent::updateEntityMovement();
	}

	public function getMetadata(){
		$d = parent::getMetadata();
		$flags = 0;
		if($this->sitting) $flags |= 1;
		if($this->sleeping) $flags |= 2;
		if($this->tame) $flags |= 4;
		$d[16]["value"] = $flags;
		return $d;
	}

	public function createSaveData(){
		$data = parent::createSaveData();
		$data["Tame"] = $this->tame ? 1 : 0;
		$data["Sitting"] = $this->sitting ? 1 : 0;
		$data["Sleeping"] = $this->sleeping ? 1 : 0;
		$data["Owner"] = $this->owner;
		return $data;
	}
}

class PolarBear extends Animal{
	const TYPE = MOB_POLAR_BEAR;
	public $standing = false;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(1.65, 1.8);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 30, "generic", allowHarm: false);
		$this->setName("Polar Bear");
		$this->setSpeed(0.25);

		$this->ai->addTask(new TaskRandomWalk(1.0));
		$this->ai->addTask(new TaskLookAtPlayer(6));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskFollowParent(1.1));
	}

	public function isFood($id){
		return $id === RAW_FISH || $id === RAW_SALMON;
	}

	public function harm($dmg, $cause = "generic", $force = false){
		$ret = parent::harm($dmg, $cause, $force);
		if($ret && is_numeric($cause)){
			$attacker = $this->level->entityList[$cause] ?? false;
			if($attacker instanceof Entity && $this->distance($attacker) < 3.5){
				$attacker->harm(6, $this->eid);
			}
			$this->standing = true;
			$this->updateMetadata();
		}
		return $ret;
	}

	public function getMetadata(){
		$d = parent::getMetadata();
		$d[16]["value"] = $this->standing ? 1 : 0;
		return $d;
	}

	public function getDrops(){
		if($this->isBaby()) return [];
		return mt_rand(0, 3) === 0 ? [[RAW_SALMON, 0, mt_rand(0, 2)]] : [[RAW_FISH, 0, mt_rand(0, 2)]];
	}
}

class Turtle extends Animal{
	const TYPE = MOB_TURTLE;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(1.2, 0.4);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 30, "generic", allowHarm: false);
		$this->setName("Turtle");
		$this->setSpeed(0.14);

		$this->ai->addTask(new TaskRandomWalk(0.8));
		$this->ai->addTask(new TaskLookAtPlayer(6));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskTempt(1.0));
		$this->ai->addTask(new TaskMate(1.0));
	}

	public function isFood($id){
		return $id === SEAGRASS;
	}

	public function update($now){
		$this->air = $this->maxAir;
		parent::update($now);
	}

	public function getDrops(){
		if($this->isBaby()) return [];
		return [[SEAGRASS, 0, mt_rand(0, 2)]];
	}
}

class Frog extends Animal{
	const TYPE = MOB_FROG;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.5, 0.5);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 10, "generic", allowHarm: false);
		$this->setName("Frog");
		$this->setSpeed(0.24);

		$this->ai->addTask(new TaskRandomWalk(1.0));
		$this->ai->addTask(new TaskLookAtPlayer(6));
		$this->ai->addTask(new TaskPanic(1.4));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskTempt(1.0));
		$this->ai->addTask(new TaskMate(1.0));
	}

	public function isFood($id){
		return $id === SLIMEBALL;
	}

	public function update($now){
		$this->air = $this->maxAir;
		if($this->onGround && $this->isMovingHorizontally() && mt_rand(0, 25) === 0){
			$this->speedY = 0.42;
		}
		parent::update($now);
	}

	public function getDrops(){
		return [[SLIMEBALL, 0, mt_rand(0, 1)]];
	}
}

class Villager extends Animal{
	const TYPE = MOB_VILLAGER;
	public $profession = 0;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.6, 1.8);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->profession = (int)($this->data["Profession"] ?? mt_rand(0, 4));
		$this->setHealth($this->data["Health"] ?? 20, "generic", allowHarm: false);
		$this->setName("Villager");
		$this->setSpeed(0.25);

		$this->ai->addTask(new TaskRandomWalk(0.8));
		$this->ai->addTask(new TaskLookAtPlayer(8));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
	}

	public function isFood($id){
		return false;
	}

	public function getMetadata(){
		$d = parent::getMetadata();
		$d[16] = ["type" => 2, "value" => $this->profession];
		return $d;
	}

	public function createSaveData(){
		$data = parent::createSaveData();
		$data["Profession"] = $this->profession;
		return $data;
	}
}

class VillagerAlt extends Villager{
	const TYPE = MOB_VILLAGER_ALT;
}

class Snowman extends Creature{
	const TYPE = MOB_SNOWMAN;
	public $hasPumpkin = true;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.7, 1.9);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->hasPumpkin = !isset($this->data["HasPumpkin"]) || !empty($this->data["HasPumpkin"]);
		$this->setHealth($this->data["Health"] ?? 4, "generic", allowHarm: false);
		$this->setName("Snow Golem");
		$this->setSpeed(0.2);

		$this->ai->addTask(new TaskRandomWalk(1.0));
		$this->ai->addTask(new TaskLookAtPlayer(6));
		$this->ai->addTask(new TaskLookAround());
	}

	public function interactWith(Entity $e, $action){
		if($e->isPlayer() && $action === InteractPacket::ACTION_HOLD && $this->hasPumpkin){
			$slot = $e->player->getHeldItem();
			if($slot->getID() === SHEARS){
				$this->hasPumpkin = false;
				$slot->hurtAndBreak(1, $e->player);
				$this->server->api->entity->drop(new Position($this->x, $this->y + 1.5, $this->z, $this->level), BlockAPI::getItem(PUMPKIN, 0, 1));
				$this->updateMetadata();
				return true;
			}
		}
		return parent::interactWith($e, $action);
	}

	public function update($now){
		parent::update($now);
		if($this->dead || $this->closed) return;
		if($this->inWater && ($this->counter % 20) === 0){
			$this->harm(1, "water");
		}
		$bx = (int)floor($this->x);
		$by = (int)floor($this->y);
		$bz = (int)floor($this->z);
		if($by > 0 && $by < 127 && $this->level->level->getBlockID($bx, $by, $bz) === AIR && StaticBlock::getIsSolid($this->level->level->getBlockID($bx, $by - 1, $bz))){
			$this->level->fastSetBlockUpdate($bx, $by, $bz, SNOW_LAYER, 0, false);
		}
		if(($this->counter % 25) === 0){
			foreach($this->server->api->entity->getRadius($this, 10, ENTITY_MOB) as $m){
				if($m instanceof Monster && !$m->dead){
					$dx = $m->x - $this->x;
					$dy = ($m->y + $m->height * 0.5) - ($this->y + 1.4);
					$dz = $m->z - $this->z;
					$d = sqrt($dx * $dx + $dy * $dy + $dz * $dz);
					if($d > 0.1){
						$sb = $this->server->api->entity->add($this->level, ENTITY_OBJECT, OBJECT_SNOWBALL, [
							"x" => $this->x,
							"y" => $this->y + 1.4,
							"z" => $this->z,
							"shooter" => $this->eid,
							"shootX" => $dx / $d,
							"shootY" => $dy / $d + 0.15,
							"shootZ" => $dz / $d,
						]);
						if($sb instanceof Entity){
							$this->server->api->entity->spawnToAll($sb);
						}
					}
					break;
				}
			}
		}
	}

	public function getMetadata(){
		$d = parent::getMetadata();
		$d[16]["value"] = $this->hasPumpkin ? 16 : 0;
		return $d;
	}

	public function createSaveData(){
		$data = parent::createSaveData();
		$data["HasPumpkin"] = $this->hasPumpkin ? 1 : 0;
		return $data;
	}

	public function getDrops(){
		return [[SNOWBALL, 0, mt_rand(0, 15)]];
	}
}

abstract class WaterCreature extends Creature{
	public $swimAngle = 0.0;
	public $swimTimer = 0;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		parent::__construct($level, $eid, $class, $type, $data);
		$this->swimAngle = lcg_value() * M_PI * 2.0;
	}

	public function update($now){
		$bx = (int)floor($this->x);
		$by = (int)floor($this->y + $this->height * 0.5);
		$bz = (int)floor($this->z);
		$bid = $this->level->level->getBlockID($bx, $by, $bz);
		$submerged = ($bid === WATER || $bid === STILL_WATER);

		if($submerged){
			$this->hasGravity = false;
			if(--$this->swimTimer <= 0){
				$this->swimTimer = mt_rand(20, 60);
				$this->swimAngle += (lcg_value() - 0.5) * 1.8;
				$this->yaw = fmod(rad2deg($this->swimAngle), 360);
				$this->headYaw = $this->yaw;
			}
			$spd = $this->getSpeed() * 0.45;
			$this->speedX = -sin($this->swimAngle) * $spd;
			$this->speedZ = cos($this->swimAngle) * $spd;
			$above = $this->level->level->getBlockID($bx, $by + 1, $bz);
			$below = $this->level->level->getBlockID($bx, $by - 1, $bz);
			if($above !== WATER && $above !== STILL_WATER){
				$this->speedY = -0.04;
			}elseif($below !== WATER && $below !== STILL_WATER){
				$this->speedY = 0.04;
			}else{
				$this->speedY = (lcg_value() - 0.5) * 0.04;
			}
		}else{
			$this->hasGravity = true;
			if($this->speedY > 0.12){
				$this->speedY = 0.12;
			}
			if(!$this->onGround){
				$this->speedY = max($this->speedY, -0.4);
			}
			if($this->onGround && mt_rand(0, 10) === 0){
				$this->speedY = 0.3;
				$this->speedX = (lcg_value() - 0.5) * 0.2;
				$this->speedZ = (lcg_value() - 0.5) * 0.2;
			}
			if($this->speedY > 0){
				$this->speedY *= 0.8;
			}
		}
		$airBefore = $this->air;
		parent::update($now);
		if($submerged){
			$this->air = $this->maxAir;
			if($this->speedY > 0.05){
				$this->speedY = 0.05;
			}
		}else{
			$this->air = $airBefore - 2;
			if($this->air <= -20){
				$this->harm(2, "suffocation");
				$this->air = 0;
			}
			if(!$this->onGround && $this->speedY > 0.12){
				$this->speedY = 0.12;
			}
		}
	}
}

class Squid extends WaterCreature{
	const TYPE = MOB_SQUID;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.95, 0.95);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 10, "generic", allowHarm: false);
		$this->setName("Squid");
		$this->setSpeed(0.2);
	}

	public function getDrops(){
		return [[DYE, 0, mt_rand(1, 3)]];
	}
}

abstract class AbstractFish extends WaterCreature{
	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 3, "generic", allowHarm: false);
		$this->setSpeed(0.28);
	}
}

class Cod extends AbstractFish{
	const TYPE = MOB_COD;
	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.5, 0.3);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setName("Cod");
	}
	public function getDrops(){
		return [[$this->fire > 0 ? COOKED_FISH : RAW_FISH, 0, 1]];
	}
}

class Salmon extends AbstractFish{
	const TYPE = MOB_SALMON;
	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.7, 0.4);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setName("Salmon");
	}
	public function getDrops(){
		return [[$this->fire > 0 ? COOKED_SALMON : RAW_SALMON, 0, 1]];
	}
}

class Pufferfish extends AbstractFish{
	const TYPE = MOB_PUFFERFISH;
	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.35, 0.35);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setName("Pufferfish");
	}
	public function update($now){
		parent::update($now);
		if(!$this->dead && ($this->counter % 20) === 0){
			foreach($this->level->players as $p){
				if($p->entity instanceof Entity && !$p->entity->dead && ($p->gamemode & 1) === 0 && $this->distance($p->entity) < 1.8){
					$p->entity->harm(2, $this->eid);
				}
			}
		}
	}
	public function getDrops(){
		return [[PUFFERFISH, 0, 1]];
	}
}

class TropicalFish extends AbstractFish{
	const TYPE = MOB_TROPICAL_FISH;
	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.4, 0.4);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setName("Tropical Fish");
	}
	public function getDrops(){
		return [[CLOWNFISH, 0, 1]];
	}
}
