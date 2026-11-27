<?php

class EnderChestBlock extends TransparentBlock implements LightingBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(ENDER_CHEST, $meta, "Ender Chest");
		$this->isActivable = true;
		$this->isFullBlock = false;
		$this->hardness = 112.5;
		$this->breakTime = 22.5;
		$this->material = Material::$stone;
		$this->lightEmission = 7;
	}
	public function getMaxLightValue(){
		return 7;
	}
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		return [new AxisAlignedBB($x + 0.0625, $y, $z + 0.0625, $x + 0.9375, $y + 0.875, $z + 0.9375)];
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$faces = [0 => 4, 1 => 2, 2 => 5, 3 => 3];
		$this->meta = $faces[$player->entity->getDirection()] ?? 2;
		$this->level->setBlock($block, $this, true, false, true);
		ServerAPI::request()->api->tile->add($this->level, TILE_ENDER_CHEST, $this->x, $this->y, $this->z, [
			"id" => TILE_ENDER_CHEST,
			"x" => $this->x,
			"y" => $this->y,
			"z" => $this->z,
		]);
		return true;
	}
	public function onActivate(Item $item, Player $player){
		if($this->getSide(1)->isTransparent !== true){
			return true;
		}
		$server = ServerAPI::request();
		$tile = $server->api->tile->get($this);
		if($tile === false){
			$tile = $server->api->tile->add($this->level, TILE_ENDER_CHEST, $this->x, $this->y, $this->z, [
				"id" => TILE_ENDER_CHEST,
				"x" => $this->x,
				"y" => $this->y,
				"z" => $this->z,
			]);
		}
		$tile->openInventory($player);
		return true;
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 1){
			return [[OBSIDIAN, 0, 8]];
		}
		return [];
	}
}

class JukeboxBlock extends SolidBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(JUKEBOX, $meta, "Jukebox");
		$this->isActivable = true;
		$this->hardness = 10;
		$this->breakTime = 2;
		$this->material = Material::$wood;
		$this->lightBlock = 255;
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$this->level->setBlock($block, $this, true, false, true);
		ServerAPI::request()->api->tile->add($this->level, TILE_JUKEBOX, $this->x, $this->y, $this->z, [
			"id" => TILE_JUKEBOX,
			"x" => $this->x,
			"y" => $this->y,
			"z" => $this->z,
			"Record" => 0,
		]);
		return true;
	}
	public function onActivate(Item $item, Player $player){
		$server = ServerAPI::request();
		$tile = $server->api->tile->get($this);
		if($tile === false){
			$tile = $server->api->tile->add($this->level, TILE_JUKEBOX, $this->x, $this->y, $this->z, [
				"id" => TILE_JUKEBOX,
				"x" => $this->x,
				"y" => $this->y,
				"z" => $this->z,
				"Record" => 0,
			]);
		}
		$current = (int)($tile->data["Record"] ?? 0);
		if($current > 0){
			$server->api->entity->drop(new Position($this->x + 0.5, $this->y + 1.0, $this->z + 0.5, $this->level), BlockAPI::getItem($current, 0, 1));
			$tile->data["Record"] = 0;
			$this->meta = 0;
			$this->level->fastSetBlockUpdate($this->x, $this->y, $this->z, JUKEBOX, 0, true);
			return true;
		}
		$this->meta = ($this->meta + 1) & 0x0F;
		$this->level->fastSetBlockUpdate($this->x, $this->y, $this->z, JUKEBOX, $this->meta, true);
		return true;
	}
	public function getDrops(Item $item, Player $player){
		$drops = [[JUKEBOX, 0, 1]];
		$tile = ServerAPI::request()->api->tile->get($this);
		if($tile instanceof Tile && !empty($tile->data["Record"])){
			$drops[] = [(int)$tile->data["Record"], 0, 1];
		}
		return $drops;
	}
}

