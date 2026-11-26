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
		$this->isFullBlock = (($this->meta & 0x08) === 0x08);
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
		$this->meta &= 0x07;
		if($face >= 2 && defined("MIXED_SLAB")){
			$isMiddle = ($face == 2 || $face == 3) ? ($fx >= 0.25 && $fx <= 0.75) : ($fz >= 0.25 && $fz <= 0.75);
			if(!$isMiddle){
				$mode = ($face == 2 || $face == 3) ? 2 : 1;
				$bottomId = 0; $bottomAux = 0; $topId = 0; $topAux = 0;
				if($face == 2 || $face == 3){
					if($fx < 0.5){ $bottomId = COPPER_SLAB; $bottomAux = $this->meta & 0x07; }
					else { $topId = COPPER_SLAB; $topAux = $this->meta & 0x07; }
				}else{
					if($fz < 0.5){ $bottomId = COPPER_SLAB; $bottomAux = $this->meta & 0x07; }
					else { $topId = COPPER_SLAB; $topAux = $this->meta & 0x07; }
				}
				if($block->getID() === MIXED_SLAB){
					$tile = ServerAPI::request()->api->tile->get($block);
					if($tile instanceof Tile && $tile->class === TILE_MIXED_SLAB){
						$tmode = (int)($tile->data["Mode"] ?? 0);
						if($tmode === $mode){
							$hasBottom = (int)($tile->data["BottomTileId"] ?? 0) > 0;
							$hasTop = (int)($tile->data["TopTileId"] ?? 0) > 0;
							if($hasBottom xor $hasTop){
								if(!$hasBottom){ $tile->data["BottomTileId"] = COPPER_SLAB; $tile->data["BottomAux"] = $this->meta & 0x07; }
								else { $tile->data["TopTileId"] = COPPER_SLAB; $tile->data["TopAux"] = $this->meta & 0x07; }
								ServerAPI::request()->api->tile->spawnToAll($tile);
								return true;
							}
						}
					}
				}
				if($block->getID() === AIR || $block->isReplaceable){
					$this->level->setBlock($block, BlockAPI::get(MIXED_SLAB, 0), true, false, true);
					ServerAPI::request()->api->tile->add($this->level, TILE_MIXED_SLAB, $block->x, $block->y, $block->z, [
						"id" => TILE_MIXED_SLAB,
						"x" => $block->x, "y" => $block->y, "z" => $block->z,
						"Mode" => $mode,
						"BottomTileId" => $bottomId, "BottomAux" => $bottomAux,
						"TopTileId" => $topId, "TopAux" => $topAux,
					]);
					return true;
				}
			}
		}
		if($face === 0){
			if($target->getID() === COPPER_SLAB and ($target->getMetadata() & 0x08) === 0x08){
				$this->level->setBlock($target, BlockAPI::get(DOUBLE_COPPER_SLAB, $this->meta), true, false, true);
				return true;
			}elseif($block->getID() === COPPER_SLAB){
				$this->level->setBlock($block, BlockAPI::get(DOUBLE_COPPER_SLAB, $this->meta), true, false, true);
				return true;
			}
			$this->meta |= 0x08;
		}elseif($face === 1){
			if($target->getID() === COPPER_SLAB and ($target->getMetadata() & 0x08) === 0){
				$this->level->setBlock($target, BlockAPI::get(DOUBLE_COPPER_SLAB, $this->meta), true, false, true);
				return true;
			}elseif($block->getID() === COPPER_SLAB){
				$this->level->setBlock($block, BlockAPI::get(DOUBLE_COPPER_SLAB, $this->meta), true, false, true);
				return true;
			}
		}elseif(!$player->entity->inBlock($block)){
			if($block->getID() === COPPER_SLAB){
				$this->level->setBlock($block, BlockAPI::get(DOUBLE_COPPER_SLAB, $this->meta), true, false, true);
				return true;
			}
			if($fy > 0.5){
				$this->meta |= 0x08;
			}
		}else{
			return false;
		}
		$this->level->setBlock($block, $this, true, false, true);
		return true;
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