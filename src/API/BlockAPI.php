<?php

class BlockAPI{
	public static $creativeHotbarSlots = [];
	public static $reverseCreativeLookup = [];
	public static $creative = [
		//Building
		[STONE, 0],
		[COBBLESTONE, 0],
		[STONE_BRICKS, 0],
		[STONE_BRICKS, 1],
		[STONE_BRICKS, 2],
		[MOSS_STONE, 0],
		[WOODEN_PLANKS, 0],
		[WOODEN_PLANKS, 1],
		[WOODEN_PLANKS, 2],
		[WOODEN_PLANKS, 3],
		[BRICKS, 0],

		[DIRT, 0],
		[GRASS, 0],
		[CLAY_BLOCK, 0],
		[SANDSTONE, 0],
		[SANDSTONE, 1],
		[SANDSTONE, 2],
		[SAND, 0],
		[GRAVEL, 0],
		[TRUNK, 0],
		[TRUNK, 1],
		[TRUNK, 2],
		[TRUNK, 3],
		[NETHER_BRICKS, 0],
		[NETHERRACK, 0],
		[BEDROCK, 0],
		[COBBLESTONE_STAIRS, 0],
		[OAK_WOODEN_STAIRS, 0],
		[SPRUCE_WOODEN_STAIRS, 0],
		[BIRCH_WOODEN_STAIRS, 0],
		[JUNGLE_WOODEN_STAIRS, 0],
		[BRICK_STAIRS, 0],
		[SANDSTONE_STAIRS, 0],
		[STONE_BRICK_STAIRS, 0],
		[NETHER_BRICKS_STAIRS, 0],
		[QUARTZ_STAIRS, 0],
		[SLAB, 0],
		[SLAB, 1],
		[WOODEN_SLAB, 0],
		[WOODEN_SLAB, 1],
		[WOODEN_SLAB, 2],
		[WOODEN_SLAB, 3],
		[SLAB, 3],
		[SLAB, 4],
		[SLAB, 5],
		[SLAB, 6],
		[QUARTZ_BLOCK, 0],
		[QUARTZ_BLOCK, 1],
		[QUARTZ_BLOCK, 2],
		[COAL_ORE, 0],
		[IRON_ORE, 0],
		[GOLD_ORE, 0],
		[DIAMOND_ORE, 0],
		[LAPIS_ORE, 0],
		[REDSTONE_ORE, 0],
		[OBSIDIAN, 0],
		[ICE, 0],
		[SNOW_BLOCK, 0],

		//Decoration
		[COBBLESTONE_WALL, 0],
		[COBBLESTONE_WALL, 1],
		[GOLD_BLOCK, 0],
		[IRON_BLOCK, 0],
		[DIAMOND_BLOCK, 0],
		[LAPIS_BLOCK, 0],
		[COAL_BLOCK, 0],
		[SNOW_LAYER, 0],
		[GLASS, 0],
		[GLOWSTONE_BLOCK, 0],
		[NETHER_REACTOR, 0],
		[WOOL, 0],
		[WOOL, 7],
		[WOOL, 6],
		[WOOL, 5],
		[WOOL, 4],
		[WOOL, 3],
		[WOOL, 2],
		[WOOL, 1],
		[WOOL, 15],
		[WOOL, 14],
		[WOOL, 13],
		[WOOL, 12],
		[WOOL, 11],
		[WOOL, 10],
		[WOOL, 9],
		[WOOL, 8],
		[LADDER, 0],
		[SPONGE, 0],
		[GLASS_PANE, 0],
		[WOODEN_DOOR, 0],
		[TRAPDOOR, 0],
		[FENCE, 0],
		[FENCE_GATE, 0],
		[IRON_BARS, 0],
		[BED, 0],
		[BOOKSHELF, 0],
		[PAINTING, 0],
		[WORKBENCH, 0],
		[STONECUTTER, 0],
		[CHEST, 0],
		[FURNACE, 0],
		[DANDELION, 0],
		[CYAN_FLOWER, 0],
		[BROWN_MUSHROOM, 0],
		[RED_MUSHROOM, 0],
		[CACTUS, 0],
		[MELON_BLOCK, 0],
		[PUMPKIN, 0],
		[LIT_PUMPKIN, 0],
		[COBWEB, 0],
		[HAY_BALE, 0],
		[TALL_GRASS, 1],
		[TALL_GRASS, 2],
		[DEAD_BUSH, 0],
		[SAPLING, 0],
		[SAPLING, 1],
		[SAPLING, 2],
		[SAPLING, 3],
		[LEAVES, 0],
		[LEAVES, 1],
		[LEAVES, 2],
		[LEAVES, 3],
		[CAKE, 0],
		[SIGN, 0],
		[CARPET, 0],
		[CARPET, 7],
		[CARPET, 6],
		[CARPET, 5],
		[CARPET, 4],
		[CARPET, 3],
		[CARPET, 2],
		[CARPET, 1],
		[CARPET, 15],
		[CARPET, 14],
		[CARPET, 13],
		[CARPET, 12],
		[CARPET, 11],
		[CARPET, 10],
		[CARPET, 9],
		[CARPET, 8],

		//Tools
		[RAIL, 0],
		[POWERED_RAIL, 0],
		[TORCH, 0],
		[BUCKET, 0],
		[BUCKET, 8],
		[BUCKET, 10],
		[TNT, 0],
		[IRON_HOE, 0],
		[IRON_SWORD, 0],
		[BOW, 0],
		[SHEARS, 0],
		[FLINT_AND_STEEL, 0],
		[CLOCK, 0],
		[COMPASS, 0],
		[MINECART, 0],
		[SPAWN_EGG, MOB_CHICKEN],
		[SPAWN_EGG, MOB_COW],
		[SPAWN_EGG, MOB_PIG],
		[SPAWN_EGG, MOB_SHEEP],

		//Seeds
		[SUGARCANE, 0],
		[WHEAT, 0],
		[SEEDS, 0],
		[MELON_SEEDS, 0],
		[PUMPKIN_SEEDS, 0],
		[CARROT, 0],
		[POTATO, 0],
		[BEETROOT_SEEDS, 0],
		[EGG, 0],
		[DYE, 0],
		[DYE, 7],
		[DYE, 6],
		[DYE, 5],
		[DYE, 4],
		[DYE, 3],
		[DYE, 2],
		[DYE, 1],
		[DYE, 15],
		[DYE, 14],
		[DYE, 13],
		[DYE, 12],
		[DYE, 11],
		[DYE, 10],
		[DYE, 9],
		[DYE, 8],
		[REDSTONE, 0],
		[GLOWSTONE_DUST, 0],
		[COPPER_ORE, 0],
		[COPPER_BLOCK, 0],
		[COPPER_INGOT, 0],
		[COPPER_GRATE, 0],
		[COPPER_BULB, 0],
		[COPPER_FENCE, 0],
		[COPPER_STAIRS, 0],
		[COPPER_SLAB, 0],
		[COPPER_DOOR, 0],
		[COPPER_TRAPDOOR, 0],
		[COPPER_WALL, 0],
		[GLOWSTONE_ORE, 0],
		[NETHER_QUARTZ_ORE, 0],
		[MYCELIUM, 0],
		[GRASS_PATH, 0],
		[SOUL_SAND, 0],
		[SLIME_BLOCK, 0],
		[SLIMEBALL, 0],
		[ENDER_CHEST, 0],
		[JUKEBOX, 0],
		[LEVER, 0],
		[REDSTONE_LAMP, 0],
		[DAYLIGHT_DETECTOR, 0],
		[ACTIVATOR_RAIL, 0],
		[STONE_BUTTON, 0],
		[WOOD_BUTTON, 0],
		[SPRUCE_BUTTON, 0],
		[BIRCH_BUTTON, 0],
		[JUNGLE_BUTTON, 0],
		[COBBLE_BUTTON, 0],
		[GOLD_BUTTON, 0],
		[IRON_BUTTON, 0],
		[STONE_PRESSURE_PLATE, 0],
		[WOODEN_PRESSURE_PLATE, 0],
		[SPRUCE_PRESSURE_PLATE, 0],
		[BIRCH_PRESSURE_PLATE, 0],
		[JUNGLE_PRESSURE_PLATE, 0],
		[COBBLE_PRESSURE_PLATE, 0],
		[GOLD_PRESSURE_PLATE, 0],
		[IRON_PRESSURE_PLATE, 0],
		[SPRUCE_DOOR, 0],
		[BIRCH_DOOR, 0],
		[JUNGLE_DOOR, 0],
		[IRON_DOOR, 0],
		[SPRUCE_TRAPDOOR, 0],
		[BIRCH_TRAPDOOR, 0],
		[JUNGLE_TRAPDOOR, 0],
		[IRON_TRAPDOOR, 0],
		[SPRUCE_FENCE, 0],
		[BIRCH_FENCE, 0],
		[JUNGLE_FENCE, 0],
		[OAK_WALL, 0],
		[SPRUCE_WALL, 0],
		[BIRCH_WALL, 0],
		[JUNGLE_WALL, 0],
		[BRICK_WALL, 0],
		[QUARTZ_WALL, 0],
		[CHISELED_QUARTZ_WALL, 0],
		[IRON_WALL, 0],
		[SANDSTONE_WALL, 0],
		[STONE_BRICK_WALL, 0],
		[MOSSY_STONE_BRICK_WALL, 0],
		[CRACKED_STONE_BRICK_WALL, 0],
		[PURE_STONE_WALL, 0],
		[DIRT_SLAB, 0],
		[GRASS_SLAB, 0],
		[SOUL_SAND_SLAB, 0],
		[GLOWSTONE_SLAB, 0],
		[REDSTONE_LAMP_SLAB, 0],
		[SAND_SLAB, 0],
		[GRAVEL_SLAB, 0],
		[ROCK_SLAB, 0],
		[BROWN_MUSHROOM_BLOCK, 14],
		[RED_MUSHROOM_BLOCK, 14],
		[VINE, 0],
		[WATER_LILY, 0],
		[SEAGRASS, 0],
		[SWEET_BERRIES, 0],
		[DOUBLE_PLANT, 0],
		[DOUBLE_PLANT, 1],
		[DOUBLE_PLANT, 2],
		[DOUBLE_PLANT, 3],
		[DOUBLE_PLANT, 4],
		[DOUBLE_PLANT, 5],
		[FLOWER_PAEONIA, 0],
		[FLOWER_DAISY, 0],
		[FLOWER_HOUSTONIA, 0],
		[FLOWER_ORCHID, 0],
		[FLOWER_ALLIUM, 0],
		[FLOWER_ROSE, 0],
		[FLOWER_POT, 0],
		[ITEM_FRAME, 0],
		[ARMOR_STAND, 0],
		[SADDLE, 0],
		[FISHING_ROD, 0],
		[BOAT, 0],
		[BOAT, 1],
		[BOAT, 2],
		[BOAT, 3],
		[RAW_FISH, 0],
		[COOKED_FISH, 0],
		[RAW_SALMON, 0],
		[COOKED_SALMON, 0],
		[CLOWNFISH, 0],
		[PUFFERFISH, 0],
		[BED, 1],
		[BED, 2],
		[BED, 3],
		[BED, 4],
		[BED, 5],
		[BED, 6],
		[BED, 7],
		[BED, 8],
		[BED, 9],
		[BED, 10],
		[BED, 11],
		[BED, 12],
		[BED, 13],
		[BED, 14],
		[BED, 15],
		[STAINED_GLASS, 0],
		[STAINED_GLASS, 1],
		[STAINED_GLASS, 2],
		[STAINED_GLASS, 3],
		[STAINED_GLASS, 4],
		[STAINED_GLASS, 5],
		[STAINED_GLASS, 6],
		[STAINED_GLASS, 7],
		[STAINED_GLASS, 8],
		[STAINED_GLASS, 9],
		[STAINED_GLASS, 10],
		[STAINED_GLASS, 11],
		[STAINED_GLASS, 12],
		[STAINED_GLASS, 13],
		[STAINED_GLASS, 14],
		[STAINED_GLASS, 15],
		[STAINED_GLASS_PANE, 0],
		[STAINED_GLASS_PANE, 1],
		[STAINED_GLASS_PANE, 2],
		[STAINED_GLASS_PANE, 3],
		[STAINED_GLASS_PANE, 4],
		[STAINED_GLASS_PANE, 5],
		[STAINED_GLASS_PANE, 6],
		[STAINED_GLASS_PANE, 7],
		[STAINED_GLASS_PANE, 8],
		[STAINED_GLASS_PANE, 9],
		[STAINED_GLASS_PANE, 10],
		[STAINED_GLASS_PANE, 11],
		[STAINED_GLASS_PANE, 12],
		[STAINED_GLASS_PANE, 13],
		[STAINED_GLASS_PANE, 14],
		[STAINED_GLASS_PANE, 15],
		[HEAD_STEVE, 0],
		[HEAD_CREEPER, 0],
		[HEAD_ZOMBIE, 0],
		[HEAD_SKELETON, 0],
		[HEAD_SPIDER, 0],
		[HEAD_PIGZOMBIE, 0],
		[HEAD_SLIME, 0],
		[HEAD_COW, 0],
		[HEAD_PIG, 0],
		[HEAD_SHEEP, 0],
		[HEAD_CHICKEN, 0],
		[HEAD_VILLAGER, 0],
		[HEAD_OCELOT, 0],
		[HEAD_POLARBEAR, 0],
		[HEAD_TURTLE, 0],
		[HEAD_GIANT, 0],
		[HEAD_WOLF, 0],
		[HEAD_FOX, 0],
		[SPAWN_EGG, MOB_WOLF],
		[SPAWN_EGG, MOB_VILLAGER],
		[SPAWN_EGG, MOB_SQUID],
		[SPAWN_EGG, MOB_SNOWMAN],
		[SPAWN_EGG, MOB_OCELOT],
		[SPAWN_EGG, MOB_POLAR_BEAR],
		[SPAWN_EGG, MOB_COD],
		[SPAWN_EGG, MOB_SALMON],
		[SPAWN_EGG, MOB_PUFFERFISH],
		[SPAWN_EGG, MOB_TROPICAL_FISH],
		[SPAWN_EGG, MOB_ZOMBIE],
		[SPAWN_EGG, MOB_CREEPER],
		[SPAWN_EGG, MOB_SKELETON],
		[SPAWN_EGG, MOB_SPIDER],
		[SPAWN_EGG, MOB_PIGMAN],
		[SPAWN_EGG, MOB_SLIME],
		[SPAWN_EGG, MOB_FOX],
		[SPAWN_EGG, MOB_TURTLE],
		[SPAWN_EGG, MOB_FROG],
		[SPAWN_EGG, MOB_ZOMBIE_VILLAGER],
		[SPAWN_EGG, MOB_GIANT],
		[SPAWN_EGG, MOB_VILLAGER_ALT],
		[BROWN_MUSHROOM_BLOCK, 0],
		[RED_MUSHROOM_BLOCK, 0],
		[GLOWING_OBSIDIAN, 0],
		[NETHER_REACTOR, 1],
		[NETHER_REACTOR, 2],
		[INFO_UPDATE, 0],
		[INFO_UPDATE2, 0],
		[WATER, 0],
		[LAVA, 0],
		[FIRE, 0],
		[CAMERA, 0],
		[NETHER_QUARTZ, 0],
		[WOODEN_SWORD, 0],
		[STONE_SWORD, 0],
		[GOLD_SWORD, 0],
		[DIAMOND_SWORD, 0],
		[ARROW, 0],
		[WOODEN_SHOVEL, 0],
		[STONE_SHOVEL, 0],
		[IRON_SHOVEL, 0],
		[GOLD_SHOVEL, 0],
		[DIAMOND_SHOVEL, 0],
		[WOODEN_PICKAXE, 0],
		[STONE_PICKAXE, 0],
		[IRON_PICKAXE, 0],
		[GOLD_PICKAXE, 0],
		[DIAMOND_PICKAXE, 0],
		[WOODEN_AXE, 0],
		[STONE_AXE, 0],
		[IRON_AXE, 0],
		[GOLD_AXE, 0],
		[DIAMOND_AXE, 0],
		[WOODEN_HOE, 0],
		[STONE_HOE, 0],
		[GOLD_HOE, 0],
		[DIAMOND_HOE, 0],
		[BUCKET, 1],
		[LEATHER_CAP, 0],
		[LEATHER_TUNIC, 0],
		[LEATHER_PANTS, 0],
		[LEATHER_BOOTS, 0],
		[CHAIN_HELMET, 0],
		[CHAIN_CHESTPLATE, 0],
		[CHAIN_LEGGINGS, 0],
		[CHAIN_BOOTS, 0],
		[IRON_HELMET, 0],
		[IRON_CHESTPLATE, 0],
		[IRON_LEGGINGS, 0],
		[IRON_BOOTS, 0],
		[GOLD_HELMET, 0],
		[GOLD_CHESTPLATE, 0],
		[GOLD_LEGGINGS, 0],
		[GOLD_BOOTS, 0],
		[DIAMOND_HELMET, 0],
		[DIAMOND_CHESTPLATE, 0],
		[DIAMOND_LEGGINGS, 0],
		[DIAMOND_BOOTS, 0],
		[COAL, 0],
		[COAL, 1],
		[IRON_INGOT, 0],
		[GOLD_INGOT, 0],
		[DIAMOND, 0],
		[STICK, 0],
		[FLINT, 0],
		[CLAY, 0],
		[BRICK, 0],
		[NETHER_BRICK, 0],
		[LEATHER, 0],
		[FEATHER, 0],
		[STRING, 0],
		[BONE, 0],
		[GUNPOWDER, 0],
		[PAPER, 0],
		[BOOK, 0],
		[SNOWBALL, 0],
		[SUGAR, 0],
		[APPLE, 0],
		[BAKED_POTATO, 0],
		[BEETROOT, 0],
		[BREAD, 0],
		[PUMPKIN_PIE, 0],
		[BOWL, 0],
		[MUSHROOM_STEW, 0],
		[BEETROOT_SOUP, 0],
		[RAW_PORKCHOP, 0],
		[COOKED_PORKCHOP, 0],
		[RAW_BEEF, 0],
		[STEAK, 0],
		[RAW_CHICKEN, 0],
		[COOKED_CHICKEN, 0],

	];
	private $server;
	private $scheduledUpdates = [];
	private $randomUpdates = [];

