<?php

class Boat extends Vehicle{
	const TYPE = OBJECT_BOAT;
	public $boatType = 0;
	public $damageTime = 0;
	public $damageDir = 1;
	public $damageTaken = 0.0;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		parent::__construct($level, $eid, $class, $type, $data);
		$this->boatType = (int)($this->data["BoatType"] ?? 0) & 0x03;
		$this->canBeAttacked = true;
		$this->setHealth(4, "generic", allowHarm: false);
		$this->setSize(1.375, 0.5625);
		$this->yOffset = $this->height / 2;
		$this->stepHeight = 0.25;
		$this->setName("Boat");
	}

	public function isPickable(){
		return !$this->dead;
	}

	public function getRideHeight(){
		return 0.1;
	}

	public function canRide($e){
		return $this->rider == 0;
	}

	public function getMetadata(){
		$d = parent::getMetadata();
		$d[17] = ["type" => 2, "value" => (int)$this->damageTime];
		$d[18] = ["type" => 2, "value" => (int)$this->damageDir];
		$d[19] = ["type" => 3, "value" => (float)$this->damageTaken];
		$d[20] = ["type" => 2, "value" => (int)$this->boatType];
		return $d;
	}

	public function update($now){
		if($this->closed === true) return false;
		$this->updateLast();
		if($this->damageTime > 0){
			--$this->damageTime;
		}
		if($this->damageTaken > 0){
			$this->damageTaken = max(0.0, $this->damageTaken - 1.0);
		}

		$bx = (int)floor($this->x);
		$by = (int)floor($this->y);
		$bz = (int)floor($this->z);
		$inWaterBlock = $this->level->level->getBlockID($bx, $by, $bz);
		$aboveBlock = $this->level->level->getBlockID($bx, $by + 1, $bz);
		$inWater = ($inWaterBlock === WATER || $inWaterBlock === STILL_WATER);

		if($inWater){
			if($aboveBlock === WATER || $aboveBlock === STILL_WATER){
				$this->speedY = min(0.18, $this->speedY + 0.05);
			}else{
				$targetY = $by + 0.72;
				$this->speedY = ($targetY - $this->y) * 0.25;
			}
		}else{
			$this->speedY -= 0.04;
		}

		if($this->rider != 0){
			$rider = $this->level->entityList[$this->rider] ?? false;
			if($rider instanceof Entity && $rider->isPlayer()){
				$forward = (float)$rider->moveForward;
				if($forward > 0.05){
					$this->yaw = $rider->yaw;
					$rad = deg2rad($this->yaw);
					$accel = $inWater ? 0.065 : 0.025;
					$this->speedX += -sin($rad) * $accel;
					$this->speedZ += cos($rad) * $accel;
				}elseif($forward < -0.05){
					$this->yaw = $rider->yaw;
					$rad = deg2rad($this->yaw);
					$accel = $inWater ? 0.03 : 0.015;
					$this->speedX += sin($rad) * $accel;
					$this->speedZ += -cos($rad) * $accel;
				}
			}
		}

		$maxSpd = $inWater ? 0.35 : 0.14;
		$spd = sqrt($this->speedX * $this->speedX + $this->speedZ * $this->speedZ);
		if($spd > $maxSpd){
			$scale = $maxSpd / $spd;
			$this->speedX *= $scale;
			$this->speedZ *= $scale;
		}

		$this->move($this->speedX, $this->speedY, $this->speedZ);

		$drag = $inWater ? 0.92 : ($this->onGround ? 0.5 : 0.95);
		$this->speedX *= $drag;
		$this->speedZ *= $drag;
		if($inWater) $this->speedY *= 0.8;
		$this->fallDistance = 0;
	}

	public function interactWith(Entity $e, $action){
		if($action === InteractPacket::ACTION_HOLD && $e->isPlayer() && $this->canRide($e)){
			$e->setRiding($this);
			return true;
		}
		if($action === InteractPacket::ACTION_ATTACK && $e->eid == $this->rider){
			return false;
		}
		if($action === InteractPacket::ACTION_ATTACK && $e->isPlayer()){
			$this->damageTime = 10;
			$this->damageDir = -$this->damageDir;
			$this->damageTaken += 15.0;
			$this->updateMetadata();
			if(($e->player->gamemode & 1) === 1 || $this->damageTaken >= 40.0){
				$this->harm(100, $e->eid, true);
			}
			return true;
		}
		return parent::interactWith($e, $action);
	}

	public function spawn(Player $player){
		if(!$player->hasEntity($this)){
			$player->addEntity($this);
			$pk = new AddEntityPacket;
			$pk->eid = $this->eid;
			$pk->type = $this->type;
			$pk->x = $this->x;
			$pk->y = $this->y;
			$pk->z = $this->z;
			$pk->yaw = $this->yaw;
			$pk->pitch = $this->pitch;
			$player->entityQueueDataPacket($pk);
			$this->sendLinkPackets($player);
			return true;
		}
		return false;
	}

	public function createSaveData(){
		$data = parent::createSaveData();
		$data["BoatType"] = $this->boatType;
		return $data;
	}

	public function getDrops(){
		return [[BOAT, $this->boatType, 1]];
	}
}

