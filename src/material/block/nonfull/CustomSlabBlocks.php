<?php

abstract class CustomHalfSlabBlock extends TransparentBlock{
	public $doubleBlockID;
	public $dropItemID;
	public $requiresPickaxe = false;

	public function __construct($id, $doubleBlockID, $meta, $name, $hardness = 2.5, $breakTime = 0.6, $material = null, $requiresPickaxe = false){
		parent::__construct($id, $meta, $name);
		$this->doubleBlockID = $doubleBlockID;
		$this->dropItemID = $id;
		$this->requiresPickaxe = $requiresPickaxe;
		$this->isFullBlock = (($this->meta & 0x08) === 0x08);
		$this->hardness = $hardness;
		$this->breakTime = $breakTime;
		$this->material = $material ?? Material::$dirt;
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
				$tx = $block->x; $ty = $block->y; $tz = $block->z;
				if($block->getID() !== AIR && $block->getID() !== $this->id && $block->getID() !== MIXED_SLAB){
				}
				$mode = ($face == 2 || $face == 3) ? 2 : 1;
				$bottomId = 0; $bottomAux = 0; $topId = 0; $topAux = 0;
				if($face == 2 || $face == 3){
					if($fx < 0.5){ $bottomId = $this->id; $bottomAux = $this->meta & 0x07; }
					else { $topId = $this->id; $topAux = $this->meta & 0x07; }
				}else{
					if($fz < 0.5){ $bottomId = $this->id; $bottomAux = $this->meta & 0x07; }
					else { $topId = $this->id; $topAux = $this->meta & 0x07; }
				}
				if($block->getID() === MIXED_SLAB){
					$tile = ServerAPI::request()->api->tile->get($block);
					if($tile instanceof Tile && $tile->class === TILE_MIXED_SLAB){
						$tmode = (int)($tile->data["Mode"] ?? 0);
						if($tmode === $mode){
							$hasBottom = (int)($tile->data["BottomTileId"] ?? 0) > 0;
							$hasTop = (int)($tile->data["TopTileId"] ?? 0) > 0;
							if($hasBottom xor $hasTop){
								if(!$hasBottom){ $tile->data["BottomTileId"] = $this->id; $tile->data["BottomAux"] = $this->meta & 0x07; }
								else { $tile->data["TopTileId"] = $this->id; $tile->data["TopAux"] = $this->meta & 0x07; }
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
			if($target->getID() === $this->id and ($target->getMetadata() & 0x08) === 0x08){
				$this->level->setBlock($target, BlockAPI::get($this->doubleBlockID, $this->meta), true, false, true);
				return true;
			}elseif($block->getID() === $this->id){
				$this->level->setBlock($block, BlockAPI::get($this->doubleBlockID, $this->meta), true, false, true);
				return true;
			}
			$this->meta |= 0x08;
		}elseif($face === 1){
			if($target->getID() === $this->id and ($target->getMetadata() & 0x08) === 0){
				$this->level->setBlock($target, BlockAPI::get($this->doubleBlockID, $this->meta), true, false, true);
				return true;
			}elseif($block->getID() === $this->id){
				$this->level->setBlock($block, BlockAPI::get($this->doubleBlockID, $this->meta), true, false, true);
				return true;
			}
		}elseif(!$player->entity->inBlock($block)){
			if($block->getID() === $this->id){
				$this->level->setBlock($block, BlockAPI::get($this->doubleBlockID, $this->meta), true, false, true);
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
		if($this->requiresPickaxe && $item->getPickaxeLevel() < 1){
			return [];
		}
		return [[$this->dropItemID, 0, 1]];
	}
}

abstract class CustomDoubleSlabBlock extends SolidBlock{
	public $halfBlockID;
	public $requiresPickaxe = false;

	public function __construct($id, $halfBlockID, $meta, $name, $hardness = 2.5, $breakTime = 0.6, $material = null, $requiresPickaxe = false){
		parent::__construct($id, $meta, $name);
		$this->halfBlockID = $halfBlockID;
		$this->requiresPickaxe = $requiresPickaxe;
		$this->hardness = $hardness;
		$this->breakTime = $breakTime;
		$this->material = $material ?? Material::$dirt;
		$this->lightBlock = 255;
	}

	public function getDrops(Item $item, Player $player){
		if($this->requiresPickaxe && $item->getPickaxeLevel() < 1){
			return [];
		}
		return [[$this->halfBlockID, 0, 2]];
	}
}

class DirtSlabBlock extends CustomHalfSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(DIRT_SLAB, DOUBLE_DIRT_SLAB, $meta, "Dirt Slab", 2.5, 0.5, Material::$dirt); }
}
class DoubleDirtSlabBlock extends CustomDoubleSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(DOUBLE_DIRT_SLAB, DIRT_SLAB, $meta, "Double Dirt Slab", 2.5, 0.5, Material::$dirt); }
}
class GrassSlabBlock extends CustomHalfSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(GRASS_SLAB, DOUBLE_GRASS_SLAB, $meta, "Grass Slab", 3, 0.6, Material::$dirt); $this->dropItemID = DIRT_SLAB; }
}
class DoubleGrassSlabBlock extends CustomDoubleSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(DOUBLE_GRASS_SLAB, DIRT_SLAB, $meta, "Double Grass Slab", 3, 0.6, Material::$dirt); }
}
class SoulSandSlabBlock extends CustomHalfSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(SOUL_SAND_SLAB, DOUBLE_SOUL_SAND_SLAB, $meta, "Soul Sand Slab", 2.5, 0.5, Material::$sand); }
}
class DoubleSoulSandSlabBlock extends CustomDoubleSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(DOUBLE_SOUL_SAND_SLAB, SOUL_SAND_SLAB, $meta, "Double Soul Sand Slab", 2.5, 0.5, Material::$sand); }
}
class GlowstoneSlabBlock extends CustomHalfSlabBlock implements LightingBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(GLOWSTONE_SLAB, DOUBLE_GLOWSTONE_SLAB, $meta, "Glowstone Slab", 1.5, 0.3, Material::$glass);
		$this->lightEmission = 15;
	}
	public function getMaxLightValue(){ return 15; }
}
class DoubleGlowstoneSlabBlock extends CustomDoubleSlabBlock implements LightingBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(DOUBLE_GLOWSTONE_SLAB, GLOWSTONE_SLAB, $meta, "Double Glowstone Slab", 1.5, 0.3, Material::$glass);
		$this->lightEmission = 15;
	}
	public function getMaxLightValue(){ return 15; }
}
class RedstoneLampSlabBlock extends CustomHalfSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(REDSTONE_LAMP_SLAB, DOUBLE_REDSTONE_LAMP_SLAB, $meta, "Redstone Lamp Slab", 1.5, 0.3, Material::$glass);
		$this->isActivable = true;
	}
	public function onActivate(Item $item, Player $player){
		$this->level->setBlock($this, BlockAPI::get(REDSTONE_LAMP_SLAB_ON, $this->meta), true, false, true);
		return true;
	}
}
class DoubleRedstoneLampSlabBlock extends CustomDoubleSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(DOUBLE_REDSTONE_LAMP_SLAB, REDSTONE_LAMP_SLAB, $meta, "Double Redstone Lamp Slab", 1.5, 0.3, Material::$glass);
		$this->isActivable = true;
	}
	public function onActivate(Item $item, Player $player){
		$this->level->setBlock($this, BlockAPI::get(DOUBLE_REDSTONE_LAMP_SLAB_ON, $this->meta), true, false, true);
		return true;
	}
}
class RedstoneLampSlabOnBlock extends CustomHalfSlabBlock implements LightingBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(REDSTONE_LAMP_SLAB_ON, DOUBLE_REDSTONE_LAMP_SLAB_ON, $meta, "Lit Redstone Lamp Slab", 1.5, 0.3, Material::$glass);
		$this->dropItemID = REDSTONE_LAMP_SLAB;
		$this->isActivable = true;
		$this->lightEmission = 15;
	}
	public function getMaxLightValue(){ return 15; }
	public function onActivate(Item $item, Player $player){
		$this->level->setBlock($this, BlockAPI::get(REDSTONE_LAMP_SLAB, $this->meta), true, false, true);
		return true;
	}
}
class DoubleRedstoneLampSlabOnBlock extends CustomDoubleSlabBlock implements LightingBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(DOUBLE_REDSTONE_LAMP_SLAB_ON, REDSTONE_LAMP_SLAB, $meta, "Lit Double Redstone Lamp Slab", 1.5, 0.3, Material::$glass);
		$this->isActivable = true;
		$this->lightEmission = 15;
	}
	public function getMaxLightValue(){ return 15; }
	public function onActivate(Item $item, Player $player){
		$this->level->setBlock($this, BlockAPI::get(DOUBLE_REDSTONE_LAMP_SLAB, $this->meta), true, false, true);
		return true;
	}
}
class SandSlabBlock extends CustomHalfSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(SAND_SLAB, DOUBLE_SAND_SLAB, $meta, "Sand Slab", 2.5, 0.5, Material::$sand); }
}
class DoubleSandSlabBlock extends CustomDoubleSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(DOUBLE_SAND_SLAB, SAND_SLAB, $meta, "Double Sand Slab", 2.5, 0.5, Material::$sand); }
}
class GravelSlabBlock extends CustomHalfSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(GRAVEL_SLAB, DOUBLE_GRAVEL_SLAB, $meta, "Gravel Slab", 3, 0.6, Material::$sand); }
}
class DoubleGravelSlabBlock extends CustomDoubleSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(DOUBLE_GRAVEL_SLAB, GRAVEL_SLAB, $meta, "Double Gravel Slab", 3, 0.6, Material::$sand); }
}
class RockSlabBlock extends CustomHalfSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(ROCK_SLAB, DOUBLE_ROCK_SLAB, $meta, "Stone Slab", 30, 2, Material::$stone, true); }
}
class DoubleRockSlabBlock extends CustomDoubleSlabBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(DOUBLE_ROCK_SLAB, ROCK_SLAB, $meta, "Double Stone Slab", 30, 2, Material::$stone, true); }
}