class SlimeBlock extends TransparentBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(SLIME_BLOCK, $meta, "Slime Block");
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->slipperiness = 0.8;
		$this->material = Material::$clay;
	}
	public static function fallOn(Level $level, $x, $y, $z, Entity $entity, $fallDistance){
		if(!$entity->crouched){
			$entity->fallDistance = 0;
			if($entity->speedY < -0.1){
				$entity->speedY = -$entity->speedY * 0.85;
			}
		}
	}
	public function getDrops(Item $item, Player $player){
		return [[SLIME_BLOCK, 0, 1]];
	}
}

class GrassPathBlock extends TransparentBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(GRASS_PATH, $meta, "Grass Path");
		$this->isFullBlock = false;
		$this->hardness = 3.25;
		$this->breakTime = 0.65;
		$this->material = Material::$dirt;
		$this->lightBlock = 255;
	}
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		return [new AxisAlignedBB($x, $y, $z, $x + 1, $y + 0.9375, $z + 1)];
	}
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		$above = $level->level->getBlockID($x, $y + 1, $z);
		if(StaticBlock::getIsSolid($above) && !StaticBlock::getIsTransparent($above)){
			$level->fastSetBlockUpdate($x, $y, $z, DIRT, 0, true);
		}
	}
	public function getDrops(Item $item, Player $player){
		return [[DIRT, 0, 1]];
	}
}

class MyceliumBlock extends SolidBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(MYCELIUM, $meta, "Mycelium");
		$this->hardness = 3;
		$this->breakTime = 0.6;
		$this->material = Material::$dirt;
		$this->lightBlock = 255;
	}
	public static function onRandomTick(Level $level, $x, $y, $z){
		if($y < 127){
			$above = $level->level->getBlockID($x, $y + 1, $z);
			if(StaticBlock::$lightBlock[$above] > 2){
				$level->fastSetBlockUpdate($x, $y, $z, DIRT, 0, true);
				return;
			}
			for($i = 0; $i < 4; ++$i){
				$tx = $x + mt_rand(-1, 1);
				$ty = $y + mt_rand(-3, 1);
				$tz = $z + mt_rand(-1, 1);
				if($ty > 0 && $ty < 127 && $level->level->getBlockID($tx, $ty, $tz) === DIRT){
					$tabove = $level->level->getBlockID($tx, $ty + 1, $tz);
					if(StaticBlock::$lightBlock[$tabove] <= 2){
						$level->fastSetBlockUpdate($tx, $ty, $tz, MYCELIUM, 0, true);
					}
				}
			}
		}
	}
	public function getDrops(Item $item, Player $player){
		return [[DIRT, 0, 1]];
	}
}

class HugeBrownMushroomBlock extends SolidBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(BROWN_MUSHROOM_BLOCK, $meta, "Brown Mushroom Block");
		$this->hardness = 1;
		$this->breakTime = 0.2;
		$this->material = Material::$wood;
		$this->lightBlock = 255;
	}
	public function getDrops(Item $item, Player $player){
		$cnt = mt_rand(0, 2);
		return $cnt > 0 ? [[BROWN_MUSHROOM, 0, $cnt]] : [];
	}
}

class HugeRedMushroomBlock extends SolidBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(RED_MUSHROOM_BLOCK, $meta, "Red Mushroom Block");
		$this->hardness = 1;
		$this->breakTime = 0.2;
		$this->material = Material::$wood;
		$this->lightBlock = 255;
	}
	public function getDrops(Item $item, Player $player){
		$cnt = mt_rand(0, 2);
		return $cnt > 0 ? [[RED_MUSHROOM, 0, $cnt]] : [];
	}
}