	/**
	 * @param int $id item id
	 * @param int $meta item metadata
	 * @return false|int false if item is not accessible from creative mode, otherwise slot id in BlockAPI::$creative
	 */
	public static function hasCreativeItem($id, $meta){
		$rind = ($id << 24) | ($meta);
		return static::$reverseCreativeLookup[$rind] ?? false;
	}
	
	function __construct(){
		$this->server = ServerAPI::request();
		foreach(static::$creative as $slot => [$id, $meta]){
			$rind = ($id << 24) | ($meta);
			static::$reverseCreativeLookup[$rind] = $slot;
		}
		
		self::$creativeHotbarSlots[0] = static::hasCreativeItem(STONE, 0);
		self::$creativeHotbarSlots[1] = static::hasCreativeItem(COBBLESTONE, 0);
		self::$creativeHotbarSlots[2] = static::hasCreativeItem(DIRT, 0);
		self::$creativeHotbarSlots[3] = static::hasCreativeItem(PLANKS, 0);
		self::$creativeHotbarSlots[4] = static::hasCreativeItem(PLANKS, 1);
		self::$creativeHotbarSlots[5] = static::hasCreativeItem(TORCH, 0);
		self::$creativeHotbarSlots[6] = static::hasCreativeItem(BRICK_STAIRS, 0);
		self::$creativeHotbarSlots[7] = static::hasCreativeItem(COBBLE_WALL, 0);
		self::$creativeHotbarSlots[8] = static::hasCreativeItem(SAPLING, 0);
		
	}

