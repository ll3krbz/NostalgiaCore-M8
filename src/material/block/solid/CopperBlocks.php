<?php

class CopperOreBlock extends SolidBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(COPPER_ORE, $meta, "Copper Ore");
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$stone;
		$this->lightBlock = 255;
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 2){
			return [[COPPER_ORE, 0, 1]];
		}
		return [];
	}
}

class CopperBlock extends SolidBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(COPPER_BLOCK, $meta, "Block of Copper");
		$this->hardness = 30;
		$this->breakTime = 3;
		$this->material = Material::$metal;
		$this->lightBlock = 255;
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 2){
			return [[COPPER_BLOCK, $this->meta, 1]];
		}
		return [];
	}
}

class CopperGrateBlock extends TransparentBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(COPPER_GRATE, $meta, "Copper Grate");
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$metal;
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 2){
			return [[COPPER_GRATE, $this->meta, 1]];
		}
		return [];
	}
}

class CopperBulbBlock extends SolidBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(COPPER_BULB, $meta, "Copper Bulb");
		$this->isActivable = true;
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$metal;
		$this->lightBlock = 255;
	}
	public function onActivate(Item $item, Player $player){
		$this->level->setBlock($this, BlockAPI::get(COPPER_BULB_LIT, $this->meta), true, false, true);
		return true;
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 2){
			return [[COPPER_BULB, $this->meta, 1]];
		}
		return [];
	}
}

class CopperBulbLitBlock extends SolidBlock implements LightingBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(COPPER_BULB_LIT, $meta, "Lit Copper Bulb");
		$this->isActivable = true;
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$metal;
		$this->lightBlock = 255;
		$this->lightEmission = 15;
	}
	public function getMaxLightValue(){
		return 15;
	}
	public function onActivate(Item $item, Player $player){
		$this->level->setBlock($this, BlockAPI::get(COPPER_BULB, $this->meta), true, false, true);
		return true;
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 2){
			return [[COPPER_BULB, $this->meta, 1]];
		}
		return [];
	}
}

class CopperFenceBlock extends TransparentBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(COPPER_FENCE, $meta, "Copper Bars");
		$this->isFullBlock = false;
		$this->isSolid = false;
		$this->hardness = 30;
		$this->breakTime = 5;
		$this->material = Material::$metal;
	}
	public static function updateShape(Level $level, $x, $y, $z){
		GlassPaneBlock::updateShape($level, $x, $y, $z);
	}
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		return GlassPaneBlock::getCollisionBoundingBoxes($level, $x, $y, $z, $entity);
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 1){
			return [[COPPER_FENCE, 0, 1]];
		}
		return [];
	}
}

class CopperStairsBlock extends StairBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(COPPER_STAIRS, $meta, "Copper Stairs");
		$this->hardness = 30;
		$this->breakTime = 3;
		$this->material = Material::$metal;
	}
}

class CopperSlabBlock extends TransparentBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(COPPER_SLAB, $meta, "Copper Slab");
		$this->isFullBlock = false;
		$this->hardness = 30;
		$this->breakTime = 3;
		$this->material = Material::$metal;
	}
	public static function updateShape(Level $level, $x, $y, $z){
		SlabBlock::updateShape($level, $x, $y, $z);
	}
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		return SlabBlock::getCollisionBoundingBoxes($level, $x, $y, $z, $entity);
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		return SlabBlock::placeHalfSlab($this, $item, $player, $block, $target, $face, $fx, $fy, $fz);
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 1){
			return [[COPPER_SLAB, 0, 1]];
		}
		return [];
	}
}

class DoubleCopperSlabBlock extends SolidBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(DOUBLE_COPPER_SLAB, $meta, "Double Copper Slab");
		$this->hardness = 30;
		$this->breakTime = 3;
		$this->material = Material::$metal;
		$this->lightBlock = 255;
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 1){
			return [[COPPER_SLAB, 0, 2]];
		}
		return [];
	}
}

class CopperDoorBlock extends DoorBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(COPPER_DOOR_BLOCK, $meta, "Copper Door");
		$this->isActivable = true;
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$metal;
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 1){
			return [[COPPER_DOOR, 0, 1]];
		}
		return [];
	}
}

class CopperTrapdoorBlock extends TrapdoorBlock{
	public static $blockID = COPPER_TRAPDOOR;
	public function __construct($meta = 0){
		TransparentBlock::__construct(COPPER_TRAPDOOR, $meta, "Copper Trapdoor");
		static::$blockID = COPPER_TRAPDOOR;
		$this->isActivable = true;
		$this->isFullBlock = (($this->meta & 0x04) !== 0x04);
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$metal;
	}
}

class CopperWallBlock extends StoneWallBlock{
	public static $blockID;
	public function __construct($meta = 0){
		TransparentBlock::__construct(COPPER_WALL, 0, "Copper Wall");
		$this->isFullBlock = false;
		$this->isSolid = false;
		$this->hardness = 30;
		$this->breakTime = 3;
		$this->material = Material::$metal;
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 1){
			return [[COPPER_WALL, 0, 1]];
		}
		return [];
	}
}