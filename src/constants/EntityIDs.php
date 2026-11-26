<?php

define("ENTITY_PLAYER", 1);

define("ENTITY_MOB", 2);
	define("MOB_CHICKEN", 10);
	define("MOB_COW", 11);
	define("MOB_PIG", 12);
	define("MOB_SHEEP", 13);
	define("MOB_WOLF", 14);
	define("MOB_VILLAGER", 15);
	define("MOB_VILLAGER_ALT", 120);
	define("MOB_SQUID", 17);
	define("MOB_SNOWMAN", 21);
	define("MOB_OCELOT", 22);
	define("MOB_POLAR_BEAR", 26);
	define("MOB_COD", 27);
	define("MOB_SALMON", 28);
	define("MOB_PUFFERFISH", 29);
	define("MOB_TROPICAL_FISH", 30);

	define("MOB_ZOMBIE", 32);
	define("MOB_CREEPER", 33);
	define("MOB_SKELETON", 34);
	define("MOB_SPIDER", 35);
	define("MOB_PIGMAN", 36);
	define("MOB_SLIME", 37);
	define("MOB_FOX", 38);
	define("MOB_TURTLE", 39);
	define("MOB_FROG", 40);
	define("MOB_ZOMBIE_VILLAGER", 44);
	define("MOB_ZOMBIE_VILLAGER_ALT", 121);
	define("MOB_GIANT", 53);

define("ENTITY_OBJECT", 3);
	define("OBJECT_BOAT", 41);
	define("OBJECT_TRIPOD_CAMERA", 62);
	define("OBJECT_PRIMEDTNT", 65);
	define("OBJECT_ITEM_FRAME", 71);
	define("OBJECT_ARMOR_STAND", 78);
	define("OBJECT_ARROW", 80);
	define("OBJECT_SNOWBALL", 81);
	define("OBJECT_EGG", 82);
	define("OBJECT_PAINTING", 83);
	define("OBJECT_MINECART", 84);
	define("OBJECT_FISHING_HOOK", 90);

define("ENTITY_ITEM", 4);
	define("ENTITY_ITEM_TYPE", 64);

define("ENTITY_FALLING", 5);
	define("FALLING_SAND", 66);

define("TILE_SIGN", "Sign");
define("TILE_CHEST", "Chest");
	define("CHEST_SLOTS", 27);
define("TILE_FURNACE", "Furnace");
	define("FURNACE_SLOTS", 3);
define("TILE_ENDER_CHEST", "EnderChest");
define("TILE_JUKEBOX", "Jukebox");
define("TILE_MIXED_SLAB", "MixedSlab");
define("TILE_MOB_HEAD", "Skull");
define("TILE_FLOWER_POT", "FlowerPot");

const CORRECT_ENTITY_CLASSES = [
	ENTITY_PLAYER => true,
	ENTITY_MOB => [
		MOB_CHICKEN => true,
		MOB_COW => true,
		MOB_PIG => true,
		MOB_SHEEP => true,
		MOB_WOLF => true,
		MOB_VILLAGER => true,
		MOB_VILLAGER_ALT => true,
		MOB_SQUID => true,
		MOB_SNOWMAN => true,
		MOB_OCELOT => true,
		MOB_POLAR_BEAR => true,
		MOB_COD => true,
		MOB_SALMON => true,
		MOB_PUFFERFISH => true,
		MOB_TROPICAL_FISH => true,
		MOB_ZOMBIE => true,
		MOB_SKELETON => true,
		MOB_SPIDER => true,
		MOB_CREEPER => true,
		MOB_PIGMAN => true,
		MOB_SLIME => true,
		MOB_FOX => true,
		MOB_TURTLE => true,
		MOB_FROG => true,
		MOB_ZOMBIE_VILLAGER => true,
		MOB_ZOMBIE_VILLAGER_ALT => true,
		MOB_GIANT => true,
	],
	ENTITY_OBJECT => [
		OBJECT_BOAT => true,
		OBJECT_TRIPOD_CAMERA => true,
		OBJECT_PRIMEDTNT => true,
		OBJECT_ITEM_FRAME => true,
		OBJECT_ARMOR_STAND => true,
		OBJECT_ARROW => true,
		OBJECT_SNOWBALL => true,
		OBJECT_EGG => true,
		OBJECT_PAINTING => true,
		OBJECT_MINECART => true,
		OBJECT_FISHING_HOOK => true,
	],
	ENTITY_ITEM => true,
	ENTITY_FALLING => [
		FALLING_SAND => true,
	],
];
