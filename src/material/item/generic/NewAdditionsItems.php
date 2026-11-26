<?php

class CopperIngotItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(COPPER_INGOT, 0, $count, "Copper Ingot");
	}
}

class SpruceDoorItem extends Item{
	public function __construct($meta = 0, $count = 1){
		$this->block = BlockAPI::get(SPRUCE_DOOR_BLOCK);
		parent::__construct(SPRUCE_DOOR, 0, $count, "Spruce Door");
		$this->maxStackSize = 1;
	}
}

class BirchDoorItem extends Item{
	public function __construct($meta = 0, $count = 1){
		$this->block = BlockAPI::get(BIRCH_DOOR_BLOCK);
		parent::__construct(BIRCH_DOOR, 0, $count, "Birch Door");
		$this->maxStackSize = 1;
	}
}

class JungleDoorItem extends Item{
	public function __construct($meta = 0, $count = 1){
		$this->block = BlockAPI::get(JUNGLE_DOOR_BLOCK);
		parent::__construct(JUNGLE_DOOR, 0, $count, "Jungle Door");
		$this->maxStackSize = 1;
	}
}

class CopperDoorItem extends Item{
	public function __construct($meta = 0, $count = 1){
		$this->block = BlockAPI::get(COPPER_DOOR_BLOCK);
		parent::__construct(COPPER_DOOR, 0, $count, "Copper Door");
		$this->maxStackSize = 1;
	}
}

class BoatItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(BOAT, $meta & 0x03, $count, "Boat");
		$this->maxStackSize = 1;
		$this->isActivable = true;
	}
	public function onActivate(Level $level, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$server = ServerAPI::request();
		$y = $block->y + 0.1;
		if($target->getID() === WATER || $target->getID() === STILL_WATER){
			$y = $target->y + 0.6;
		}
		$e = $server->api->entity->add($level, ENTITY_OBJECT, OBJECT_BOAT, [
			"x" => $block->x + 0.5,
			"y" => $y,
			"z" => $block->z + 0.5,
			"yaw" => fmod($player->entity->yaw + 90, 360),
			"BoatType" => $this->meta & 0x03,
		]);
		if($e instanceof Entity){
			$server->api->entity->spawnToAll($e);
			$player->consumeSingleItem();
			return true;
		}
		return false;
	}
}

class FishingRodItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(FISHING_ROD, $meta, $count, "Fishing Rod");
		$this->maxStackSize = 1;
	}
	public function isTool(){
		return true;
	}
}

class RawFishItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(RAW_FISH, 0, $count, "Raw Cod");
	}
}

class CookedFishItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(COOKED_FISH, 0, $count, "Cooked Cod");
	}
}

class RawSalmonItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(RAW_SALMON, 0, $count, "Raw Salmon");
	}
}

class CookedSalmonItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(COOKED_SALMON, 0, $count, "Cooked Salmon");
	}
}

class ClownfishItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(CLOWNFISH, 0, $count, "Tropical Fish");
	}
}

class PufferfishItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(PUFFERFISH, 0, $count, "Pufferfish");
	}
}

class SweetBerriesItem extends Item{
	public function __construct($meta = 0, $count = 1){
		$this->block = BlockAPI::get(SWEET_BERRY_BUSH);
		parent::__construct(SWEET_BERRIES, 0, $count, "Sweet Berries");
	}
}

class FlowerPotItem extends Item{
	public function __construct($meta = 0, $count = 1){
		$this->block = BlockAPI::get(FLOWER_POT_BLOCK);
		parent::__construct(FLOWER_POT, 0, $count, "Flower Pot");
	}
}

class ItemFrameItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(ITEM_FRAME, 0, $count, "Item Frame");
		$this->isActivable = true;
	}
	public function onActivate(Level $level, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if($face < 2 || $face > 5 || $target->isTransparent){
			return false;
		}
		$dirMap = [2 => 2, 3 => 0, 4 => 1, 5 => 3];
		$dir = $dirMap[$face] ?? 0;
		$now = microtime(true);
		if(isset($player->lastItemFramePlace) && ($now - $player->lastItemFramePlace) < 0.5) return false;
		foreach($level->entityList as $e){
			if($e instanceof ItemFrame && $e->tileX === $block->x && $e->tileY === $block->y && $e->tileZ === $block->z && $e->direction === $dir){
				return false;
			}
		}
		$server = ServerAPI::request();
		$e = $server->api->entity->add($level, ENTITY_OBJECT, OBJECT_ITEM_FRAME, [
			"x" => $block->x + 0.5,
			"y" => $block->y + 0.5,
			"z" => $block->z + 0.5,
			"TileX" => $block->x,
			"TileY" => $block->y,
			"TileZ" => $block->z,
			"Direction" => $dir,
			"ItemId" => 0,
			"ItemAux" => 0,
			"ItemRotation" => 0,
		]);
		if($e instanceof Entity){
			$player->lastItemFramePlace = microtime(true);
			$server->api->entity->spawnToAll($e);
			$player->consumeSingleItem();
			return true;
		}
		return false;
	}
}

class ArmorStandItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(ARMOR_STAND, 0, $count, "Armor Stand");
		$this->maxStackSize = 1;
		$this->isActivable = true;
	}
	public function onActivate(Level $level, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if($face !== 1){
			return false;
		}
		$up = $block->getSide(1);
		if(!$block->isReplaceable || !$up->isReplaceable){
			return false;
		}
		$now = microtime(true);
		if(isset($player->lastArmorStandPlace) && ($now - $player->lastArmorStandPlace) < 0.5) return false;
		foreach($level->entityList as $e){
			if($e instanceof ArmorStand && abs($e->x - ($block->x + 0.5)) < 0.5 && abs($e->z - ($block->z + 0.5)) < 0.5 && abs($e->y - $block->y) < 1.0){
				return false;
			}
		}
		$yaw = floor((($player->entity->yaw + 180 + 22.5) / 45.0)) * 45.0;
		$server = ServerAPI::request();
		$e = $server->api->entity->add($level, ENTITY_OBJECT, OBJECT_ARMOR_STAND, [
			"x" => $block->x + 0.5,
			"y" => $block->y,
			"z" => $block->z + 0.5,
			"yaw" => fmod($yaw, 360),
		]);
		if($e instanceof Entity){
			$player->lastArmorStandPlace = microtime(true);
			$server->api->entity->spawnToAll($e);
			$player->consumeSingleItem();
			return true;
		}
		return false;
	}
}