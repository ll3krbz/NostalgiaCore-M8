<?php

class Cow extends Animal implements Rideable{
	const TYPE = MOB_COW;
	public $fedSteer = false;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.9, 1.3);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 10, "generic", allowHarm: false);
		$this->setName("Cow");
		$this->setSpeed(0.2);
		if(!empty($this->data["Saddled"])){
			$this->setState(1);
		}
		$this->fedSteer = !empty($this->data["FedSteer"]);

		$this->ai->addTask(new TaskRandomWalk(0.8));
		$this->ai->addTask(new TaskLookAtPlayer(6));
		$this->ai->addTask(new TaskPanic(1.5));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskTempt(1.0));
		$this->ai->addTask(new TaskMate(1.0));
		$this->ai->addTask(new TaskFollowParent(1.1));
	}

	public function isSaddled(){
		return (boolean) $this->getState();
	}

	public function setSaddled($value = null){
		$val = $value === null ? !$this->getState() : (int)(bool)$value;
		$this->data["Saddled"] = $val;
		$this->setState($val);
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

	public function isFood($id){
		return $id === WHEAT;
	}

	public function interactWith(Entity $e, $action){
		if($e->isPlayer() && $action === InteractPacket::ACTION_HOLD){
			$slot = $e->player->getHeldItem();
			if($slot->getID() === BUCKET && $slot->getMetadata() === 0){
				$e->player->consumeSingleItem();
				$e->player->addItem(BUCKET, 1, 1, true);
				return true;
			}
			if($this->isFood($slot->getID())){
				$this->fedSteer = true;
			}
			if($slot->getID() === SADDLE && !$this->isBaby()){
				if(!$this->isSaddled()){
					$e->player->consumeSingleItem(send: true);
					$this->setSaddled(1);
				}
				return true;
			}
			if($this->canRide($e) && !$this->isFood($slot->getID())){
				$e->setRiding($this);
				return true;
			}
		}
		return parent::interactWith($e, $action);
	}

	public function createSaveData(){
		$data = parent::createSaveData();
		$data["Saddled"] = $this->isSaddled() ? 1 : 0;
		$data["FedSteer"] = $this->fedSteer ? 1 : 0;
		return $data;
	}

	public function getDrops(){
		if($this->isBaby()) return parent::getDrops();
		$drops = [
			[LEATHER, 0, mt_rand(0, 2)],
			[($this->fire > 0 ? STEAK : BEEF), 0, mt_rand(0, 3)]
		];
		if($this->isSaddled()){
			$drops[] = [SADDLE, 0, 1];
		}
		return $drops;
	}
}