class VineBlock extends FlowableBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(VINE, $meta, "Vines");
		$this->isReplaceable = true;
		$this->hardness = 1;
		$this->breakTime = 0.2;
		$this->material = Material::$replaceable_plant;
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if($target->isTransparent === false || $target->getID() === LEAVES){
			$faces = [2 => 4, 3 => 1, 4 => 2, 5 => 8];
			if(isset($faces[$face])){
				$this->meta = $faces[$face];
				$this->level->setBlock($block, $this, true, false, true);
				return true;
			}
		}
		return false;
	}
	public static function onRandomTick(Level $level, $x, $y, $z){
		if($y > 1 && mt_rand(0, 3) === 0 && $level->level->getBlockID($x, $y - 1, $z) === AIR){
			$meta = $level->level->getBlockDamage($x, $y, $z);
			$level->fastSetBlockUpdate($x, $y - 1, $z, VINE, $meta, true);
		}
	}
	public static function canStayAt(Level $level, $x, $y, $z, $meta){
		$above = $level->level->getBlockID($x, $y + 1, $z);
		if($above === VINE) return true;
		$canAttach = function($bid){
			return $bid !== AIR && (!StaticBlock::getIsTransparent($bid) || $bid === LEAVES);
		};
		if(($meta & 1) === 1 && $canAttach($level->level->getBlockID($x, $y, $z - 1))) return true;
		if(($meta & 2) === 2 && $canAttach($level->level->getBlockID($x + 1, $y, $z))) return true;
		if(($meta & 4) === 4 && $canAttach($level->level->getBlockID($x, $y, $z + 1))) return true;
		if(($meta & 8) === 8 && $canAttach($level->level->getBlockID($x - 1, $y, $z))) return true;
		return false;
	}

	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		[$id, $meta] = $level->level->getBlock($x, $y, $z);
		if($id !== VINE) return;
		if(!self::canStayAt($level, $x, $y, $z, $meta)){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
		}
	}

	public static function onUpdate(Level $level, $x, $y, $z, $type){
		if($type === BLOCK_UPDATE_NORMAL){
			[$id, $meta] = $level->level->getBlock($x, $y, $z);
			if($id === VINE && !self::canStayAt($level, $x, $y, $z, $meta)){
				$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
				return BLOCK_UPDATE_NORMAL;
			}
		}
		return false;
	}

	public function getDrops(Item $item, Player $player){
		if($item->isShears()){
			return [[VINE, 0, 1]];
		}
		return [];
	}
}

class WaterLilyBlock extends FlowableBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(WATER_LILY, $meta, "Lily Pad");
		$this->isSolid = true;
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->material = Material::$plant;
	}
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		return [new AxisAlignedBB($x + 0.0625, $y, $z + 0.0625, $x + 0.9375, $y + 0.015625, $z + 0.9375)];
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$down = $this->getSide(0)->getID();
		if($down === WATER || $down === STILL_WATER){
			$this->level->setBlock($block, $this, true, false, true);
			return true;
		}
		return false;
	}
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		$down = $level->level->getBlockID($x, $y - 1, $z);
		if($down !== WATER && $down !== STILL_WATER){
			$level->fastSetBlockUpdate($x, $y, $z, AIR, 0, true);
			ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem(WATER_LILY, 0, 1));
		}
	}
	public function getDrops(Item $item, Player $player){
		return [[WATER_LILY, 0, 1]];
	}
}

class SeagrassBlock extends FlowableBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(SEAGRASS, $meta, "Seagrass");
		$this->isReplaceable = true;
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->material = Material::$replaceable_plant;
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$down = $this->getSide(0);
		if($down->isTransparent === false){
			$this->level->setBlock($block, $this, true, false, true);
			return true;
		}
		return false;
	}
	public static function canSurviveAt(Level $level, $x, $y, $z){
		if($y <= 0 || $y >= 128) return false;
		$meta = $level->level->getBlockDamage($x, $y, $z);
		$below = $level->level->getBlockID($x, $y - 1, $z);
		if($meta === 2){
			return $below === SEAGRASS && $level->level->getBlockDamage($x, $y - 1, $z) === 1;
		}
		if($meta === 1 && ($level->level->getBlockID($x, $y + 1, $z) !== SEAGRASS || $level->level->getBlockDamage($x, $y + 1, $z) !== 2)){
			return false;
		}
		if($below === AIR || $below === SEAGRASS) return false;
		return $below === DIRT || $below === GRASS || $below === SAND || $below === GRAVEL || $below === CLAY_BLOCK || $below === STONE || StaticBlock::getIsSolid($below);
	}
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		if(!self::canSurviveAt($level, $x, $y, $z)){
			$level->fastSetBlockUpdate($x, $y, $z, STILL_WATER, 0, true);
		}
	}
	public function onBreak(Item $item, Player $player){
		$meta = $this->getMetadata();
		$this->level->setBlock($this, BlockAPI::get(STILL_WATER, 0), true, false, true);
		if($meta === 1 && $this->y < 127 && $this->level->level->getBlockID($this->x, $this->y + 1, $this->z) === SEAGRASS){
			$this->level->setBlock(new Position($this->x, $this->y + 1, $this->z, $this->level), BlockAPI::get(STILL_WATER, 0), true, false, true);
		}elseif($meta === 2 && $this->y > 0 && $this->level->level->getBlockID($this->x, $this->y - 1, $this->z) === SEAGRASS){
			$this->level->setBlock(new Position($this->x, $this->y - 1, $this->z, $this->level), BlockAPI::get(STILL_WATER, 0), true, false, true);
		}
		return true;
	}
	public function getDrops(Item $item, Player $player){
		if($item->isShears()){
			return [[SEAGRASS, 0, 1]];
		}
		return [];
	}
}

