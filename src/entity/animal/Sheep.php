<?php

class Sheep extends Animal implements Rideable{
	public $color;
	public $fedSteer = false;
	const TYPE = MOB_SHEEP;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.9, 1.3);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 8, "generic", allowHarm: false);
		$this->setName("Sheep");
		$this->data["Sheared"] = $this->data["Sheared"] ?? 0;
		$this->data["Color"] = $this->data["Color"] ?? $this->sheepColor();
		$this->data["Saddled"] = !empty($this->data["Saddled"]) ? 1 : 0;
		$this->fedSteer = !empty($this->data["FedSteer"]);
		$this->setSpeed(0.25);

		$this->ai->addTask(new TaskRandomWalk(1.0));
		$this->ai->addTask(new TaskLookAtPlayer(6));
		$this->ai->addTask(new TaskPanic(1.5));
		$this->ai->addTask(new TaskEatTileGoal());
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskTempt(1.0));
		$this->ai->addTask(new TaskMate(1.0));
		$this->ai->addTask(new TaskFollowParent(1.0));
	}

	public function isSaddled(){
		return !empty($this->data["Saddled"]);
	}

	public function setSaddled($value = null){
		$this->data["Saddled"] = $value === null ? ($this->isSaddled() ? 0 : 1) : (int)(bool)$value;
		$this->updateMetadata();
	}

	public function canRide($e){
		return $this->isSaddled() && !$this->isBaby() && $this->rider == 0;
	}

	public function updateEntityMovement(){
		if($this->rider != 0){
			$e = $this->level->entityList[$this->rider] ?? false;
			if($e instanceof Entity && $e->isPlayer()){
				$this->yaw = $e->yaw;
				$this->headYaw = $e->yaw;
				if($this->fedSteer && $e->moveForward > 0.05){
					$this->setAIMoveSpeed($this->getSpeed());
					$this->moveForward = 1.0;
					$this->moveStrafing = 0.0;
					$rad = deg2rad($this->yaw);
					$this->speedX = -sin($rad) * 0.22;
					$this->speedZ = cos($rad) * 0.22;
					$this->stepHeight = 1.0;
				}else{
					$this->moveForward = 0.0;
					$this->moveStrafing = 0.0;
					$this->speedX *= 0.5;
					$this->speedZ *= 0.5;
				}
				$this->speedY -= 0.08;
				$this->move($this->speedX, $this->speedY, $this->speedZ);
				$this->speedY *= 0.98;
				$friction = $this->onGround ? 0.546 : 0.91;
				$this->speedX *= $friction;
				$this->speedZ *= $friction;
				return;
			}
		}
		$this->stepHeight = 0.5;
		parent::updateEntityMovement();
	}

	public function spawnChild($mate){
		$child = parent::spawnChild($mate);
		if($child instanceof Sheep){
			if($mate instanceof Sheep){
				$child->setColor(mt_rand(0, 1) == 0 ? $this->getColor() : $mate->getColor());
			}else{
				$child->setColor($this->getColor());
			}
		}
		return $child;
	}

	public function createSaveData(){
		$data = parent::createSaveData();
		$data["Color"] = @$this->data["Color"];
		$data["Sheared"] = @$this->data["Sheared"];
		$data["Saddled"] = $this->isSaddled() ? 1 : 0;
		$data["FedSteer"] = $this->fedSteer ? 1 : 0;
		return $data;
	}

	public function eatGrass(){
		$this->setSheared(0);
		if($this->isBaby()){
			$age = $this->getAge() + 1200;
			if($age > 0) $age = 0;
			$this->setAge($age);
		}
	}

	public function setSheared($v = null){
		$this->data["Sheared"] = $v === null ? !$this->isSheared() : $v;
		$this->updateMetadata();
	}

	public function isSheared(){
		return $this->data["Sheared"];
	}

	public function getColor(){
		return $this->data["Color"];
	}

	public function switchColorMeta($meta){
		return abs($meta - 15);
	}

	public function setColor($meta){
		$this->data["Color"] = $meta;
	}

	public function getDrops(){
		if($this->isBaby()) return parent::getDrops();
		$drops = [];
		if(!$this->isSheared()){
			$drops[] = [WOOL, $this->getColor(), 1];
		}
		if($this->isSaddled()){
			$drops[] = [SADDLE, 0, 1];
		}
		return $drops;
	}

	public function isFood($id){
		return $id === WHEAT;
	}

	public function interactWith(Entity $e, $action){
		if($e->isPlayer() && $action === InteractPacket::ACTION_HOLD){
			$slot = $e->player->getHeldItem();
			if($slot->getID() === SHEARS){
				if(!$this->isSheared() && !$this->isBaby()){
					$this->setSheared(1);
					$speedX = (lcg_value() * 0.2 - 0.1) + (lcg_value() - lcg_value()) * 0.1;
					$speedZ = (lcg_value() * 0.2 - 0.1) + (lcg_value() - lcg_value()) * 0.1;
					$speedY = 0.2 + (lcg_value()) * 0.05;
					$this->server->api->entity->dropRawPos($this->level, $this->x, $this->y + 1, $this->z, BlockAPI::getItem(WOOL, $this->getColor(), mt_rand(1, 3)), $speedX, $speedY, $speedZ);
					$slot->hurtAndBreak(1, $e->player);
				}
				return true;
			}elseif($slot->getID() === DYE){
				$this->setColor($this->switchColorMeta($slot->getMetadata()));
				$e->player->consumeSingleItem();
				$this->updateMetadata();
				return true;
			}elseif($this->isFood($slot->getID())){
				$this->fedSteer = true;
			}elseif($slot->getID() === SADDLE && !$this->isBaby()){
				if(!$this->isSaddled()){
					$e->player->consumeSingleItem(send: true);
					$this->setSaddled(1);
				}
				return true;
			}elseif($this->canRide($e)){
				$e->setRiding($this);
				return true;
			}
		}
		return parent::interactWith($e, $action);
	}

	public function getMetadata(){
		$d = parent::getMetadata();
		if(!isset($this->data["Sheared"])){
			$this->data["Sheared"] = 0;
		}
		$d[16]["value"] = (($this->isSaddled() ? 1 : 0) << 5) | ($this->data["Sheared"] << 4) | ($this->getColor() & 0x0F);
		return $d;
	}

	public function sheepColor(){
		$c = mt_rand(0, 100);
		if($c <= 4) return 0xF;
		if($c <= 9) return 0x7;
		if($c <= 14) return 0x8;
		if($c <= 17) return 0xC;
		if(mt_rand(0, 500)) return 0x0;
		return 0x6;
	}
}