	public static function get($id, $meta = 0, $v = false){
		if(isset(Block::$class[$id])){
			$classname = Block::$class[$id];
			$b = new $classname($meta);
		}else{
			$b = new GenericBlock((int) $id, $meta);
		}
		if($v instanceof Position){
			$b->position($v);
		}
		return $b;
	}

	public function init(){
		$this->server->schedule(1, [$this, "blockUpdateTick"], [], true);
		$this->server->api->console->register("setblock", "<x> <y> <z> <block[:damage]>", [$this, "commandHandler"]);
		$this->server->api->console->register("give", "<player> <item[:damage]> [amount]", [$this, "commandHandler"]);
		$this->server->api->console->register("id", "Check id of item", [$this, "commandHandler"]);
		$this->server->api->console->cmdWhitelist("id");
	}

	public function commandHandler($cmd, $args, $issuer, $alias){
		$output = "";
		switch($cmd){
			case "id":
				if(!($issuer instanceof Player)){
					$output .= "Run this command in-game!";
					break;
				}
				$itemheld = $issuer->getSlot($issuer->slot);
				$output = self::getItem($itemheld->getID(), $itemheld->getMetadata())."";
				break;
			case "setblock":
				if(!($issuer instanceof Player)){
					if(count($args) < 5){
						$output .= "Usage: /setblock <x> <y> <z> <level> <block[:damage]>";
						break;
					}else{
						if(!is_numeric($args[0]) or !is_numeric($args[1]) or !is_numeric($args[2])){
							$output .= "You need to use a numeric coords!";
							break;
						}
						$level = $this->server->api->level->get($args[3]);
						if($level === false){
							$output .= "Unknown level";
							break;
						}
						$block = self::fromString($args[4])->getBlock();
					}
				}else{
					if(count($args) < 4){
						$output .= "Usage: /setblock <x> <y> <z> <block[:damage]>";
						break;
					}
					
					$level = $issuer->entity->level;
					$block = self::fromString($args[3])->getBlock();
				}

				$coords = [];
				for($i = 0; $i < 3; $i++){
					if($args[$i] === '~'){
						if($i === 0) $coord = $issuer->entity->x;
						elseif($i === 1) $coord = $issuer->entity->y;
						else $coord = $issuer->entity->z;
						$coords[$i] = round($coord, 0);
					}
					elseif(is_numeric($args[$i])){
						$val = (int) $args[$i];
						if($i === 1){
							if($val >= 0 and $val <= 127){
								$coords[$i] = $val;
							}
						}elseif($level->level->infinite || ($val >= 0 and $val <= 255)){
							$coords[$i] = $val;
						}
					}
				}
				if(!isset($coords[2])){
					$output .= "Usage: /setblock <x> <y> <z> <block[:damage]>";
					break;
				}

				$pos = new Position($coords[0], $coords[1], $coords[2], $level);
				if(!($block instanceof Block)){
					$output .= "Usage: /setblock <x> <y> <z> <block[:damage]>";
					break;
				}else{
					$level->setBlock($pos, $block, true, false, true);
					$output .= "Placed $block in ".implode(", ", $coords).", w:".$level->getName();
				}
				break;
			case "give":
				$player = $this->server->api->player->get($args[0] ?? "");
				
				if($player instanceof Player){			
					$item = self::fromString($args[1] ?? "");
					if(($player->gamemode & 0x01) === 0x01){
						return "Player is in creative mode.";
					}
					if($item->getID() === 0){
						return "You cannot give an air block to a player.";
					}
					
					if(!isset($args[2])){
						$item->count = $item->getMaxStackSize();
					}else{
						$item->count = (int) $args[2];
					}
					
					$player->addItem($item->getID(), $item->getMetadata(), $item->count);
					$output .= "Giving ".$item->count." of ".$item->getName()." (".$item->getID().":".$item->getMetadata().") to ".$player->username;
					break;
				}else{
					$item = self::fromString($args[0] ?? "");	
					if(!($issuer instanceof Player)){
						return "You cant give an item to a non-player.";
					}
					if(($issuer->gamemode & 0x01) === 0x01){
						$output .= "You are in creative mode.";
						break;
					}
					if($item->getID() === 0){
						$output .= "You cannot give an air block to a player.";
						break;
					}

					if(!isset($args[1])){
						$item->count = $item->getMaxStackSize();
					}else{
						$item->count = (int) $args[1];
					}

					$issuer->addItem($item->getID(), $item->getMetadata(), $item->count);
					$output .= "Giving ".$item->count." of ".$item->getName()." (".$item->getID().":".$item->getMetadata().") to ".$issuer->username;
					break;
				}
		}
		return $output;
	}