class SweetBerryBushBlock extends FlowableBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(SWEET_BERRY_BUSH, $meta, "Sweet Berry Bush");
		$this->isActivable = true;
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->material = Material::$plant;
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$down = $this->getSide(0)->getID();
		if($down === GRASS || $down === DIRT || $down === FARMLAND || $down === MYCELIUM){
			$this->meta = 0;
			$this->level->setBlock($block, $this, true, false, true);
			return true;
		}
		return false;
	}
	public function onActivate(Item $item, Player $player){
		if($item->getID() === DYE && $item->getMetadata() === 15 && $this->meta < 3){
			$this->meta = min(3, $this->meta + 1);
			$this->level->fastSetBlockUpdate($this->x, $this->y, $this->z, SWEET_BERRY_BUSH, $this->meta, true);
			if(($player->gamemode & 0x01) === 0){
				$player->removeItem(DYE, 15, 1, false);
			}
			return true;
		}
		if($this->meta >= 2){
			$count = $this->meta === 3 ? mt_rand(2, 3) : mt_rand(1, 2);
			ServerAPI::request()->api->entity->drop(new Position($this->x + 0.5, $this->y + 0.5, $this->z + 0.5, $this->level), BlockAPI::getItem(SWEET_BERRIES, 0, $count));
			$this->meta = 1;
			$this->level->fastSetBlockUpdate($this->x, $this->y, $this->z, SWEET_BERRY_BUSH, 1, true);
			return true;
		}
		return false;
	}
	public static function onRandomTick(Level $level, $x, $y, $z){
		$meta = $level->level->getBlockDamage($x, $y, $z);
		if($meta < 3 && mt_rand(0, 4) === 0){
			$level->fastSetBlockUpdate($x, $y, $z, SWEET_BERRY_BUSH, $meta + 1, true);
		}
	}
	public static function onEntityCollidedWithBlock(Level $level, $x, $y, $z, Entity $entity){
		if($entity->class === ENTITY_MOB && $entity->type === MOB_FOX){
			return;
		}
		if($entity instanceof Living){
			$entity->speedX *= 0.8;
			$entity->speedZ *= 0.8;
			$meta = $level->level->getBlockDamage($x, $y, $z);
			if($meta > 0 && (abs($entity->speedX) > 0.05 || abs($entity->speedZ) > 0.05)){
				$entity->harm(1, "sweet_berry_bush");
			}
		}
	}
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		$down = $level->level->getBlockID($x, $y - 1, $z);
		if($down !== GRASS && $down !== DIRT && $down !== FARMLAND && $down !== MYCELIUM){
			$meta = $level->level->getBlockDamage($x, $y, $z);
			$level->fastSetBlockUpdate($x, $y, $z, AIR, 0, true);
			$cnt = $meta >= 2 ? mt_rand(1, 3) : 1;
			ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem(SWEET_BERRIES, 0, $cnt));
		}
	}
	public function getDrops(Item $item, Player $player){
		$cnt = $this->meta >= 3 ? mt_rand(2, 3) : ($this->meta === 2 ? mt_rand(1, 2) : 1);
		return [[SWEET_BERRIES, 0, $cnt]];
	}
}

