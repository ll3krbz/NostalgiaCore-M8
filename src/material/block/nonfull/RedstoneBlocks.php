<?php

class RedstoneHelper{
	public static function isPowerSource($id, $meta){
		if($id === LEVER) return ($meta & 0x08) !== 0;
		if($id === DAYLIGHT_DETECTOR || $id === DAYLIGHT_DETECTOR_INVERTED) return $meta > 0;
		if($id === STONE_BUTTON || $id === WOOD_BUTTON || $id === SPRUCE_BUTTON || $id === BIRCH_BUTTON || $id === JUNGLE_BUTTON || $id === COBBLE_BUTTON || $id === GOLD_BUTTON || $id === IRON_BUTTON){
			return ($meta & 0x08) !== 0;
		}
		if($id === STONE_PRESSURE_PLATE || $id === WOODEN_PRESSURE_PLATE || $id === GOLD_PRESSURE_PLATE || $id === IRON_PRESSURE_PLATE || $id === COBBLE_PRESSURE_PLATE || $id === SPRUCE_PRESSURE_PLATE || $id === JUNGLE_PRESSURE_PLATE || $id === BIRCH_PRESSURE_PLATE){
			return ($meta & 0x01) !== 0;
		}
		return false;
	}

	public static function hasPowerNeighbor(Level $level, $x, $y, $z){
		$dirs = [[1,0,0],[-1,0,0],[0,1,0],[0,-1,0],[0,0,1],[0,0,-1]];
		foreach($dirs as $d){
			[$nid, $nmeta] = $level->level->getBlock($x + $d[0], $y + $d[1], $z + $d[2]);
			if(self::isPowerSource($nid, $nmeta)){
				return true;
			}
		}
		return false;
	}

	public static function propagatePower(Level $level, $x, $y, $z, $powered){
		$offsets = [
			[1,0,0],[-1,0,0],[0,1,0],[0,-1,0],[0,0,1],[0,0,-1],
			[1,-1,0],[-1,-1,0],[0,-1,1],[0,-1,-1],[0,-2,0]
		];
		foreach($offsets as $o){
			$tx = $x + $o[0];
			$ty = $y + $o[1];
			$tz = $z + $o[2];
			if($ty < 0 || $ty >= 128) continue;
			[$tid, $tmeta] = $level->level->getBlock($tx, $ty, $tz);
			$isPowered = $powered || self::hasPowerNeighbor($level, $tx, $ty, $tz);

			if($tid === REDSTONE_LAMP && $isPowered){
				$level->setBlock(new Position($tx, $ty, $tz, $level), BlockAPI::get(LIT_REDSTONE_LAMP, 0), true, false, true);
			}elseif($tid === LIT_REDSTONE_LAMP && !$isPowered){
				$level->setBlock(new Position($tx, $ty, $tz, $level), BlockAPI::get(REDSTONE_LAMP, 0), true, false, true);
			}elseif($tid === REDSTONE_LAMP_SLAB && $isPowered){
				$level->setBlock(new Position($tx, $ty, $tz, $level), BlockAPI::get(REDSTONE_LAMP_SLAB_ON, $tmeta), true, false, true);
			}elseif($tid === REDSTONE_LAMP_SLAB_ON && !$isPowered){
				$level->setBlock(new Position($tx, $ty, $tz, $level), BlockAPI::get(REDSTONE_LAMP_SLAB, $tmeta), true, false, true);
			}elseif($tid === DOUBLE_REDSTONE_LAMP_SLAB && $isPowered){
				$level->setBlock(new Position($tx, $ty, $tz, $level), BlockAPI::get(DOUBLE_REDSTONE_LAMP_SLAB_ON, $tmeta), true, false, true);
			}elseif($tid === DOUBLE_REDSTONE_LAMP_SLAB_ON && !$isPowered){
				$level->setBlock(new Position($tx, $ty, $tz, $level), BlockAPI::get(DOUBLE_REDSTONE_LAMP_SLAB, $tmeta), true, false, true);
			}elseif($tid === COPPER_BULB && $powered){
				$level->setBlock(new Position($tx, $ty, $tz, $level), BlockAPI::get(COPPER_BULB_LIT, $tmeta), true, false, true);
			}elseif($tid === COPPER_BULB_LIT && $powered){
				$level->setBlock(new Position($tx, $ty, $tz, $level), BlockAPI::get(COPPER_BULB, $tmeta), true, false, true);
			}elseif($tid === TNT && $isPowered){
				$level->fastSetBlockUpdate($tx, $ty, $tz, AIR, 0, true);
				$server = ServerAPI::request();
				$e = $server->api->entity->add($level, ENTITY_OBJECT, OBJECT_PRIMEDTNT, ["x" => $tx + 0.5, "y" => $ty + 0.5, "z" => $tz + 0.5, "power" => 4, "fuse" => 80]);
				$server->api->entity->spawnToAll($e);
			}elseif($tid === POWERED_RAIL || $tid === ACTIVATOR_RAIL){
				$newMeta = $isPowered ? ($tmeta | 0x08) : ($tmeta & 0x07);
				if($newMeta !== $tmeta){
					$level->fastSetBlockUpdate($tx, $ty, $tz, $tid, $newMeta, true);
				}
			}elseif(in_array($tid, [WOOD_DOOR_BLOCK, IRON_DOOR_BLOCK, SPRUCE_DOOR_BLOCK, BIRCH_DOOR_BLOCK, JUNGLE_DOOR_BLOCK, COPPER_DOOR_BLOCK], true)){
				$dy = ($tmeta & 0x08) ? ($ty - 1) : $ty;
				$dmeta = $level->level->getBlockDamage($tx, $dy, $tz);
				$newMeta = $isPowered ? ($dmeta | 0x04) : ($dmeta & ~0x04);
				if($newMeta !== $dmeta){
					$level->fastSetBlockUpdate($tx, $dy, $tz, $tid, $newMeta, true);
				}
			}elseif(in_array($tid, [TRAPDOOR, SPRUCE_TRAPDOOR, BIRCH_TRAPDOOR, JUNGLE_TRAPDOOR, IRON_TRAPDOOR, COPPER_TRAPDOOR], true)){
				$newMeta = $isPowered ? ($tmeta | 0x04) : ($tmeta & ~0x04);
				if($newMeta !== $tmeta){
					$level->fastSetBlockUpdate($tx, $ty, $tz, $tid, $newMeta, true);
				}
			}elseif($tid === FENCE_GATE){
				$newMeta = $isPowered ? ($tmeta | 0x04) : ($tmeta & ~0x04);
				if($newMeta !== $tmeta){
					$level->fastSetBlockUpdate($tx, $ty, $tz, $tid, $newMeta, true);
				}
			}
		}
	}
}

