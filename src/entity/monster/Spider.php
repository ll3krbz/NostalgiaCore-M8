<?php
class Spider extends Monster{
	const TYPE = MOB_SPIDER;
	public $angryTimer = 0;
	
	function __construct(Level $level, $eid, $class, $type = 0, $data = array()){
		$this->setSize(1.4, 0.9);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 8, "generic", allowHarm: false);
		$this->setName("Spider");
		$this->setSpeed(0.3);
		$this->ai->addTask(new TaskRandomWalk(1.2));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskAttackPlayer(1.2, 16)); 
	}

	public function isHostileNow(){
		$timeOfDay = $this->level->getTime() % 19200;
		$isDay = $timeOfDay >= 0 && $timeOfDay < 12000;
		return !$isDay || $this->angryTimer > 0;
	}

	public function handlePrePlayerSearcher(){
		parent::handlePrePlayerSearcher();
		if($this->angryTimer > 0) --$this->angryTimer;
		if(!$this->isHostileNow()){
			$this->closestPlayerToAttackEID = false;
			$this->closestPlayerToAttackDist = INF;
			if($this->target instanceof Player || ($this->target instanceof Entity && $this->target->isPlayer())){
				$this->target = false;
			}
		}
	}

	public function handlePlayerSearcher(Player $player, $dist){
		if(!$this->isHostileNow()) return;
		parent::handlePlayerSearcher($player, $dist);
	}

	public function harm($dmg, $cause = "generic", $force = false, $allowHarm = true){
		$ret = parent::harm($dmg, $cause, $force, $allowHarm);
		if($ret !== false && $ret !== 0 && is_numeric($cause)){
			$attacker = $this->level->entityList[$cause] ?? false;
			if($attacker instanceof Entity && $attacker->isPlayer()){
				$this->angryTimer = 400;
			}
		}
		return $ret;
	}
	
	public function getAttackDamage(){
		return 2;
	}
	
	public function attackEntity($entity, $distance){
		if($distance > 2.0 && $distance < 6.0){
			if($this->onGround){
				$diffX = $entity->x - $this->x;
				$diffZ = $entity->z - $this->z;
				$dist = sqrt($diffX*$diffX + $diffZ*$diffZ);
				
				$this->speedX = $diffX / $dist*0.5*0.8 + $this->speedX*0.2;
				$this->speedZ = $diffZ / $dist*0.5*0.8 + $this->speedZ*0.2;
				$this->speedY = 0.4;
			}
			return false;
		}else{
			return parent::attackEntity($entity, $distance);
		}
		
	}
	
	public function isOnLadder(){
		return $this->isCollidedHorizontally;
	}
	
	public function getDrops(){
		return [
			[STRING, 0, mt_rand(0,2)]
		];
	}
}