class DoublePlantBlock extends FlowableBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(DOUBLE_PLANT, $meta, "Double Plant");
		$this->isReplaceable = (($meta & 0x07) === 2 || ($meta & 0x07) === 3);
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->material = Material::$replaceable_plant;
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$down = $this->getSide(0)->getID();
		$up = $this->getSide(1);
		if(($down === GRASS || $down === DIRT || $down === FARMLAND) && $up->isReplaceable){
			$type = $this->meta & 0x07;
			$this->level->fastSetBlockUpdate($block->x, $block->y, $block->z, DOUBLE_PLANT, $type, true);
			$this->level->fastSetBlockUpdate($up->x, $up->y, $up->z, DOUBLE_PLANT, $type | 0x08, true);
			return true;
		}
		return false;
	}
	public function onBreak(Item $item, Player $player){
		if(($this->meta & 0x08) !== 0){
			$down = $this->getSide(0);
			if($down->getID() === DOUBLE_PLANT){
				$this->level->fastSetBlockUpdate($down->x, $down->y, $down->z, AIR, 0, true);
			}
		}else{
			$up = $this->getSide(1);
			if($up->getID() === DOUBLE_PLANT){
				$this->level->fastSetBlockUpdate($up->x, $up->y, $up->z, AIR, 0, true);
			}
		}
		$this->level->fastSetBlockUpdate($this->x, $this->y, $this->z, AIR, 0, true);
		return true;
	}
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		$meta = $level->level->getBlockDamage($x, $y, $z);
		$type = $meta & 0x07;
		if(($meta & 0x08) !== 0){
			if($level->level->getBlockID($x, $y - 1, $z) !== DOUBLE_PLANT){
				$level->fastSetBlockUpdate($x, $y, $z, AIR, 0, true);
				if($type !== 2 && $type !== 3){
					ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem(DOUBLE_PLANT, $type, 1));
				}else{
					if(mt_rand(0, 7) === 0){
						ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem(WHEAT_SEEDS, 0, 1));
					}
				}
			}
		}else{
			$down = $level->level->getBlockID($x, $y - 1, $z);
			if($down !== GRASS && $down !== DIRT && $down !== FARMLAND){
				$level->fastSetBlockUpdate($x, $y, $z, AIR, 0, true);
				if($level->level->getBlockID($x, $y + 1, $z) === DOUBLE_PLANT){
					$level->fastSetBlockUpdate($x, $y + 1, $z, AIR, 0, true);
				}
				if($type !== 2 && $type !== 3){
					ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem(DOUBLE_PLANT, $type, 1));
				}else{
					if(mt_rand(0, 7) === 0){
						ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem(WHEAT_SEEDS, 0, 1));
					}
				}
			}
		}
	}
	public function getDrops(Item $item, Player $player){
		$type = $this->meta & 0x07;
		if($type === 2 || $type === 3){
			if($item->isShears()){
				return [[DOUBLE_PLANT, $type, 1]];
			}
			return mt_rand(0, 7) === 0 ? [[WHEAT_SEEDS, 0, 1]] : [];
		}
		return [[DOUBLE_PLANT, $type, 1]];
	}
}

abstract class NewFlowerBlock extends FlowableBlock{
	public function __construct($id, $meta, $name){
		parent::__construct($id, 0, $name);
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->material = Material::$plant;
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$down = $this->getSide(0)->getID();
		if($down === GRASS || $down === DIRT || $down === FARMLAND){
			$this->level->setBlock($block, $this, true, false, true);
			return true;
		}
		return false;
	}
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		$down = $level->level->getBlockID($x, $y - 1, $z);
		if($down !== GRASS && $down !== DIRT && $down !== FARMLAND){
			$id = $level->level->getBlockID($x, $y, $z);
			$level->fastSetBlockUpdate($x, $y, $z, AIR, 0, true);
			ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem($id, 0, 1));
		}
	}
	public function getDrops(Item $item, Player $player){
		return [[$this->id, 0, 1]];
	}
}

