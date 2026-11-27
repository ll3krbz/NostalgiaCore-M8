<?php

class SlabBlock extends TransparentBlock{
	public static $blockID;
	public static $NAMES = [
		0 => "Stone",
		1 => "Sandstone",
		2 => "Wooden",
		3 => "Cobblestone",
		4 => "Brick",
		5 => "Stone Brick",
		6 => "Quartz",
		7 => "",
	];
	
	public function __construct($meta = 0){
		parent::__construct(SLAB, $meta, "Slab");
		$this->name = (($this->meta & 0x08) === 0x08 ? "Upper ":"") . self::$NAMES[$this->meta & 0x07] . " Slab";	
		$this->isFullBlock = false;
		$this->hardness = 30;
		$this->breakTime = 2;
		$this->material = Material::$stone;
	}
	public static function updateShape(Level $level, $x, $y, $z){
		[$id, $meta] = $level->level->getBlock($x, $y, $z);
		if(($meta & 0x08) === 0x08){
			StaticBlock::setBlockBounds($id, 0, 0.5, 0, 1, 1, 1);
		}else{
			StaticBlock::setBlockBounds($id, 0, 0, 0, 1, 0.5, 1);
		}
	}

	public static function isHalfSlabID($id){
		return $id === SLAB || $id === WOOD_SLAB || $id === COPPER_SLAB || $id === DIRT_SLAB || $id === GRASS_SLAB || $id === SOUL_SAND_SLAB || $id === GLOWSTONE_SLAB || $id === REDSTONE_LAMP_SLAB || $id === REDSTONE_LAMP_SLAB_ON || $id === SAND_SLAB || $id === GRAVEL_SLAB || $id === ROCK_SLAB;
	}

	public static function getDoubleSlabID($id){
		return match($id){
			SLAB => DOUBLE_SLAB,
			WOOD_SLAB => DOUBLE_WOOD_SLAB,
			COPPER_SLAB => DOUBLE_COPPER_SLAB,
			DIRT_SLAB => DOUBLE_DIRT_SLAB,
			GRASS_SLAB => DOUBLE_GRASS_SLAB,
			SOUL_SAND_SLAB => DOUBLE_SOUL_SAND_SLAB,
			GLOWSTONE_SLAB => DOUBLE_GLOWSTONE_SLAB,
			REDSTONE_LAMP_SLAB => DOUBLE_REDSTONE_LAMP_SLAB,
			REDSTONE_LAMP_SLAB_ON => DOUBLE_REDSTONE_LAMP_SLAB_ON,
			SAND_SLAB => DOUBLE_SAND_SLAB,
			GRAVEL_SLAB => DOUBLE_GRAVEL_SLAB,
			ROCK_SLAB => DOUBLE_ROCK_SLAB,
			default => DOUBLE_SLAB,
		};
	}

	public static function isBoxUnobstructed(Level $level, $minX, $minY, $minZ, $maxX, $maxY, $maxZ){
		foreach($level->players as $pl){
			if(!($pl->entity instanceof Entity)) continue;
			$pbb = $pl->entity->boundingBox;
			if(($maxX > $pbb->minX && $minX < $pbb->maxX) && ($maxY > ($pbb->minY + 0.21) && $minY < $pbb->maxY) && ($maxZ > $pbb->minZ && $minZ < $pbb->maxZ)){
				return false;
			}
		}
		return true;
	}

