<?php

class SoulSandBlock extends SolidBlock{
	public static $blockID;
	public function __construct(){
		parent::__construct(SOUL_SAND, 0, "Soul Sand");
		$this->hardness = 2.5;
		$this->breakTime = 0.5;
		$this->material = Material::$sand;
	}
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		return [new AxisAlignedBB($x, $y, $z, $x + 1, $y + 0.875, $z + 1)];
	}
	public static function onEntityCollidedWithBlock(Level $level, $x, $y, $z, Entity $entity){
		$entity->speedX *= 0.4;
		$entity->speedZ *= 0.4;
	}
}