class LeverBlock extends FlowableBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(LEVER, $meta, "Lever");
		$this->isActivable = true;
		$this->hardness = 2.5;
		$this->breakTime = 0.5;
		$this->material = Material::$decoration;
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if($target->isTransparent === true){
			return false;
		}
		$faces = [
			0 => 0,
			1 => 5,
			2 => 4,
			3 => 3,
			4 => 2,
			5 => 1,
		];
		$this->meta = $faces[$face] ?? 5;
		$this->level->setBlock($block, $this, true, false, true);
		return true;
	}
	public function onActivate(Item $item, Player $player){
		$this->meta ^= 0x08;
		$this->level->setBlock($this, $this, true, false, true);
		RedstoneHelper::propagatePower($this->level, $this->x, $this->y, $this->z, ($this->meta & 0x08) !== 0);
		return true;
	}
	public function onBreak(Item $item, Player $player){
		$wasOn = ($this->meta & 0x08) !== 0;
		$this->level->setBlock($this, new AirBlock(), true, true, true);
		if($wasOn){
			RedstoneHelper::propagatePower($this->level, $this->x, $this->y, $this->z, false);
		}
		return true;
	}
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		$meta = $level->level->getBlockDamage($x, $y, $z);
		$side = $meta & 7;
		$attach = match($side){
			1 => $level->level->getBlockID($x - 1, $y, $z),
			2 => $level->level->getBlockID($x + 1, $y, $z),
			3 => $level->level->getBlockID($x, $y, $z - 1),
			4 => $level->level->getBlockID($x, $y, $z + 1),
			5, 6 => $level->level->getBlockID($x, $y - 1, $z),
			default => $level->level->getBlockID($x, $y + 1, $z),
		};
		if(StaticBlock::getIsTransparent($attach)){
			$wasOn = ($meta & 0x08) !== 0;
			ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y + 0.5, $z + 0.5, $level), BlockAPI::getItem(LEVER, 0, 1));
			$level->fastSetBlockUpdate($x, $y, $z, AIR, 0, true);
			if($wasOn){
				RedstoneHelper::propagatePower($level, $x, $y, $z, false);
			}
		}
	}
	public function getDrops(Item $item, Player $player){
		return [[LEVER, 0, 1]];
	}
}