class ItemFrame extends Entity{
	const CLASS_TYPE = ENTITY_OBJECT;
	const TYPE = OBJECT_ITEM_FRAME;
	public $tileX = 0;
	public $tileY = 0;
	public $tileZ = 0;
	public $direction = 0;
	public $itemId = 0;
	public $itemAux = 0;
	public $itemRotation = 0;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		parent::__construct($level, $eid, $class, $type, $data);
		$this->tileX = (int)($this->data["TileX"] ?? floor($this->x));
		$this->tileY = (int)($this->data["TileY"] ?? floor($this->y));
		$this->tileZ = (int)($this->data["TileZ"] ?? floor($this->z));
		$this->direction = (int)($this->data["Direction"] ?? 0) & 0x03;
		$this->itemId = (int)($this->data["ItemId"] ?? 0);
		$this->itemAux = (int)($this->data["ItemAux"] ?? 0);
		$this->itemRotation = (int)($this->data["ItemRotation"] ?? 0) & 0x07;
		$this->x = $this->tileX + 0.5;
		$this->y = $this->tileY + 0.5;
		$this->z = $this->tileZ + 0.5;
		$this->yaw = $this->direction * 90.0;
		$this->setSize(0.75, 0.75);
		$this->hasGravity = false;
		$this->canBeAttacked = true;
		$this->setHealth(1, "generic", allowHarm: false);
		$this->setName("Item Frame");
	}

	public function update($now){
		if($this->closed) return false;
		$this->updateLast();
	}

	public function getMetadata(){
		$d = parent::getMetadata();
		$d[8] = ["type" => 2, "value" => (int)$this->itemId];
		$d[9] = ["type" => 2, "value" => (int)$this->itemAux];
		$d[10] = ["type" => 0, "value" => (int)$this->itemRotation];
		return $d;
	}

	public function interactWith(Entity $e, $action){
		if($e->isPlayer()){
			if($action === InteractPacket::ACTION_HOLD){
				if($this->itemId === 0){
					$slot = $e->player->getHeldItem();
					if($slot->getID() !== AIR){
						$this->itemId = $slot->getID();
						$this->itemAux = $slot->getMetadata();
						$this->itemRotation = 0;
						$e->player->consumeSingleItem();
						$this->updateMetadata();
					}
				}else{
					$this->itemRotation = ($this->itemRotation + 1) & 0x07;
					$this->updateMetadata();
				}
				return true;
			}elseif($action === InteractPacket::ACTION_ATTACK){
				if($this->itemId !== 0){
					$this->server->api->entity->drop(new Position($this->x, $this->y, $this->z, $this->level), BlockAPI::getItem($this->itemId, $this->itemAux, 1));
					$this->itemId = 0;
					$this->itemAux = 0;
					$this->itemRotation = 0;
					$this->updateMetadata();
				}else{
					$this->harm(10, $e->eid, true);
				}
				return true;
			}
		}
		return false;
	}

	public function spawn(Player $player){
		if(!$player->hasEntity($this)){
			$player->addEntity($this);
			$pk = new AddEntityPacket;
			$pk->eid = $this->eid;
			$pk->type = $this->type;
			$pk->x = $this->x;
			$pk->y = $this->y;
			$pk->z = $this->z;
			$pk->did = $this->direction;
			$pk->yaw = $this->yaw;
			$pk->pitch = 0;
			$player->entityQueueDataPacket($pk);
			$md = new SetEntityDataPacket;
			$md->eid = $this->eid;
			$md->metadata = $this->getMetadata();
			$player->entityQueueDataPacket($md);
			return true;
		}
		return false;
	}

	public function createSaveData(){
		$data = parent::createSaveData();
		$data["TileX"] = $this->tileX;
		$data["TileY"] = $this->tileY;
		$data["TileZ"] = $this->tileZ;
		$data["Direction"] = $this->direction;
		$data["ItemId"] = $this->itemId;
		$data["ItemAux"] = $this->itemAux;
		$data["ItemRotation"] = $this->itemRotation;
		return $data;
	}

	public function getDrops(){
		$drops = [[ITEM_FRAME, 0, 1]];
		if($this->itemId !== 0){
			$drops[] = [$this->itemId, $this->itemAux, 1];
		}
		return $drops;
	}
}

