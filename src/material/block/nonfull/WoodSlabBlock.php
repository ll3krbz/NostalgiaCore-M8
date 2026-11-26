<?php
//TODO make it extend SlabBlock
class WoodSlabBlock extends TransparentBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(WOOD_SLAB, $meta, "Wooden Slab");
		$names = array(
			0 => "Oak",
			1 => "Spruce",
			2 => "Birch",
			3 => "Jungle",
		);
		$this->name = (($this->meta & 0x08) === 0x08 ? "Upper ":"") . $names[$this->meta & 0x07] . " Wooden Slab";	
		if(($this->meta & 0x08) === 0x08){
			$this->isFullBlock = true;
		}else{
			$this->isFullBlock = false;
		}		
		$this->hardness = 30;
		$this->breakTime = 2;
		$this->material = Material::$wood;
	}
	
	public static function updateShape(Level $level, $x, $y, $z){
		
		[$id, $meta] = $level->level->getBlock($x, $y, $z);
		
		if(($meta & 0x08) == 0x08){
			StaticBlock::setBlockBounds($id, 0, 0, 0, 1, 1, 1);
		}else{
			$bottom = (($meta ^ 8) >> 3) & 1;
			if($bottom) StaticBlock::setBlockBounds($id, 0, 0, 0, 1, 0.5, 1);
			else StaticBlock::setBlockBounds($id, 0, 0.5, 0, 1, 1, 1);
		}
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
			$this->meta &= 0x07;
			if($face >= 2 && defined("MIXED_SLAB")){
				$isMiddle = ($face == 2 || $face == 3) ? ($fx >= 0.25 && $fx <= 0.75) : ($fz >= 0.25 && $fz <= 0.75);
				if(!$isMiddle){
					$mode = ($face == 2 || $face == 3) ? 2 : 1;
					$bottomId = 0; $bottomAux = 0; $topId = 0; $topAux = 0;
					if($face == 2 || $face == 3){
						if($fx < 0.5){ $bottomId = WOOD_SLAB; $bottomAux = $this->meta & 0x07; }
						else { $topId = WOOD_SLAB; $topAux = $this->meta & 0x07; }
					}else{
						if($fz < 0.5){ $bottomId = WOOD_SLAB; $bottomAux = $this->meta & 0x07; }
						else { $topId = WOOD_SLAB; $topAux = $this->meta & 0x07; }
					}
					if($block->getID() === MIXED_SLAB){
						$tile = ServerAPI::request()->api->tile->get($block);
						if($tile instanceof Tile && $tile->class === TILE_MIXED_SLAB){
							$tmode = (int)($tile->data["Mode"] ?? 0);
							if($tmode === $mode){
								$hasBottom = (int)($tile->data["BottomTileId"] ?? 0) > 0;
								$hasTop = (int)($tile->data["TopTileId"] ?? 0) > 0;
								if($hasBottom xor $hasTop){
									if(!$hasBottom){ $tile->data["BottomTileId"] = WOOD_SLAB; $tile->data["BottomAux"] = $this->meta & 0x07; }
									else { $tile->data["TopTileId"] = WOOD_SLAB; $tile->data["TopAux"] = $this->meta & 0x07; }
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
				if($target->getID() === WOOD_SLAB and ($target->getMetadata() & 0x08) === 0x08 and ($target->getMetadata() & 0x07) === ($this->meta & 0x07)){
					$this->level->setBlock($target, BlockAPI::get(DOUBLE_WOOD_SLAB, $this->meta), true, false, true);
					return true;
				}elseif($block->getID() === WOOD_SLAB){
					$bottomMeta = ($block->getMetadata() & 0x08) === 0 ? ($block->getMetadata() & 0x07) : ($this->meta & 0x07);
					$this->level->setBlock($block, BlockAPI::get(DOUBLE_WOOD_SLAB, $bottomMeta), true, false, true);
					return true;
				}else{
					$this->meta |= 0x08;
				}
			}elseif($face === 1){
				if($target->getID() === WOOD_SLAB and ($target->getMetadata() & 0x08) === 0){
					$this->level->setBlock($target, BlockAPI::get(DOUBLE_WOOD_SLAB, $target->getMetadata() & 0x07), true, false, true);
					return true;
				}elseif($block->getID() === WOOD_SLAB){
					$bottomMeta = ($block->getMetadata() & 0x08) === 0 ? ($block->getMetadata() & 0x07) : ($this->meta & 0x07);
					$this->level->setBlock($block, BlockAPI::get(DOUBLE_WOOD_SLAB, $bottomMeta), true, false, true);
					return true;
				}
			}elseif(!$player->entity->inBlock($block)){
				if($block->getID() === WOOD_SLAB){
					$bottomMeta = ($block->getMetadata() & 0x08) === 0 ? ($block->getMetadata() & 0x07) : ($this->meta & 0x07);
					$this->level->setBlock($block, BlockAPI::get(DOUBLE_WOOD_SLAB, $bottomMeta), true, false, true);
					return true;
				}else{
					if($fy > 0.5){
						$this->meta |= 0x08;
					}
				}
			}else{
				return false;
			}
			if($block->getID() === WOOD_SLAB){
				$bottomMeta = ($block->getMetadata() & 0x08) === 0 ? ($block->getMetadata() & 0x07) : ($this->meta & 0x07);
				$this->level->setBlock($block, BlockAPI::get(DOUBLE_WOOD_SLAB, $bottomMeta), true, false, true);
				return true;
			}
			$this->level->setBlock($block, $this, true, false, true);
			return true;
	}

	public function getBreakTime(Item $item, Player $player){
		if(($player->gamemode & 0x01) === 0x01){
			return 0.20;
		}
		if(!$item->isAxe()) return 3;
		
		return match ($item->getLevel()) {
			5 => 0.4,
			4 => 0.5,
			3 => 0.75,
			2 => 0.25,
			1 => 1.5,
			default => 3,
		};
	}
	
	public function getDrops(Item $item, Player $player){
		return array(
				array($this->id, $this->meta & 0x07, 1),
		);
	}
}