abstract class BaseButtonBlock extends FlowableBlock{
	public $pressTicks = 20;
	public function __construct($id, $meta = 0, $name = "Button", $pressTicks = 20){
		parent::__construct($id, $meta, $name);
		$this->pressTicks = $pressTicks;
		$this->isActivable = true;
		$this->hardness = 2.5;
		$this->breakTime = 0.5;
		$this->material = Material::$decoration;
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if($target->isTransparent === true){
			return false;
		}
		$faces = [
			0 => 0,
			1 => 5,
			2 => 4,
			3 => 3,
			4 => 2,
			5 => 1,
		];
		$this->meta = $faces[$face] ?? 5;
		$this->level->setBlock($block, $this, true, false, true);
		return true;
	}
	public function onActivate(Item $item, Player $player){
		if(($this->meta & 0x08) === 0){
			$this->meta |= 0x08;
			$this->level->setBlock($this, $this, true, false, true);
			RedstoneHelper::propagatePower($this->level, $this->x, $this->y, $this->z, true);
			$this->level->scheduleBlockUpdate(new Position($this->x, $this->y, $this->z, $this->level), $this->pressTicks, BLOCK_UPDATE_SCHEDULED);
		}
		return true;
	}
	public static function onUpdate(Level $level, $x, $y, $z, $type){
		if($type === BLOCK_UPDATE_SCHEDULED){
			[$id, $meta] = $level->level->getBlock($x, $y, $z);
			if(($meta & 0x08) !== 0){
				$level->fastSetBlockUpdate($x, $y, $z, $id, $meta & 0x07, true);
				RedstoneHelper::propagatePower($level, $x, $y, $z, false);
			}
		}
	}
	public function getDrops(Item $item, Player $player){
		return [[$this->id, 0, 1]];
	}
}

class StoneButtonBlock extends BaseButtonBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(STONE_BUTTON, $meta, "Stone Button", 20); }
}
class WoodButtonBlock extends BaseButtonBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(WOOD_BUTTON, $meta, "Oak Button", 30); }
}
class SpruceButtonBlock extends BaseButtonBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(SPRUCE_BUTTON, $meta, "Spruce Button", 30); }
}
class BirchButtonBlock extends BaseButtonBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(BIRCH_BUTTON, $meta, "Birch Button", 30); }
}
class JungleButtonBlock extends BaseButtonBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(JUNGLE_BUTTON, $meta, "Jungle Button", 30); }
}
class CobbleButtonBlock extends BaseButtonBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(COBBLE_BUTTON, $meta, "Cobblestone Button", 20); }
}
class GoldButtonBlock extends BaseButtonBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(GOLD_BUTTON, $meta, "Gold Button", 20); }
}
class IronButtonBlock extends BaseButtonBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(IRON_BUTTON, $meta, "Iron Button", 20); }
}

abstract class BasePressurePlateBlock extends FlowableBlock{
	public function __construct($id, $meta = 0, $name = "Pressure Plate"){
		parent::__construct($id, $meta, $name);
		$this->hardness = 2.5;
		$this->breakTime = 0.5;
		$this->material = Material::$stone;
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if($this->getSide(0)->isTransparent === true){
			return false;
		}
		$this->meta = 0;
		$this->level->setBlock($block, $this, true, false, true);
		return true;
	}
	public static function onEntityCollidedWithBlock(Level $level, $x, $y, $z, Entity $entity){
		[$id, $meta] = $level->level->getBlock($x, $y, $z);
		if(($meta & 0x01) === 0){
			$level->fastSetBlockUpdate($x, $y, $z, $id, 1, true);
			RedstoneHelper::propagatePower($level, $x, $y, $z, true);
			$level->scheduleBlockUpdate(new Position($x, $y, $z, $level), 20, BLOCK_UPDATE_SCHEDULED);
		}
	}
	public static function onUpdate(Level $level, $x, $y, $z, $type){
		if($type === BLOCK_UPDATE_SCHEDULED){
			[$id, $meta] = $level->level->getBlock($x, $y, $z);
			if(($meta & 0x01) !== 0){
				$bb = new AxisAlignedBB($x + 0.125, $y, $z + 0.125, $x + 0.875, $y + 0.25, $z + 0.875);
				$entities = $level->getEntities($bb);
				if(count($entities) > 0){
					$level->scheduleBlockUpdate(new Position($x, $y, $z, $level), 20, BLOCK_UPDATE_SCHEDULED);
				}else{
					$level->fastSetBlockUpdate($x, $y, $z, $id, 0, true);
					RedstoneHelper::propagatePower($level, $x, $y, $z, false);
				}
			}
		}
	}
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		if($level->level->getBlockID($x, $y - 1, $z) === AIR){
			$id = $level->level->getBlockID($x, $y, $z);
			$level->fastSetBlockUpdate($x, $y, $z, AIR, 0, true);
			ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem($id, 0, 1));
			RedstoneHelper::propagatePower($level, $x, $y, $z, false);
		}
	}
	public function getDrops(Item $item, Player $player){
		return [[$this->id, 0, 1]];
	}
}

