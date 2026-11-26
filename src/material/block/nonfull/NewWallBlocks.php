<?php

abstract class BaseWallBlock extends StoneWallBlock{
	public $requiresPickaxe = true;
	public function __construct($id, $meta = 0, $name = "Wall", $isWood = false){
		TransparentBlock::__construct($id, 0, $name);
		$this->isFullBlock = false;
		$this->isSolid = false;
		if($isWood){
			$this->hardness = 15;
			$this->breakTime = 2;
			$this->material = Material::$wood;
			$this->requiresPickaxe = false;
		}else{
			$this->hardness = 30;
			$this->breakTime = 2;
			$this->material = Material::$stone;
			$this->requiresPickaxe = true;
		}
	}
	public function getDrops(Item $item, Player $player){
		if(!$this->requiresPickaxe || $item->isPickaxe()){
			return [[$this->id, 0, 1]];
		}
		return [];
	}
}

class OakWallBlock extends BaseWallBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(OAK_WALL, $meta, "Oak Wall", true); }
}
class SpruceWallBlock extends BaseWallBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(SPRUCE_WALL, $meta, "Spruce Wall", true); }
}
class BirchWallBlock extends BaseWallBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(BIRCH_WALL, $meta, "Birch Wall", true); }
}
class JungleWallBlock extends BaseWallBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(JUNGLE_WALL, $meta, "Jungle Wall", true); }
}
class BrickWallBlock extends BaseWallBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(BRICK_WALL, $meta, "Brick Wall", false); }
}
class QuartzWallBlock extends BaseWallBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(QUARTZ_WALL, $meta, "Quartz Wall", false); }
}
class ChiseledQuartzWallBlock extends BaseWallBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(CHISELED_QUARTZ_WALL, $meta, "Chiseled Quartz Wall", false); }
}
class IronWallBlock extends BaseWallBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(IRON_WALL, $meta, "Iron Wall", false); $this->material = Material::$metal; }
}
class SandstoneWallBlock extends BaseWallBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(SANDSTONE_WALL, $meta, "Sandstone Wall", false); }
}
class StoneBrickWallBlock extends BaseWallBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(STONE_BRICK_WALL, $meta, "Stone Brick Wall", false); }
}
class MossyStoneBrickWallBlock extends BaseWallBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(MOSSY_STONE_BRICK_WALL, $meta, "Mossy Stone Brick Wall", false); }
}
class CrackedStoneBrickWallBlock extends BaseWallBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(CRACKED_STONE_BRICK_WALL, $meta, "Cracked Stone Brick Wall", false); }
}
class PureStoneWallBlock extends BaseWallBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(PURE_STONE_WALL, $meta, "Stone Wall", false); }
}