	public static function blockIDFromString($str){
		if(defined(strtoupper($str))){
			$ida = explode(":", constant(strtoupper($str)));
			if(count($ida) === 2){}
			return (int) $ida[0];
		}else if(is_numeric($str)){
			return (int) $str;
		}
	}
	
	public static function fromString($str, $multiple = false){
		if($multiple === true){
			$blocks = [];
			foreach(explode(",", $str) as $b){
				$blocks[] = BlockAPI::fromString($b, false);
			}
			return $blocks;
		}else{
			$b = explode(":", str_replace(" ", "_", trim($str)));
			if(!isset($b[1])){
				$meta = 0;
			}else{
				$meta = ((int) $b[1]) & 0xFFFF;
			}

			if(defined(strtoupper($b[0]))){
				$explodedString = explode(":", constant(strtoupper($b[0])));
				if(count($explodedString) === 2){
					$meta = (int) $explodedString[1];
				}
				$item = BlockAPI::getItem(constant(strtoupper($b[0])), $meta);
				if($item->getID() === AIR and strtoupper($b[0]) !== "AIR"){
					$item = BlockAPI::getItem(((int) $b[0]) & 0xFFFF, $meta);
				}
			}else{
				$item = BlockAPI::getItem(((int) $b[0]) & 0xFFFF, $meta);
			}
			return $item;
		}
	}