class ArmorStand extends Entity{
	const CLASS_TYPE = ENTITY_OBJECT;
	const TYPE = OBJECT_ARMOR_STAND;
	public $armorSlots = [0 => [0, 0], 1 => [0, 0], 2 => [0, 0], 3 => [0, 0]];
	public $heldItem = [0, 0];

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		parent::__construct($level, $eid, $class, $type, $data);
		$armorData = $this->data["Armor"] ?? $this->data["armor"] ?? null;
		if(is_array($armorData)){
			foreach([0,1,2,3] as $i){
				$v = $armorData[$i] ?? $armorData[(string)$i] ?? [0,0];
				if(is_array($v) && count($v) >= 2){
					$this->armorSlots[$i] = [(int)$v[0], (int)$v[1]];
				}
			}
		}
		$held = $this->data["HeldItem"] ?? $this->data["heldItem"] ?? null;
		if(is_array($held) && count($held) >= 2){
			$this->heldItem = [(int)$held[0], (int)$held[1]];
		}
		$this->setSize(0.5, 1.975);
		$this->hasGravity = true;
		$this->canBeAttacked = true;
		$this->setHealth($this->data["Health"] ?? 6, "generic", allowHarm: false);
		$this->setName("Armor Stand");
	}

	public function update($now){
		if($this->closed) return false;
		$this->updateLast();
		$this->speedY -= 0.08;
		$this->move(0, $this->speedY, 0);
		if($this->onGround) $this->speedY = 0;
	}

	private function getArmorSlotForItem($id){
		if(in_array($id, [LEATHER_CAP, CHAIN_HELMET, IRON_HELMET, DIAMOND_HELMET, GOLD_HELMET, PUMPKIN], true) || ($id >= HEAD_STEVE && $id <= HEAD_GIANT) || $id === HEAD_WOLF || $id === HEAD_FOX) return 0;
		if(in_array($id, [LEATHER_TUNIC, CHAIN_CHESTPLATE, IRON_CHESTPLATE, DIAMOND_CHESTPLATE, GOLD_CHESTPLATE], true)) return 1;
		if(in_array($id, [LEATHER_PANTS, CHAIN_LEGGINGS, IRON_LEGGINGS, DIAMOND_LEGGINGS, GOLD_LEGGINGS], true)) return 2;
		if(in_array($id, [LEATHER_BOOTS, CHAIN_BOOTS, IRON_BOOTS, DIAMOND_BOOTS, GOLD_BOOTS], true)) return 3;
		return -1;
	}

	public function sendEquipmentTo(Player $player){
		if(!($player instanceof Player) || !$player->hasEntity($this)) return;
		$pkArmor = new PlayerArmorEquipmentPacket;
		$pkArmor->eid = $this->eid;
		$slots = [];
		for($i = 0; $i < 4; ++$i){
			$aid = $this->armorSlots[$i][0] ?? 0;
			if($aid <= 0){
				$slots[$i] = 255;
			}elseif($aid >= 256){
				$slots[$i] = $aid - 256;
			}else{
				$slots[$i] = $aid & 0xFF;
			}
		}
		$pkArmor->slots = $slots;

		$pkEq = new PlayerEquipmentPacket;
		$pkEq->eid = $this->eid;
		$pkEq->item = $this->heldItem[0] ?? 0;
		$pkEq->meta = $this->heldItem[1] ?? 0;
		$pkEq->slot = 0;

		$player->entityQueueDataPacket($pkArmor);
		$player->entityQueueDataPacket($pkEq);
	}

	public function sendEquipmentToAll(){
		foreach($this->level->players as $pl){
			$this->sendEquipmentTo($pl);
		}
	}

	public function interactWith(Entity $e, $action){
		if($e->isPlayer() && $action === InteractPacket::ACTION_HOLD){
			$item = $e->player->getHeldItem();
			if($item->getID() !== AIR){
				$aslot = $this->getArmorSlotForItem($item->getID());
				if($aslot >= 0){
					$old = $this->armorSlots[$aslot] ?? [0, 0];
					$this->armorSlots[$aslot] = [$item->getID(), $item->getMetadata()];
					$e->player->consumeSingleItem();
					if($old[0] > 0){
						$e->player->addItem($old[0], $old[1], 1);
					}
					$this->sendEquipmentToAll();
					return true;
				}
				$old = $this->heldItem;
				$this->heldItem = [$item->getID(), $item->getMetadata()];
				$e->player->consumeSingleItem();
				if($old[0] > 0){
					$e->player->addItem($old[0], $old[1], 1);
				}
				$this->sendEquipmentToAll();
				return true;
			}else{
				for($i = 0; $i < 4; ++$i){
					if(($this->armorSlots[$i][0] ?? 0) > 0){
						$e->player->addItem($this->armorSlots[$i][0], $this->armorSlots[$i][1], 1);
						$this->armorSlots[$i] = [0, 0];
						$this->sendEquipmentToAll();
						return true;
					}
				}
				if(($this->heldItem[0] ?? 0) > 0){
					$e->player->addItem($this->heldItem[0], $this->heldItem[1], 1);
					$this->heldItem = [0, 0];
					$this->sendEquipmentToAll();
					return true;
				}
			}
		}
		return parent::interactWith($e, $action);
	}

	public function spawn(Player $player){
		if(!$player->hasEntity($this)){
			$player->addEntity($this);
			$pk = new AddEntityPacket;
			$pk->eid = $this->eid;
			$pk->type = $this->type;
			$pk->x = $this->x;
			$pk->y = $this->y;
			$pk->z = $this->z;
			$pk->did = ((int)$this->yaw) & 0x7FFFFFFF;
			$pk->yaw = $this->yaw;
			$pk->pitch = 0;
			$player->entityQueueDataPacket($pk);
			$this->sendEquipmentToAll();
			return true;
		}
		return false;
	}

	public function createSaveData(){
		$data = parent::createSaveData();
		$data["Armor"] = $this->armorSlots;
		$data["HeldItem"] = $this->heldItem;
		return $data;
	}

	public function getDrops(){
		$drops = [[ARMOR_STAND, 0, 1]];
		foreach($this->armorSlots as $a){
			if(($a[0] ?? 0) > 0) $drops[] = [$a[0], $a[1] ?? 0, 1];
		}
		if(($this->heldItem[0] ?? 0) > 0){
			$drops[] = [$this->heldItem[0], $this->heldItem[1] ?? 0, 1];
		}
		return $drops;
	}
}