class StonePressurePlateBlock extends BasePressurePlateBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(STONE_PRESSURE_PLATE, $meta, "Stone Pressure Plate"); }
}
class WoodenPressurePlateBlock extends BasePressurePlateBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(WOODEN_PRESSURE_PLATE, $meta, "Oak Pressure Plate"); $this->material = Material::$wood; }
}
class GoldPressurePlateBlock extends BasePressurePlateBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(GOLD_PRESSURE_PLATE, $meta, "Gold Pressure Plate"); $this->material = Material::$metal; }
}
class IronPressurePlateBlock extends BasePressurePlateBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(IRON_PRESSURE_PLATE, $meta, "Iron Pressure Plate"); $this->material = Material::$metal; }
}
class CobblePressurePlateBlock extends BasePressurePlateBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(COBBLE_PRESSURE_PLATE, $meta, "Cobblestone Pressure Plate"); }
}
class SprucePressurePlateBlock extends BasePressurePlateBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(SPRUCE_PRESSURE_PLATE, $meta, "Spruce Pressure Plate"); $this->material = Material::$wood; }
}
class JunglePressurePlateBlock extends BasePressurePlateBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(JUNGLE_PRESSURE_PLATE, $meta, "Jungle Pressure Plate"); $this->material = Material::$wood; }
}
class BirchPressurePlateBlock extends BasePressurePlateBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct(BIRCH_PRESSURE_PLATE, $meta, "Birch Pressure Plate"); $this->material = Material::$wood; }
}

class RedstoneLampBlock extends SolidBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(REDSTONE_LAMP, $meta, "Redstone Lamp");
		$this->isActivable = true;
		$this->hardness = 1.5;
		$this->breakTime = 0.3;
		$this->material = Material::$glass;
		$this->lightBlock = 255;
	}
	public function onActivate(Item $item, Player $player){
		$this->level->setBlock($this, BlockAPI::get(LIT_REDSTONE_LAMP, 0), true, false, true);
		return true;
	}
	public function getDrops(Item $item, Player $player){
		return [[REDSTONE_LAMP, 0, 1]];
	}
}

class LitRedstoneLampBlock extends SolidBlock implements LightingBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(LIT_REDSTONE_LAMP, $meta, "Lit Redstone Lamp");
		$this->isActivable = true;
		$this->hardness = 1.5;
		$this->breakTime = 0.3;
		$this->material = Material::$glass;
		$this->lightBlock = 255;
		$this->lightEmission = 15;
	}
	public function getMaxLightValue(){
		return 15;
	}
	public function onActivate(Item $item, Player $player){
		$this->level->setBlock($this, BlockAPI::get(REDSTONE_LAMP, 0), true, false, true);
		return true;
	}
	public function getDrops(Item $item, Player $player){
		return [[REDSTONE_LAMP, 0, 1]];
	}
}

class DaylightDetectorBlock extends TransparentBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(DAYLIGHT_DETECTOR, $meta, "Daylight Detector");
		$this->isActivable = true;
		$this->isFullBlock = false;
		$this->hardness = 1;
		$this->breakTime = 0.2;
		$this->material = Material::$wood;
	}
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		return [new AxisAlignedBB($x, $y, $z, $x + 1, $y + 0.375, $z + 1)];
	}
	public function onActivate(Item $item, Player $player){
		$this->level->setBlock($this, BlockAPI::get(DAYLIGHT_DETECTOR_INVERTED, $this->meta), true, false, true);
		return true;
	}
	public function getDrops(Item $item, Player $player){
		return [[DAYLIGHT_DETECTOR, 0, 1]];
	}
}

class DaylightDetectorInvertedBlock extends TransparentBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(DAYLIGHT_DETECTOR_INVERTED, $meta, "Inverted Daylight Detector");
		$this->isActivable = true;
		$this->isFullBlock = false;
		$this->hardness = 1;
		$this->breakTime = 0.2;
		$this->material = Material::$wood;
	}
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		return [new AxisAlignedBB($x, $y, $z, $x + 1, $y + 0.375, $z + 1)];
	}
	public function onActivate(Item $item, Player $player){
		$this->level->setBlock($this, BlockAPI::get(DAYLIGHT_DETECTOR, $this->meta), true, false, true);
		return true;
	}
	public function getDrops(Item $item, Player $player){
		return [[DAYLIGHT_DETECTOR, 0, 1]];
	}
}

class ActivatorRailBlock extends RailBaseBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(ACTIVATOR_RAIL, $meta, "Activator Rail");
		$this->hardness = 3.5;
		$this->breakTime = 0.7;
		$this->material = Material::$decoration;
	}
	public function getDrops(Item $item, Player $player){
		return [[ACTIVATOR_RAIL, 0, 1]];
	}
}