	public static function getItem($id, $meta = 0, $count = 1){
		$id = (int) $id;
		if(isset(Item::$class[$id])){
			$classname = Item::$class[$id];
			$i = new $classname($meta, $count);
		}else{
			$i = new Item($id, $meta, $count);
		}
		return $i;
	}

	public function playerBlockBreak(Player $player, Vector3 $vector){
		$target = $player->level->getBlock($vector);
		$item = $player->getSlot($player->slot);

		if($this->server->api->dhandle("player.block.touch", ["type" => "break", "player" => $player, "target" => $target, "item" => $item]) === false){
			if($this->server->api->dhandle("player.block.break.bypass", ["player" => $player, "target" => $target, "item" => $item]) !== true){
				return $this->cancelAction($target, $player, false);
			}
		}
		
		$currentTime = microtime(true);
		$isIndestructible = (!$target->isBreakable($item, $player) && $this->server->api->dhandle("player.block.break.invalid", ["player" => $player, "target" => $target, "item" => $item]) !== true);
		$isAdventure = ($player->gamemode & 0x02) === 0x02;
		$progress = $target->getDestroyProgress($player);
		
		$tooFast = false;
		if($progress == 0 || is_nan($progress)){
			$exceptedTimeMS = INF;
			$tooFast = true;
		}else{
			$exceptedTimeMS = ceil(PocketMinecraftServer::$BLOCK_BREAKING_PROGRESS / $progress)*0.05;
			
		}
		
		if($player->gamemode == 1){ //creative
			$exceptedTimeMS = 0.05; //1 block/tick
			$tooFast = false;
		}
		
		$exceptedTimeAfter = $player->lastBreak + $exceptedTimeMS;
		if($currentTime < $exceptedTimeAfter) $tooFast = true;
		if($isIndestructible || $isAdventure || $tooFast){
			if($this->server->api->dhandle("player.block.break.bypass", ["player" => $player, "target" => $target, "item" => $item]) !== true){
				if($tooFast){
					ConsoleAPI::warn("{$player->username} tried destroying block({$target->getID()} {$target->getMetadata()}) too fast($currentTime < $exceptedTimeAfter)");
				}
				return $this->cancelAction($target, $player, false);
			}
		}
		$player->lastBreak = $currentTime;

		if($this->server->api->dhandle("player.block.break", ["player" => $player, "target" => $target, "item" => $item]) !== false){
			$drops = $target->getDrops($item, $player);
			if($target->onBreak($item, $player) === false){
				return $this->cancelAction($target, $player, false);
			}
			
			$item->mineBlock($target, $player);
		}else{
			return $this->cancelAction($target, $player, false);
		}


		if(is_array($drops) && ($player->gamemode & 0x01) === 0x00 and count($drops) > 0){
			foreach($drops as $drop){
				$this->server->api->entity->drop(new Position($target->x + 0.5, $target->y, $target->z + 0.5, $target->level), BlockAPI::getItem($drop[0] & 0xFFFF, $drop[1] & 0xFFFF, $drop[2]));
			}
		}
		return false;
	}