class MixedSlabBlock extends SolidBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(MIXED_SLAB, $meta, "Mixed Slab");
		$this->hardness = 15;
		$this->breakTime = 1.5;
		$this->material = Material::$stone;
		$this->lightBlock = 255;
	}
	public function getDrops(Item $item, Player $player){
		$tile = ServerAPI::request()->api->tile->get($this);
		if($tile instanceof Tile && $tile->class === TILE_MIXED_SLAB){
			$drops = [];
			$bottomId = (int)($tile->data["BottomTileId"] ?? $tile->data["bottomId"] ?? 0);
			$bottomMeta = (int)($tile->data["BottomAux"] ?? $tile->data["bottomMeta"] ?? 0);
			$topId = (int)($tile->data["TopTileId"] ?? $tile->data["topId"] ?? 0);
			$topMeta = (int)($tile->data["TopAux"] ?? $tile->data["topMeta"] ?? 0);
			if($bottomId > 0) $drops[] = [$bottomId, $bottomMeta, 1];
			if($topId > 0) $drops[] = [$topId, $topMeta, 1];
			if(count($drops) > 0) return $drops;
		}
		return [[SLAB, 0, 2]];
	}
	public function onBreak(Item $item, Player $player){
		$this->level->setBlock($this, new AirBlock(), true, true, true);
		return true;
	}
}