class FishingHook extends Entity{
	const CLASS_TYPE = ENTITY_OBJECT;
	const TYPE = OBJECT_FISHING_HOOK;
	public $ownerEID = 0;
	public $inWaterTicks = 0;
	public $biteTicks = 0;
	public $waitTicks = 0;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		parent::__construct($level, $eid, $class, $type, $data);
		$this->ownerEID = (int)($this->data["shooter"] ?? 0);
		$this->setSize(0.25, 0.25);
		$this->waitTicks = mt_rand(80, 260);
		$this->setName("Fishing Hook");
	}

	public function update($now){
		if($this->closed) return false;
		$this->updateLast();
		$owner = $this->level->entityList[$this->ownerEID] ?? false;
		if(!($owner instanceof Entity) || !$owner->isPlayer() || $owner->dead || $this->distance($owner) > 32){
			$this->close();
			return false;
		}
		if($owner->player->getHeldItem()->getID() !== FISHING_ROD){
			$owner->player->fishingHook = null;
			$this->close();
			return false;
		}

		$bx = (int)floor($this->x);
		$by = (int)floor($this->y);
		$bz = (int)floor($this->z);
		$bid = $this->level->level->getBlockID($bx, $by, $bz);
		if($bid === WATER || $bid === STILL_WATER){
			++$this->inWaterTicks;
			$this->speedX *= 0.85;
			$this->speedZ *= 0.85;
			$this->speedY = ($by + 0.85 - $this->y) * 0.2;
			if($this->biteTicks > 0){
				--$this->biteTicks;
				$this->speedY = -0.18;
			}elseif($this->inWaterTicks >= $this->waitTicks){
				$this->biteTicks = 40;
				$this->inWaterTicks = 0;
				$this->waitTicks = mt_rand(80, 260);
				$this->speedY = -0.25;
			}
		}else{
			$this->speedY -= 0.04;
			$this->speedX *= 0.96;
			$this->speedZ *= 0.96;
		}
		$this->move($this->speedX, $this->speedY, $this->speedZ);
		if($this->onGround){
			$this->speedX *= 0.5;
			$this->speedZ *= 0.5;
		}
	}

	public function reelIn(Player $player){
		$caught = false;
		if($this->biteTicks > 0){
			$r = mt_rand(1, 100);
			if($r <= 55) $catch = BlockAPI::getItem(RAW_FISH, 0, 1);
			elseif($r <= 80) $catch = BlockAPI::getItem(RAW_SALMON, 0, 1);
			elseif($r <= 85) $catch = BlockAPI::getItem(CLOWNFISH, 0, 1);
			elseif($r <= 95) $catch = BlockAPI::getItem(PUFFERFISH, 0, 1);
			else $catch = BlockAPI::getItem(SADDLE, 0, 1);

			$dx = ($player->entity->x - $this->x) * 0.1;
			$dy = ($player->entity->y - $this->y) * 0.1 + 0.35;
			$dz = ($player->entity->z - $this->z) * 0.1;
			$this->server->api->entity->dropRawPos($this->level, $this->x, $this->y + 0.2, $this->z, $catch, $dx, $dy, $dz);
			$caught = true;
		}
		$player->fishingHook = null;
		$this->close();
		return $caught;
	}

	public function spawn(Player $player){
		if(!$player->hasEntity($this)){
			$player->addEntity($this);
			$pk = new AddEntityPacket;
			$pk->eid = $this->eid;
			$pk->type = $this->type;
			$pk->x = $this->x;
			$pk->y = $this->y;
			$pk->z = $this->z;
			$pk->yaw = $this->yaw;
			$pk->pitch = $this->pitch;
			$player->entityQueueDataPacket($pk);
			return true;
		}
		return false;
	}
}