	private function cancelAction(Block $block, Player $player, $send = true){
		$player->addBlockUpdateIntoQueue($block->x, $block->y, $block->z, $block->getID(), $block->getMetadata());
		if($send === true){
			$player->sendInventory();
		}
		return false;
	}

	public function playerBlockAction(Player $player, Vector3 $vector, $face, $fx, $fy, $fz){
		if($face < 0 or $face > 5){
			return false;
		}

		$target = $player->level->getBlock($vector);
		$block = $target->getSide($face);
		$item = $player->getHeldItem();

		if($target->getID() === AIR and $this->server->api->dhandle("player.block.place.invalid", ["player" => $player, "block" => $block, "target" => $target, "item" => $item]) !== true){ //If no block exists or not allowed in CREATIVE
			if($this->server->api->dhandle("player.block.place.bypass", ["player" => $player, "block" => $block, "target" => $target, "item" => $item]) !== true){
				$this->cancelAction($target, $player);
				return $this->cancelAction($block, $player);
			}
		}

		if($this->server->api->dhandle("player.block.touch", ["type" => "place", "player" => $player, "block" => $block, "target" => $target, "item" => $item]) === false){
			if($this->server->api->dhandle("player.block.place.bypass", ["player" => $player, "block" => $block, "target" => $target, "item" => $item]) !== true){
				return $this->cancelAction($block, $player);
			}
		}
		
		$sneakingWithItem = ($player->entity instanceof Entity && $player->entity->crouched === true && $item->getID() !== AIR);
		if(!$sneakingWithItem){
			if(($target->getID() === SIGN_POST || $target->getID() === WALL_SIGN) && ($item->getID() === DYE || $item->getID() === PAPER)){
				$signTile = $this->server->api->tile->get($target);
				if($signTile instanceof Tile && $signTile->class === TILE_SIGN){
					$newColor = ($item->getID() === PAPER) ? 0 : ($item->getMetadata() & 0x0f);
					$signTile->data["TextColor"] = $newColor;
					$this->server->api->tile->spawnToAll($signTile);
					return false;
				}
			}
			StaticBlock::getBlock($target->getID())::interact($target->level, $target->x, $target->y, $target->z, $player);

			if($target->isActivable === true){
				if($this->server->api->dhandle("player.block.activate", ["player" => $player, "block" => $block, "target" => $target, "item" => $item]) !== false and $target->onActivate($item, $player) === true){
					return false;
				}
			}
		}

		if(($player->gamemode & 0x02) === 0x02){ //Adventure mode!!
			if($this->server->api->dhandle("player.block.place.bypass", ["player" => $player, "block" => $block, "target" => $target, "item" => $item]) !== true){
				return $this->cancelAction($block, $player);
			}
		}

		if($block->y > 127 or $block->y < 0){
			return false;
		}

		if($item->isActivable === true && $item->onActivate($player->level, $player, $block, $target, $face, $fx, $fy, $fz) === true){
			return false;
		}

		if($item->isPlaceable()){
			$hand = $item->getBlock();
			$hand->position($block);
		}elseif($block->getID() === FIRE){
			$player->level->fastSetBlockUpdate($block->x, $block->y, $block->z, 0, 0, true, false);
			return false;
		}else{
			return $this->cancelAction($block, $player, false);
		}

		$isHandSlab = SlabBlock::isHalfSlabID($hand->getID());
		$isSlabMatch = ($isHandSlab && (SlabBlock::isHalfSlabID($block->getID()) || $block->getID() === MIXED_SLAB || SlabBlock::isHalfSlabID($target->getID()) || $target->getID() === MIXED_SLAB));
		if(!($block->isReplaceable === true or $isSlabMatch)){
			$this->cancelAction($target, $player, false);
			return $this->cancelAction($block, $player);
		}

		if($target->isReplaceable === true){
			$block = $target;
			$hand->position($block);
		}
		
		if(!$isHandSlab && $hand->isSolid === true && (!BedBlock::isBedID($hand->getID()) && $hand->getID() != CARPET)){
			foreach($block->level->players as $pl){
				$aabbs = $hand->getCollisionBoundingBoxes($block->level, $block->x, $block->y, $block->z, $pl->entity);
				foreach($aabbs as $aabb){
					$playerbb = $pl->entity->boundingBox;
					if(($aabb->maxX > $playerbb->minX && $aabb->minX < $playerbb->maxX) && ($aabb->maxY > ($playerbb->minY+0.21) && $aabb->minY < $playerbb->maxY) && ($aabb->maxZ > $playerbb->minZ && $aabb->minZ < $playerbb->maxZ)){
						$this->cancelAction($target, $player, false);
						return $this->cancelAction($block, $player);
					}
				}
			}
		}

		if($this->server->api->dhandle("player.block.place", ["player" => $player, "block" => $block, "target" => $target, "item" => $item]) === false){
			$this->cancelAction($target, $player, false);
			return $this->cancelAction($block, $player);
		}elseif($hand->place($item, $player, $block, $target, $face, $fx, $fy, $fz) === false){
			$this->cancelAction($target, $player, false);
			$tTile = $this->server->api->tile->get($target);
			if($tTile instanceof Tile){
				$tTile->spawn($player);
			}
			return $this->cancelAction($block, $player);
		}
		$realTarget = $player->level->getBlock($target);
		$player->addBlockUpdateIntoQueue($realTarget->x, $realTarget->y, $realTarget->z, $realTarget->getID(), $realTarget->getMetadata());
		$tTile = $this->server->api->tile->get($realTarget);
		if($tTile instanceof Tile){
			$tTile->spawn($player);
		}
		$real = $player->level->getBlock($block);
		$player->addBlockUpdateIntoQueue($real->x, $real->y, $real->z, $real->getID(), $real->getMetadata());
		$bTile = $this->server->api->tile->get($real);
		if($bTile instanceof Tile){
			$bTile->spawn($player);
		}
		if($hand->getID() === SIGN_POST or $hand->getID() === WALL_SIGN){
			$t = $this->server->api->tile->addSign($player->level, $block->x, $block->y, $block->z);
			$t->data["creator"] = $player->username;
		}
		if($hand instanceof MobHeadBlock){
			static $headTypes = [
				HEAD_STEVE => 0, HEAD_CREEPER => 1, HEAD_ZOMBIE => 2, HEAD_SKELETON => 3,
				HEAD_SPIDER => 4, HEAD_PIGZOMBIE => 5, HEAD_SLIME => 6, HEAD_COW => 7,
				HEAD_PIG => 8, HEAD_SHEEP => 9, HEAD_CHICKEN => 10, HEAD_VILLAGER => 11,
				HEAD_OCELOT => 12, HEAD_POLARBEAR => 13, HEAD_TURTLE => 14, HEAD_GIANT => 15,
				HEAD_WOLF => 16, HEAD_FOX => 17,
			];
			$skullType = $headTypes[$hand->getID()] ?? 0;
			$rot = ($hand->meta & 0x0F);
			$this->server->api->tile->add($player->level, TILE_MOB_HEAD, $block->x, $block->y, $block->z, [
				"id" => "Skull",
				"x" => $block->x,
				"y" => $block->y,
				"z" => $block->z,
				"Rot" => $rot,
				"SkullType" => $skullType,
			]);
		}

		$player->consumeSingleItem();

		return false;
	}