	public static function tryCombineHorizontal(Block $posBlock, int $newId, int $newMeta, bool $placingTopHalf){
		$bid = $posBlock->getID();
		$level = $posBlock->level;
		$x = $posBlock->x;
		$y = $posBlock->y;
		$z = $posBlock->z;
		if(defined("MIXED_SLAB") && $bid === MIXED_SLAB){
			$tile = ServerAPI::request()->api->tile->get($posBlock);
			if($tile instanceof Tile && $tile->class === TILE_MIXED_SLAB){
				$tmode = (int)($tile->data["Mode"] ?? 0);
				if($tmode === 0){
					$hasBottom = (int)($tile->data["BottomTileId"] ?? 0) > 0;
					$hasTop = (int)($tile->data["TopTileId"] ?? 0) > 0;
					if($placingTopHalf && $hasBottom && !$hasTop){
						if(!self::isBoxUnobstructed($level, $x, $y, $z, $x + 1, $y + 1, $z + 1)) return "blocked";
						$tile->data["TopTileId"] = $newId;
						$tile->data["TopAux"] = $newMeta & 0x07;
						ServerAPI::request()->api->tile->spawnToAll($tile);
						return true;
					}elseif(!$placingTopHalf && !$hasBottom && $hasTop){
						if(!self::isBoxUnobstructed($level, $x, $y, $z, $x + 1, $y + 1, $z + 1)) return "blocked";
						$tile->data["BottomTileId"] = $newId;
						$tile->data["BottomAux"] = $newMeta & 0x07;
						ServerAPI::request()->api->tile->spawnToAll($tile);
						return true;
					}
				}
			}
			return false;
		}
		if(!self::isHalfSlabID($bid)){
			return false;
		}
		$oldMeta = $posBlock->getMetadata();
		$oldIsTop = ($oldMeta & 0x08) !== 0;
		if($placingTopHalf && $oldIsTop) return false;
		if(!$placingTopHalf && !$oldIsTop) return false;
		if(!self::isBoxUnobstructed($level, $x, $y, $z, $x + 1, $y + 1, $z + 1)){
			return "blocked";
		}
		if($bid === $newId && ($oldMeta & 0x07) === ($newMeta & 0x07)){
			$doubleId = self::getDoubleSlabID($newId);
			$level->setBlock($posBlock, BlockAPI::get($doubleId, $newMeta & 0x07), true, true, true);
			return true;
		}
		if(!defined("MIXED_SLAB")){
			return false;
		}
		$bottomId = $oldIsTop ? $newId : $bid;
		$bottomAux = $oldIsTop ? ($newMeta & 0x07) : ($oldMeta & 0x07);
		$topId = $oldIsTop ? $bid : $newId;
		$topAux = $oldIsTop ? ($oldMeta & 0x07) : ($newMeta & 0x07);
		$level->setBlock($posBlock, BlockAPI::get(MIXED_SLAB, 0), true, true, true);
		ServerAPI::request()->api->tile->add($level, TILE_MIXED_SLAB, $x, $y, $z, [
			"id" => TILE_MIXED_SLAB,
			"x" => $x, "y" => $y, "z" => $z,
			"Mode" => 0,
			"BottomTileId" => $bottomId, "BottomAux" => $bottomAux,
			"TopTileId" => $topId, "TopAux" => $topAux,
		]);
		return true;
	}