class FlowerPaeoniaBlock extends NewFlowerBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(FLOWER_PAEONIA, $meta, "Peony"); }
}
class FlowerDaisyBlock extends NewFlowerBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(FLOWER_DAISY, $meta, "Oxeye Daisy"); }
}
class FlowerHoustoniaBlock extends NewFlowerBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(FLOWER_HOUSTONIA, $meta, "Azure Bluet"); }
}
class FlowerOrchidBlock extends NewFlowerBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(FLOWER_ORCHID, $meta, "Blue Orchid"); }
}
class FlowerAlliumBlock extends NewFlowerBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(FLOWER_ALLIUM, $meta, "Allium"); }
}
class FlowerRoseBlock extends NewFlowerBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(FLOWER_ROSE, $meta, "Poppy"); }
}

class FlowerPotBlock extends TransparentBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(FLOWER_POT_BLOCK, $meta, "Flower Pot");
		$this->isActivable = true;
		$this->isFullBlock = false;
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->material = Material::$decoration;
	}
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		return [new AxisAlignedBB($x + 0.3125, $y, $z + 0.3125, $x + 0.6875, $y + 0.375, $z + 0.6875)];
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if($this->getSide(0)->isTransparent === false){
			$this->level->setBlock($block, $this, true, false, true);
			return true;
		}
		return false;
	}
	private static function getPlantFromMeta($meta){
		switch($meta & 0x0F){
			case 1: return defined("FLOWER_ROSE") ? [FLOWER_ROSE, 0] : [ROSE, 0];
			case 2: return [ROSE, 0];
			case 3: return [DANDELION, 0];
			case 4: return [SAPLING, 0];
			case 5: return [SAPLING, 1];
			case 6: return [SAPLING, 2];
			case 7: return [SAPLING, 3];
			case 8: return [RED_MUSHROOM, 0];
			case 9: return [BROWN_MUSHROOM, 0];
			case 10: return [CACTUS, 0];
			case 11: return defined("FLOWER_HOUSTONIA") ? [FLOWER_HOUSTONIA, 0] : [ROSE, 0];
			case 12: return defined("FLOWER_PAEONIA") ? [FLOWER_PAEONIA, 0] : [ROSE, 0];
			case 13: return defined("FLOWER_ALLIUM") ? [FLOWER_ALLIUM, 0] : [ROSE, 0];
			case 14: return defined("FLOWER_ORCHID") ? [FLOWER_ORCHID, 0] : [ROSE, 0];
			case 15: return defined("FLOWER_DAISY") ? [FLOWER_DAISY, 0] : [ROSE, 0];
			default: return null;
		}
	}
	public function onActivate(Item $item, Player $player){
		if(($this->meta & 0x0F) !== 0) return false;
		$iid = $item->getID();
		$iaux = $item->getMetadata();
		$plantData = 0;
		if(defined("FLOWER_ROSE") && $iid === FLOWER_ROSE) $plantData = 1;
		elseif($iid === ROSE) $plantData = 2;
		elseif($iid === DANDELION) $plantData = 3;
		elseif($iid === SAPLING) $plantData = 4 + ($iaux & 0x03);
		elseif($iid === RED_MUSHROOM) $plantData = 8;
		elseif($iid === BROWN_MUSHROOM) $plantData = 9;
		elseif($iid === CACTUS) $plantData = 10;
		elseif(defined("FLOWER_HOUSTONIA") && $iid === FLOWER_HOUSTONIA) $plantData = 11;
		elseif(defined("FLOWER_PAEONIA") && $iid === FLOWER_PAEONIA) $plantData = 12;
		elseif(defined("FLOWER_ALLIUM") && $iid === FLOWER_ALLIUM) $plantData = 13;
		elseif(defined("FLOWER_ORCHID") && $iid === FLOWER_ORCHID) $plantData = 14;
		elseif(defined("FLOWER_DAISY") && $iid === FLOWER_DAISY) $plantData = 15;
		if($plantData > 0){
			$this->meta = $plantData;
			$this->level->fastSetBlockUpdate($this->x, $this->y, $this->z, FLOWER_POT_BLOCK, $this->meta, true);
			if(($player->gamemode & 0x01) === 0){
				$player->consumeSingleItem();
			}
			return true;
		}
		return false;
	}
	public function getDrops(Item $item, Player $player){
		$drops = [[FLOWER_POT, 0, 1]];
		$plant = self::getPlantFromMeta($this->meta);
		if($plant !== null){
			$drops[] = [$plant[0], $plant[1], 1];
		}
		return $drops;
	}
}