	public function blockUpdate(Position $pos, $type = BLOCK_UPDATE_NORMAL){
		$block = StaticBlock::getBlock($pos->level->level->getBlockID($pos->x, $pos->y, $pos->z));
		if($block === false){
			return false;
		}
		$level = $block::onUpdate($pos->level, $pos->x, $pos->y, $pos->z, $type);
		
		return $level;
	}
	

	
	public function blockUpdateAround(Position $pos, $type = BLOCK_UPDATE_NORMAL, $delay = false){
		
		if($type == BLOCK_UPDATE_NORMAL){
			try{
				throw new Exception("Deprecated: tried updating $pos using BLOCK_UPDATE_NORMAL.");
			}catch(Exception $e){
				ConsoleAPI::error($e->getMessage());
				ConsoleAPI::error($e->getTraceAsString());
			}
			return;
		}
		
		if($delay !== false){
			$this->scheduleBlockUpdate($pos->getSide(0), $delay, $type);
			$this->scheduleBlockUpdate($pos->getSide(1), $delay, $type);
			$this->scheduleBlockUpdate($pos->getSide(2), $delay, $type);
			$this->scheduleBlockUpdate($pos->getSide(3), $delay, $type);
			$this->scheduleBlockUpdate($pos->getSide(4), $delay, $type);
			$this->scheduleBlockUpdate($pos->getSide(5), $delay, $type);
		}else{
			$this->blockUpdate($pos->getSide(0), $type);
			$this->blockUpdate($pos->getSide(1), $type);
			$this->blockUpdate($pos->getSide(2), $type);
			$this->blockUpdate($pos->getSide(3), $type);
			$this->blockUpdate($pos->getSide(4), $type);
			$this->blockUpdate($pos->getSide(5), $type);
		}
	}
	
