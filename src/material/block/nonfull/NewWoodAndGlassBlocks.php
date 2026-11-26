<?php

class SpruceDoorBlock extends DoorBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(SPRUCE_DOOR_BLOCK, $meta, "Spruce Door");
		$this->isActivable = true;
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$wood;
	}
	public function getDrops(Item $item, Player $player){
		return [[SPRUCE_DOOR, 0, 1]];
	}
}

class BirchDoorBlock extends DoorBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(BIRCH_DOOR_BLOCK, $meta, "Birch Door");
		$this->isActivable = true;
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$wood;
	}
	public function getDrops(Item $item, Player $player){
		return [[BIRCH_DOOR, 0, 1]];
	}
}

class JungleDoorBlock extends DoorBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(JUNGLE_DOOR_BLOCK, $meta, "Jungle Door");
		$this->isActivable = true;
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$wood;
	}
	public function getDrops(Item $item, Player $player){
		return [[JUNGLE_DOOR, 0, 1]];
	}
}

class SpruceTrapdoorBlock extends TrapdoorBlock{
	public static $blockID = SPRUCE_TRAPDOOR;
	public function __construct($meta = 0){
		TransparentBlock::__construct(SPRUCE_TRAPDOOR, $meta, "Spruce Trapdoor");
		static::$blockID = SPRUCE_TRAPDOOR;
		$this->isActivable = true;
		$this->isFullBlock = (($this->meta & 0x04) !== 0x04);
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$wood;
	}
}

class BirchTrapdoorBlock extends TrapdoorBlock{
	public static $blockID = BIRCH_TRAPDOOR;
	public function __construct($meta = 0){
		TransparentBlock::__construct(BIRCH_TRAPDOOR, $meta, "Birch Trapdoor");
		static::$blockID = BIRCH_TRAPDOOR;
		$this->isActivable = true;
		$this->isFullBlock = (($this->meta & 0x04) !== 0x04);
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$wood;
	}
}

class JungleTrapdoorBlock extends TrapdoorBlock{
	public static $blockID = JUNGLE_TRAPDOOR;
	public function __construct($meta = 0){
		TransparentBlock::__construct(JUNGLE_TRAPDOOR, $meta, "Jungle Trapdoor");
		static::$blockID = JUNGLE_TRAPDOOR;
		$this->isActivable = true;
		$this->isFullBlock = (($this->meta & 0x04) !== 0x04);
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$wood;
	}
}

class IronTrapdoorBlock extends TrapdoorBlock{
	public static $blockID = IRON_TRAPDOOR;
	public function __construct($meta = 0){
		TransparentBlock::__construct(IRON_TRAPDOOR, $meta, "Iron Trapdoor");
		static::$blockID = IRON_TRAPDOOR;
		$this->isActivable = false;
		$this->isFullBlock = (($this->meta & 0x04) !== 0x04);
		$this->hardness = 25;
		$this->breakTime = 5;
		$this->material = Material::$metal;
	}
	public function onActivate(Item $item, Player $player){
		return false;
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 1){
			return [[IRON_TRAPDOOR, 0, 1]];
		}
		return [];
	}
}

class SpruceFenceBlock extends FenceBlock{
	public static $blockID;
	public function __construct($meta = 0){
		TransparentBlock::__construct(SPRUCE_FENCE, 0, "Spruce Fence");
		$this->isFullBlock = false;
		$this->hardness = 15;
		$this->breakTime = 2;
		$this->material = Material::$wood;
	}
}

class BirchFenceBlock extends FenceBlock{
	public static $blockID;
	public function __construct($meta = 0){
		TransparentBlock::__construct(BIRCH_FENCE, 0, "Birch Fence");
		$this->isFullBlock = false;
		$this->hardness = 15;
		$this->breakTime = 2;
		$this->material = Material::$wood;
	}
}

class JungleFenceBlock extends FenceBlock{
	public static $blockID;
	public function __construct($meta = 0){
		TransparentBlock::__construct(JUNGLE_FENCE, 0, "Jungle Fence");
		$this->isFullBlock = false;
		$this->hardness = 15;
		$this->breakTime = 2;
		$this->material = Material::$wood;
	}
}

class StainedGlassBlock extends TransparentBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(STAINED_GLASS, $meta, "Stained Glass");
		$this->hardness = 1.5;
		$this->breakTime = 0.3;
		$this->material = Material::$glass;
	}
	public function getDrops(Item $item, Player $player){
		return [];
	}
}

class StainedGlassPaneBlock extends GlassPaneBlock{
	public static $blockID;
	public function __construct($meta = 0){
		TransparentBlock::__construct(STAINED_GLASS_PANE, $meta, "Stained Glass Pane");
		$this->isFullBlock = false;
		$this->isSolid = false;
		$this->hardness = 1.5;
		$this->breakTime = 0.3;
		$this->material = Material::$glass;
	}
	public function getDrops(Item $item, Player $player){
		return [];
	}
}
