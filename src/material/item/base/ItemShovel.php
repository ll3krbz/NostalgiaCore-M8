<?php

class ItemShovel extends ItemTool
{
	public function isShovel(){
		return true;
	}

	public function getLevel(){
		return match ($this->id) {
			WOODEN_SHOVEL => 1,
			GOLDEN_SHOVEL => 2,
			STONE_SHOVEL => 3,
			IRON_SHOVEL => 4,
			DIAMOND_SHOVEL => 5,
			default => false,
		};
	}
	
	public function __construct($id, $meta = 0, $count = 1, $name = "Unknown"){
		parent::__construct($id, $meta, $count, $name);
		$this->isActivable = true;
	}
	public function onActivate(Level $level, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if($face !== 0 && $target->getID() === GRASS && $target->getSide(1)->getID() === AIR){
			$level->setBlock($target, BlockAPI::get(GRASS_PATH, 0), true, false, true);
			$this->hurtAndBreak(1, $player);
			return true;
		}
		return false;
	}
	public function canDestroySpecial($id, $meta){
		return $id == SNOW_LAYER || $id == SNOW_BLOCK;
	}
	public function getDestroySpeed($id, $meta){
		$effMult = ItemTool::TIER_EFFICIENCY_MULTIPLIER[$this->getLevel()] ?? ItemTool::TIER_EFFICIENCY_MULTIPLIER[0];
		if(in_array($id, [GRASS, DIRT, MYCELIUM, GRASS_PATH, SAND, GRAVEL, SOUL_SAND, SNOW_LAYER, SNOW_BLOCK, CLAY_BLOCK, FARMLAND, DIRT_SLAB, DOUBLE_DIRT_SLAB, GRASS_SLAB, DOUBLE_GRASS_SLAB, SAND_SLAB, DOUBLE_SAND_SLAB, GRAVEL_SLAB, DOUBLE_GRAVEL_SLAB, SOUL_SAND_SLAB, DOUBLE_SOUL_SAND_SLAB], true)) return $effMult;
		return parent::getDestroySpeed($id, $meta);
	}
}