	public function removeAllBlockUpdates(Level $level){
		$update = $this->server->query("SELECT x,y,z,level,type FROM blockUpdates WHERE level = '{$level->getName()}';");
		if($update instanceof SQLite3Result){
			while(($up = $update->fetchArray(SQLITE3_ASSOC)) !== false){
				$index = $up["x"] . "." . $up["y"] . "." . $up["z"] . "." . $up["level"] . "." . $up["type"];
				unset($this->scheduledUpdates[$index]);
			}
			$this->server->query("DELETE FROM blockUpdates WHERE level = '{$level->getName()}';");
		}
	}
	
	public function scheduleBlockUpdateXYZ(Level $level, $x, $y, $z, $type = BLOCK_UPDATE_SCHEDULED, $delay = false){
		$type = (int) $type;
		if($delay < 0){
			return false;
		}
		
		$index = $x . "." . $y . "." . $z . "." . $level->getName() . "." . $type;
		$delay = microtime(true) + $delay * 0.05;
		if(!isset($this->scheduledUpdates[$index])){
			$this->scheduledUpdates[$index] = new Position($x, $y, $z, $level); //TODO dont create a position
			$this->server->query("INSERT INTO blockUpdates (x, y, z, level, type, delay) VALUES ($x, $y, $z, '{$level->getName()}', $type, $delay);");
			return true;
		}
		return false;
	}
	
	public function scheduleBlockUpdate(Position $pos, $delay, $type = BLOCK_UPDATE_SCHEDULED){
		return $this->scheduleBlockUpdateXYZ($pos->level, $pos->x, $pos->y, $pos->z, $type, $delay);
	}


	public function blockUpdateTick(){
		$time = microtime(true);
		if(count($this->scheduledUpdates) > 0){
			$update = $this->server->query("SELECT x,y,z,level,type FROM blockUpdates WHERE delay <= " . $time . ";");
			if($update instanceof SQLite3Result){
				$upp = [];
				while(($up = $update->fetchArray(SQLITE3_ASSOC)) !== false){
					$index = $up["x"] . "." . $up["y"] . "." . $up["z"] . "." . $up["level"] . "." . $up["type"];
					if(isset($this->scheduledUpdates[$index])){
						$upp[] = [(int) $up["type"], $this->scheduledUpdates[$index]];
						unset($this->scheduledUpdates[$index]);
					}
				}
				$this->server->query("DELETE FROM blockUpdates WHERE delay <= " . $time . ";");
				foreach($upp as $b){
					$this->blockUpdate($b[1], $b[0]);
				}
			}
		}
	}
	
	/**
	 * @deprecated random updates are handled differently now.
	 */
	public function nextRandomUpdate(Position $pos){
		
	}
}