class GlowstoneOreBlock extends SolidBlock implements LightingBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(GLOWSTONE_ORE, $meta, "Glowstone Ore");
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$stone;
		$this->lightBlock = 255;
		$this->lightEmission = 12;
	}
	public function getMaxLightValue(){
		return 12;
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 1){
			return [[GLOWSTONE_DUST, 0, mt_rand(2, 4)]];
		}
		return [];
	}
}

class NetherQuartzOreBlock extends SolidBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(NETHER_QUARTZ_ORE, $meta, "Nether Quartz Ore");
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$stone;
		$this->lightBlock = 255;
	}
	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 1){
			return [[QUARTZ, 0, 1]];
		}
		return [];
	}
}

abstract class MobHeadBlock extends TransparentBlock{
	public function __construct($id, $meta = 0, $name = "Mob Head"){
		parent::__construct($id, $meta, $name);
		$this->isFullBlock = false;
		$this->hardness = 5;
		$this->breakTime = 1;
		$this->material = Material::$decoration;
	}
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		return [new AxisAlignedBB($x + 0.25, $y, $z + 0.25, $x + 0.75, $y + 0.5, $z + 0.75)];
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if($face === 0) return false;
		$this->meta = $face === 1 ? (int)(($player->entity->yaw * 16.0 / 360.0) + 0.5) & 0x0F : ($face & 0x07);
		$this->level->setBlock($block, $this, true, false, true);
		return true;
	}
	public function getDrops(Item $item, Player $player){
		return [[$this->id, 0, 1]];
	}
	public function onBreak(Item $item, Player $player){
		$this->level->setBlock($this, new AirBlock(), true, true, true);
		return true;
	}
}

class HeadSteveBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_STEVE, $meta, "Steve Head"); }
}
class HeadCreeperBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_CREEPER, $meta, "Creeper Head"); }
}
class HeadZombieBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_ZOMBIE, $meta, "Zombie Head"); }
}
class HeadSkeletonBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_SKELETON, $meta, "Skeleton Skull"); }
}
class HeadSpiderBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_SPIDER, $meta, "Spider Head"); }
}
class HeadPigzombieBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_PIGZOMBIE, $meta, "Zombie Pigman Head"); }
}
class HeadSlimeBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_SLIME, $meta, "Slime Head"); }
}
class HeadCowBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_COW, $meta, "Cow Head"); }
}
class HeadPigBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_PIG, $meta, "Pig Head"); }
}
class HeadSheepBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_SHEEP, $meta, "Sheep Head"); }
}
class HeadChickenBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_CHICKEN, $meta, "Chicken Head"); }
}
class HeadVillagerBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_VILLAGER, $meta, "Villager Head"); }
}
class HeadOcelotBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_OCELOT, $meta, "Ocelot Head"); }
}
class HeadPolarbearBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_POLARBEAR, $meta, "Polar Bear Head"); }
}
class HeadTurtleBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_TURTLE, $meta, "Turtle Head"); }
}
class HeadGiantBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_GIANT, $meta, "Giant Head"); }
}
class HeadWolfBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_WOLF, $meta, "Wolf Head"); }
}
class HeadFoxBlock extends MobHeadBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(HEAD_FOX, $meta, "Fox Head"); }
}