<?php

class TaskFollowOwner extends TaskBase
{
	public $speedMultiplier;
	private $ownerPlayer = null;

	public function __construct($speed){
		$this->speedMultiplier = $speed;
	}

	public function onStart(EntityAI $ai)
	{
		$this->selfCounter = 1;
	}

	public function onEnd(EntityAI $ai)
	{
		$this->selfCounter = 0;
		$this->ownerPlayer = null;
	}

	private function getOwner(EntityAI $ai){
		$e = $ai->entity;
		if(!isset($e->tame) || !$e->tame || empty($e->owner)) return null;
		if(!empty($e->sitting)) return null;
		$owner = ServerAPI::request()->api->player->get($e->owner);
		if(!($owner instanceof Player) || !($owner->entity instanceof Entity)) return null;
		if($owner->entity->level !== $e->level) return null;
		return $owner->entity;
	}

	public function onUpdate(EntityAI $ai)
	{
		$owner = $this->getOwner($ai);
		if($owner === null){
			$this->reset();
			return false;
		}
		$dist = $ai->entity->distanceSquared($owner);
		if($dist < 9){
			$this->reset();
			return false;
		}
		if($dist > 256){
			$ai->entity->setPosition(new Vector3($owner->x, $owner->y, $owner->z));
			$this->reset();
			return false;
		}
		$ai->mobController->setLookPosition($owner->x, $owner->y + $owner->getEyeHeight(), $owner->z, 10, $ai->entity->getVerticalFaceSpeed());
		$ai->mobController->setMovingTarget($owner->x, $owner->y, $owner->z, $this->speedMultiplier);
	}

	public function canBeExecuted(EntityAI $ai)
	{
		return $this->getOwner($ai) !== null;
	}
}
