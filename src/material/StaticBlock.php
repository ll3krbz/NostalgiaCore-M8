<?php
/**
 * Small class to hopefully optimize entities a bit
 */
class StaticBlock
{
	const DEFAULT_SLIPPERINESS = 0.6;
	const DEFAULT_HARDNESS = 0;
	
	private static $NULL_BOUNDS;
	public static $prealloc = [];
	public static $isSolid = [];
	public static $isTransparent = [];
	public static $isFlowable = [];
	public static $isReplaceable = [];
	public static $isPlaceable = [];
	public static $hasPhysics = [];
	public static $isLiquid = [];
	public static $isFullBlock = [];
	public static $material = [];
	public static $hardness = [];
	public static $destroyTime = [];
	public static $slipperiness = [];
	public static $boundingBoxes = [];
	public static $lightBlock = [];
	public static $lightEmission = [];
	public static $minXs = [], $minYs = [], $minZs = [], $maxXs = [], $maxYs = [], $maxZs = [];
	
	public static function init(){
		self::$NULL_BOUNDS = new AxisAlignedBB(0, 0, 0, 0, 0, 0);
		for($i = 0; $i < 256; ++$i) self::$lightBlock[$i] = self::$lightEmission[$i] = 0;
		foreach(Block::$class as $nonstaticname){
			/**@var Block $b*/
			$b = new $nonstaticname();
			
			self::$isSolid[$b->getID()] = $b->isSolid;
			self::$isTransparent[$b->getID()] = $b->isTransparent;
			self::$isFlowable[$b->getID()] = $b->isFlowable;
			self::$isReplaceable[$b->getID()] = $b->isReplaceable;
			self::$isPlaceable[$b->getID()] = $b->isPlaceable;
			self::$hasPhysics[$b->getID()] = $b->hasPhysics;
			self::$isLiquid[$b->getID()] = $b->isLiquid;
			self::$isFullBlock[$b->getID()] = $b->isFullBlock;
			self::$slipperiness[$b->getID()] = $b->slipperiness;
			self::$boundingBoxes[$b->getID()] = $b->boundingBox;
			self::$hardness[$b->getID()] = $b->getHardness();
			self::$destroyTime[$b->getID()] = $b->breakTime;
			self::$material[$b->getID()] = $b->material;
			self::$lightBlock[$b->getID()] = $b->lightBlock;
			self::$lightEmission[$b->getID()] = $b->lightEmission;
			self::$prealloc[$b->getID()] = $b;
			$b::$blockID = $b->getID();
			FireBlock::setFlammabilityAndCatchingChance($b->getID(), 0, 0);
			self::setBlockBounds($b->getID(), 0, 0, 0, 1, 1, 1);
		}
		
		foreach([BED_BLOCK, BED_WHITE, BED_ORANGE, BED_MAGENTA, BED_LIGHT_BLUE, BED_YELLOW, BED_LIME, BED_PINK, BED_GRAY, BED_SILVER, BED_CYAN, BED_PURPLE, BED_BLUE, BED_BROWN, BED_GREEN, BED_BLACK] as $bid){
			self::setBlockBounds($bid, 0, 0, 0, 1, 0.5625, 1);
		}
		self::setBlockBounds(CHEST, 0.025, 0, 0.025, 0.975, 0.95, 0.975);
		self::setBlockBounds(ENDER_CHEST, 0.0625, 0, 0.0625, 0.9375, 0.875, 0.9375);
		self::setBlockBounds(GRASS_PATH, 0, 0, 0, 1, 0.9375, 1);
		self::setBlockBounds(DAYLIGHT_DETECTOR, 0, 0, 0, 1, 0.375, 1);
		self::setBlockBounds(DAYLIGHT_DETECTOR_INVERTED, 0, 0, 0, 1, 0.375, 1);
		self::setBlockBounds(WATER_LILY, 0.0625, 0, 0.0625, 0.9375, 0.015625, 0.9375);
		self::setBlockBounds(FLOWER_POT_BLOCK, 0.3125, 0, 0.3125, 0.6875, 0.375, 0.6875);
		self::setBlockBounds(ACTIVATOR_RAIL, 0, 0, 0, 1, 0.125, 1);
		self::setBlockBounds(SWEET_BERRY_BUSH, 0.1, 0, 0.1, 0.9, 0.8, 0.9);
		self::setBlockBounds(SEAGRASS, 0.1, 0, 0.1, 0.9, 0.8, 0.9);
		self::setBlockBounds(DOUBLE_PLANT, 0.1, 0, 0.1, 0.9, 1.0, 0.9);
		foreach([FLOWER_PAEONIA, FLOWER_DAISY, FLOWER_HOUSTONIA, FLOWER_ORCHID, FLOWER_ALLIUM, FLOWER_ROSE] as $fid){
			self::setBlockBounds($fid, 0.3, 0.0, 0.3, 0.7, 0.6, 0.7);
		}
		foreach([DIRT_SLAB, GRASS_SLAB, SOUL_SAND_SLAB, GLOWSTONE_SLAB, REDSTONE_LAMP_SLAB, REDSTONE_LAMP_SLAB_ON, SAND_SLAB, GRAVEL_SLAB, COPPER_SLAB, ROCK_SLAB] as $sid){
			self::setBlockBounds($sid, 0, 0, 0, 1, 0.5, 1);
		}
		foreach([HEAD_STEVE, HEAD_CREEPER, HEAD_ZOMBIE, HEAD_SKELETON, HEAD_SPIDER, HEAD_PIGZOMBIE, HEAD_SLIME, HEAD_COW, HEAD_PIG, HEAD_SHEEP, HEAD_CHICKEN, HEAD_VILLAGER, HEAD_OCELOT, HEAD_POLARBEAR, HEAD_TURTLE, HEAD_GIANT, HEAD_WOLF, HEAD_FOX] as $hid){
			self::setBlockBounds($hid, 0.25, 0, 0.25, 0.75, 0.5, 0.75);
		}
		foreach([STONE_PRESSURE_PLATE, WOODEN_PRESSURE_PLATE, GOLD_PRESSURE_PLATE, IRON_PRESSURE_PLATE, COBBLE_PRESSURE_PLATE, SPRUCE_PRESSURE_PLATE, JUNGLE_PRESSURE_PLATE, BIRCH_PRESSURE_PLATE] as $pid){
			self::setBlockBounds($pid, 0.0625, 0, 0.0625, 0.9375, 0.0625, 0.9375);
		}
		self::setBlockBounds(WHEAT_BLOCK, 0, 0, 0, 1, 0.25, 1);
		self::setBlockBounds(CARROT_BLOCK, 0, 0, 0, 1, 0.25, 1);
		self::setBlockBounds(POTATO_BLOCK,0, 0, 0, 1, 0.25, 1);
		self::setBlockBounds(BEETROOT_BLOCK, 0, 0, 0, 1, 0.25, 1); //i assume it extends class Crops
		self::setBlockBounds(WHEAT_BLOCK, 0, 0, 0, 1, 0.25, 1);
		self::setBlockBounds(DEAD_BUSH, 0.1, 0, 0.1, 0.9, 0.8, 0.9);
		self::setBlockBounds(DOOR_BLOCK, 0, 0, 0, 1, 1, 1); //has bounds based on rotation
		self::setBlockBounds(FARMLAND, 0, 0, 0, 1, 0.9375, 1);
		//Fence: bounds on state
		//Fence Gate: bounds on state
		self::setBlockBounds(TALL_GRASS, 0.1, 0, 0.1, 0.9, 0.8, 0.9);
		self::setBlockBounds(MELON_STEM, 0.5 - 0.125, 0, 0.5 - 0.125, 0.5 + 0.125, 0.25, 0.5 + 0.125);
		self::setBlockBounds(PUMPKIN_STEM, 0.5 - 0.125, 0, 0.5 - 0.125, 0.5 + 0.125, 0.25, 0.5 + 0.125);
		self::setBlockBounds(SAPLING, 0.1, 0, 0.1, 0.9, 0.8, 0.9);
		self::setBlockBounds(BROWN_MUSHROOM, 0.3, 0, 0.3, 0.8, 0.4, 0.8);
		self::setBlockBounds(SLAB, 0, 0, 0, 1, 0.5, 1);
		self::setBlockBounds(RAIL, 0, 0, 0, 1, 0.125, 1);
		self::setBlockBounds(POWERED_RAIL, 0, 0, 0, 1, 0.125, 1);
		
		self::setBlockBounds(DANDELION, 0.3, 0.0, 0.3, 0.7, 0.6, 0.7); //extends Bush
		self::setBlockBounds(ROSE, 0.3, 0.0, 0.3, 0.7, 0.6, 0.7); //extends Bush
		
		self::setBlockBounds(SUGARCANE_BLOCK, 0.5 - 0.375, 0, 0.5 - 0.375, 0.5 + 0.375, 1, 0.5 + 0.375);
		self::setBlockBounds(SNOW_LAYER, 0, 0, 0, 1, 0.125, 1);
		self::setBlockBounds(CARPET, 0, 0, 0, 1, 0, 1);
		//Stairs: based on different factors
		//Stone wall: based on state
		
		//Fire related stuff
		FireBlock::setFlammabilityAndCatchingChance(PLANKS, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(DOUBLE_WOOD_SLAB, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(WOODEN_SLAB, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(FENCE, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(SPRUCE_FENCE, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(BIRCH_FENCE, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(JUNGLE_FENCE, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(OAK_WALL, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(SPRUCE_WALL, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(BIRCH_WALL, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(JUNGLE_WALL, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(VINE, 15, 100);
		FireBlock::setFlammabilityAndCatchingChance(DOUBLE_PLANT, 60, 100);
		FireBlock::setFlammabilityAndCatchingChance(SWEET_BERRY_BUSH, 60, 100);
		FireBlock::setFlammabilityAndCatchingChance(FENCE_GATE, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(SIGN, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(WALL_SIGN, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(WOODEN_STAIRS, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(BIRCH_WOODEN_STAIRS, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(SPRUCE_WOODEN_STAIRS, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(JUNGLE_WOODEN_STAIRS, 5, 20);
		FireBlock::setFlammabilityAndCatchingChance(TRUNK, 5, 5);
		FireBlock::setFlammabilityAndCatchingChance(LEAVES, 30, 60);
		FireBlock::setFlammabilityAndCatchingChance(BOOKSHELF, 30, 20);
		FireBlock::setFlammabilityAndCatchingChance(TNT, 15, 100);
		FireBlock::setFlammabilityAndCatchingChance(TALL_GRASS, 60, 100);
		FireBlock::setFlammabilityAndCatchingChance(WOOL, 30, 60);
		FireBlock::setFlammabilityAndCatchingChance(CARPET, 30, 60);
		FireBlock::setFlammabilityAndCatchingChance(COAL_BLOCK, 5, 5);
		FireBlock::setFlammabilityAndCatchingChance(HAY_BALE, 60, 20);
		FireBlock::setFlammabilityAndCatchingChance(SPONGE, 30, 60);
	}
	
	public static function getMaterial($blockID){
		return self::$material[$blockID] ?? Material::$air;
	}
	
	public static function setBlockBounds($blockID, $minX, $minY, $minZ, $maxX, $maxY, $maxZ){
		self::$maxXs[$blockID] = $maxX;
		self::$maxYs[$blockID] = $maxY;
		self::$maxZs[$blockID] = $maxZ;
		
		self::$minXs[$blockID] = $minX;
		self::$minYs[$blockID] = $minY;
		self::$minZs[$blockID] = $minZ;
	}
	
	public static function getAABB($id, $x, $y, $z){
		return new AxisAlignedBB(self::$minXs[$id] + $x, self::$minYs[$id] + $y, self::$minZs[$id] + $z, self::$maxXs[$id] + $x, self::$maxYs[$id] + $y, self::$maxZs[$id] + $z); //TODO get bb from self::$boundingBoxes ?
	}
	
	public static function getBlock($id){
		return self::$prealloc[$id] ?? self::$prealloc[0]; //accessing preallocated instances is faster Block::$class[$id] ?? Block::$class[0];
	}
	
	public static function getHardness($id){
		return self::$hardness[$id] ??  StaticBlock::DEFAULT_HARDNESS;
	}
	
	//TODO: use static block min/max
	public static function getBoundingBoxForBlockCoords($id, $x, $y, $z){
		/**@var AxisAlignedBB $bb*/
		$bb = self::$boundingBoxes[$id] ?? false;
		if($bb === false){
			return clone self::$NULL_BOUNDS;
		}
		$bb = clone $bb;
		return $bb->setBounds($x + $bb->minX, $y + $bb->minY, $z + $bb->minZ, $x + $bb->maxX, $y + $bb->maxY, $z + $bb->maxZ);
	}
	
	
	public static function getSlipperiness($id){
		return self::$slipperiness[$id] ?? StaticBlock::DEFAULT_SLIPPERINESS;
	}
	
	public static function getIsSolid($id){
		return self::$isSolid[$id] ?? false;
	}
	
	public static function getIsTransparent($id){
		return self::$isTransparent[$id] ?? false;
	}
	
	public static function getIsFlowable($id){
		return self::$isFlowable[$id] ?? false;
	}
	
	public static function getIsReplaceable($id){
		return self::$isReplaceable[$id] ?? false;
	}
	
	public static function getIsPlaceable($id){
		return self::$isPlaceable[$id] ?? false;
	}
	
	public static function getHasPhysics($id){
		return self::$hasPhysics[$id] ??  false;
	}
	
	public static function getIsLiquid($id){
		return self::$isLiquid[$id] ?? false;
	}
	
	public static function getIsFullBlock($id){
		return self::$isFullBlock[$id] ?? false;
	}
}

