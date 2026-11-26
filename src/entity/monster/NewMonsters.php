<?php

class Slime extends Monster{
	const TYPE = MOB_SLIME;
	public $slimeSize = 2;
	private $jumpDelay = 20;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$sizes = [1, 2, 4];
		$this->slimeSize = (int)($data["Size"] ?? $sizes[mt_rand(0, 2)]);
		if($this->slimeSize < 1) $this->slimeSize = 1;
		$this->setSize(0.6 * $this->slimeSize, 0.6 * $this->slimeSize);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? ($this->slimeSize * $this->slimeSize), "generic", allowHarm: false);
		$this->setName("Slime");
		$this->setSpeed(0.2 + 0.05 * $this->slimeSize);
		$this->ai->addTask(new TaskAttackPlayer(1.0, 16));
		$this->ai->addTask(new TaskSwimming());
	}

	public function getAttackDamage(){
		return $this->slimeSize > 1 ? $this->slimeSize : 0;
	}

	public function attackEntity($entity, $distance){
		if($this->slimeSize <= 1) return false;
		return parent::attackEntity($entity, $distance);
	}

	public function update($now){
		if($this->onGround && !$this->dead){
			if(--$this->jumpDelay <= 0){
				$this->jumpDelay = mt_rand(15, 35);
				$this->speedY = 0.42;
				$rad = deg2rad($this->yaw);
				$this->speedX = -sin($rad) * (0.25 + 0.05 * $this->slimeSize);
				$this->speedZ = cos($rad) * (0.25 + 0.05 * $this->slimeSize);
			}
		}
		parent::update($now);
	}

	public function makeDead($cause = "generic"){
		$wasDead = $this->dead;
		parent::makeDead($cause);
		if(!$wasDead && $this->slimeSize > 1){
			$newSize = max(1, (int)($this->slimeSize / 2));
			$count = $this->slimeSize >= 4 ? mt_rand(3, 4) : mt_rand(4, 6);
			for($i = 0; $i < $count; ++$i){
				$child = $this->server->api->entity->add($this->level, ENTITY_MOB, MOB_SLIME, [
					"x" => $this->x + (lcg_value() - 0.5) * 0.5,
					"y" => $this->y + 0.5,
					"z" => $this->z + (lcg_value() - 0.5) * 0.5,
					"Size" => $newSize,
				]);
				if($child instanceof Entity){
					$this->server->api->entity->spawnToAll($child);
				}
			}
		}
	}

	public function getMetadata(){
		$d = parent::getMetadata();
		$d[16]["value"] = $this->slimeSize;
		return $d;
	}

	public function createSaveData(){
		$data = parent::createSaveData();
		$data["Size"] = $this->slimeSize;
		return $data;
	}

	public function getDrops(){
		return $this->slimeSize === 1 ? [[SLIMEBALL, 0, mt_rand(0, 2)]] : [];
	}
}

class ZombieVillager extends Zombie{
	const TYPE = MOB_ZOMBIE_VILLAGER;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 20, "generic", allowHarm: false);
		$this->setName("Zombie Villager");
	}
}

class ZombieVillagerAlt extends ZombieVillager{
	const TYPE = MOB_ZOMBIE_VILLAGER_ALT;
}

class Giant extends Monster{
	const TYPE = MOB_GIANT;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(3.6, 10.8);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 100, "generic", allowHarm: false);
		$this->setName("Giant");
		$this->setSpeed(0.3);
		$this->stepHeight = 1.5;

		$this->ai->addTask(new TaskRandomWalk(1.0));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskAttackPlayer(1.0, 24));
	}

	public function getAttackDamage(){
		return 12;
	}

	public function attackEntity($entity, $distance){
		if($distance < 4.5 && $entity->boundingBox->maxY > $this->boundingBox->minY && $entity->boundingBox->minY < $this->boundingBox->maxY){
			$entity->harm($this->getAttackDamage(), $this->eid);
			return true;
		}
		return false;
	}

	public function getDrops(){
		return [
			[FEATHER, 0, mt_rand(2, 6)],
			[IRON_INGOT, 0, mt_rand(1, 3)],
		];
	}
}