	public static function placeHalfSlab(Block $selfBlock, Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$selfBlock->meta &= 0x07;
		$newId = $selfBlock->getID();
		$newMeta = $selfBlock->meta;
		$level = $selfBlock->level;

		if($face === 1){
			$res = self::tryCombineHorizontal($target, $newId, $newMeta, true);
			if($res === true) return true;
			if($res === "blocked") return false;
			$resBlock = self::tryCombineHorizontal($block, $newId, $newMeta, false);
			if($resBlock === true) return true;
			if($resBlock === "blocked") return false;
		}elseif($face === 0){
			$res = self::tryCombineHorizontal($target, $newId, $newMeta, false);
			if($res === true) return true;
			if($res === "blocked") return false;
			$resBlock = self::tryCombineHorizontal($block, $newId, $newMeta, true);
			if($resBlock === true) return true;
			if($resBlock === "blocked") return false;
			$selfBlock->meta |= 0x08;
		}else{
			$isMiddle = ($face == 2 || $face == 3) ? ($fx >= 0.25 && $fx <= 0.75) : ($fz >= 0.25 && $fz <= 0.75);
			if(!$isMiddle && defined("MIXED_SLAB")){
				$mode = ($face == 2 || $face == 3) ? 2 : 1;
				$bottomId = 0; $bottomAux = 0; $topId = 0; $topAux = 0;
				if($face == 2 || $face == 3){
					if($fx < 0.5){ $bottomId = $newId; $bottomAux = $newMeta; }
					else { $topId = $newId; $topAux = $newMeta; }
				}else{
					if($fz < 0.5){ $bottomId = $newId; $bottomAux = $newMeta; }
					else { $topId = $newId; $topAux = $newMeta; }
				}
				if($block->getID() === MIXED_SLAB){
					$tile = ServerAPI::request()->api->tile->get($block);
					if($tile instanceof Tile && $tile->class === TILE_MIXED_SLAB){
						$tmode = (int)($tile->data["Mode"] ?? 0);
						if($tmode === $mode){
							$hasBottom = (int)($tile->data["BottomTileId"] ?? 0) > 0;
							$hasTop = (int)($tile->data["TopTileId"] ?? 0) > 0;
							if($hasBottom xor $hasTop){
								if(!self::isBoxUnobstructed($level, $block->x, $block->y, $block->z, $block->x + 1, $block->y + 1, $block->z + 1)){
									return false;
								}
								if(!$hasBottom){ $tile->data["BottomTileId"] = $newId; $tile->data["BottomAux"] = $newMeta; }
								else { $tile->data["TopTileId"] = $newId; $tile->data["TopAux"] = $newMeta; }
								ServerAPI::request()->api->tile->spawnToAll($tile);
								return true;
							}
						}
					}
				}
				if($block->getID() === AIR || $block->isReplaceable){
					$minX = $block->x; $maxX = $block->x + 1;
					$minZ = $block->z; $maxZ = $block->z + 1;
					if($mode === 2){
						if($bottomId > 0) $maxX = $block->x + 0.5;
						else $minX = $block->x + 0.5;
					}else{
						if($bottomId > 0) $maxZ = $block->z + 0.5;
						else $minZ = $block->z + 0.5;
					}
					if(!self::isBoxUnobstructed($level, $minX, $block->y, $minZ, $maxX, $block->y + 1, $maxZ)){
						return false;
					}
					$level->setBlock($block, BlockAPI::get(MIXED_SLAB, 0), true, true, true);
					ServerAPI::request()->api->tile->add($level, TILE_MIXED_SLAB, $block->x, $block->y, $block->z, [
						"id" => TILE_MIXED_SLAB,
						"x" => $block->x, "y" => $block->y, "z" => $block->z,
						"Mode" => $mode,
						"BottomTileId" => $bottomId, "BottomAux" => $bottomAux,
						"TopTileId" => $topId, "TopAux" => $topAux,
					]);
					return true;
				}
			}
			$placingTopHalf = ($fy > 0.5);
			$resBlock = self::tryCombineHorizontal($block, $newId, $newMeta, $placingTopHalf);
			if($resBlock === true) return true;
			if($resBlock === "blocked") return false;
			if($placingTopHalf){
				$selfBlock->meta |= 0x08;
			}
		}

		if(!($block->getID() === AIR || $block->isReplaceable)){
			return false;
		}
		$isUpper = ($selfBlock->meta & 0x08) !== 0;
		$minY = $isUpper ? ($block->y + 0.5) : $block->y;
		$maxY = $isUpper ? ($block->y + 1.0) : ($block->y + 0.5);
		if(!self::isBoxUnobstructed($level, $block->x, $minY, $block->z, $block->x + 1, $maxY, $block->z + 1)){
			return false;
		}
		$level->setBlock($block, $selfBlock, true, true, true);
		return true;
	}
	
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		self::updateShape($level, $x, $y, $z);
		$id = $level->level->getBlockID($x, $y, $z);
		
		return [
			new AxisAlignedBB(
				$x + StaticBlock::$minXs[$id], $y + StaticBlock::$minYs[$id], $z + StaticBlock::$minZs[$id],
				$x + StaticBlock::$maxXs[$id], $y + StaticBlock::$maxYs[$id], $z + StaticBlock::$maxZs[$id]
				)
		];
	}
	
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		return self::placeHalfSlab($this, $item, $player, $block, $target, $face, $fx, $fy, $fz);
	}

	public function getBreakTime(Item $item, Player $player){
		if(($player->gamemode & 0x01) === 0x01){
			return 0.20;
		}
		return match ($item->getPickaxeLevel()) {
			5 => 0.4,
			4 => 0.5,
			3 => 0.75,
			2 => 0.25,
			1 => 1.5,
			default => 10,
		};
	}
	
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 1){
			return array(
				array($this->id, $this->meta & 0x07, 1),
			);
		}else{
			return array();
		}
	}
}
