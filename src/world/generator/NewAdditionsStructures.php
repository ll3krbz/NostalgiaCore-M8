<?php

class NewAdditionsStructures{
	private static function getGroundY(PMFLevel $pmf, $wx, $wz){
		for($y = 126; $y >= 1; --$y){
			$t = $pmf->getBlockID($wx, $y, $wz);
			if($t === AIR || $t === LEAVES || $t === WOOD || $t === VINE || $t === TALL_GRASS || $t === DOUBLE_PLANT || $t === SNOW_LAYER || $t === DEAD_BUSH || $t === DANDELION || $t === ROSE || $t === FLOWER_ROSE || $t === FLOWER_PAEONIA || $t === FLOWER_DAISY || $t === FLOWER_HOUSTONIA || $t === FLOWER_ORCHID || $t === FLOWER_ALLIUM || $t === BROWN_MUSHROOM || $t === RED_MUSHROOM || $t === SWEET_BERRY_BUSH){
				continue;
			}
			return $y + 1;
		}
		return 64;
	}

	private static function isReplaceableFoundation($id){
		return $id === AIR || $id === WATER || $id === STILL_WATER || $id === TALL_GRASS || $id === DOUBLE_PLANT || $id === SNOW_LAYER || $id === LEAVES || $id === VINE || $id === DANDELION || $id === ROSE || $id === DEAD_BUSH || $id === BROWN_MUSHROOM || $id === RED_MUSHROOM || $id === SWEET_BERRY_BUSH || $id === WATER_LILY;
	}

	private static function rotateCoords($lx, $lz, $sizeX, $sizeZ, $rot, &$rx, &$rz){
		switch($rot & 3){
			case 0:
				$rx = $lx;
				$rz = $lz;
				break;
			case 1:
				$rx = ($sizeZ - 1) - $lz;
				$rz = $lx;
				break;
			case 2:
				$rx = ($sizeX - 1) - $lx;
				$rz = ($sizeZ - 1) - $lz;
				break;
			default:
				$rx = $lz;
				$rz = ($sizeX - 1) - $lx;
				break;
		}
	}

	private static function rotateStairMeta($meta, $rot){
		$dir = $meta & 3;
		$up = $meta & 4;
		static $map = [
			0 => [0, 1, 2, 3],
			1 => [2, 3, 1, 0],
			2 => [1, 0, 3, 2],
			3 => [3, 2, 0, 1],
		];
		return $up | $map[$rot & 3][$dir];
	}

	private static function rotateDoorMeta($meta, $rot){
		if(($meta & 8) !== 0){
			return $meta;
		}
		$dir = $meta & 3;
		$extra = $meta & 4;
		return $extra | (($dir + ($rot & 3)) & 3);
	}

	private static function rotateBedMeta($meta, $rot){
		$dir = $meta & 3;
		$head = $meta & 8;
		return $head | (($dir + ($rot & 3)) & 3);
	}

	private static function rotateFacingMeta($meta, $rot){
		static $cw = [2 => 5, 5 => 3, 3 => 4, 4 => 2];
		$m = $meta;
		$r = $rot & 3;
		for($i = 0; $i < $r; ++$i){
			if(isset($cw[$m])){
				$m = $cw[$m];
			}
		}
		return $m;
	}

	private static function rotateTorchMeta($meta, $rot){
		if($meta === 5 || $meta === 0){
			return $meta;
		}
		static $cw = [1 => 3, 3 => 2, 2 => 4, 4 => 1];
		$m = $meta;
		$r = $rot & 3;
		for($i = 0; $i < $r; ++$i){
			if(isset($cw[$m])){
				$m = $cw[$m];
			}
		}
		return $m;
	}

	private static function placeLootChest(Level $level, $x, $y, $z, $meta, array $items){
		if($y <= 1 || $y >= 127){
			return;
		}
		$pmf = $level->level;
		$pmf->setBlockRawFast($x, $y, $z, CHEST, $meta);
		$server = ServerAPI::request();
		if($server && isset($server->api) && isset($server->api->tile)){
			$slotItems = [];
			$usedSlots = [];
			foreach($items as $it){
				if($it[2] <= 0){
					continue;
				}
				if(count($slotItems) >= CHEST_SLOTS){
					break;
				}
				$slot = isset($it[3]) ? (int) $it[3] : count($slotItems);
				while(isset($usedSlots[$slot]) && $slot < CHEST_SLOTS){
					++$slot;
				}
				if($slot >= CHEST_SLOTS){
					$slot = 0;
					while(isset($usedSlots[$slot]) && $slot < CHEST_SLOTS){
						++$slot;
					}
					if($slot >= CHEST_SLOTS){
						break;
					}
				}
				$usedSlots[$slot] = true;
				$slotItems[] = [
					"Count" => (int) $it[2],
					"Slot" => $slot,
					"id" => (int) $it[0],
					"Damage" => (int) $it[1],
				];
			}
			$server->api->tile->add($level, TILE_CHEST, $x, $y, $z, [
				"Items" => $slotItems,
				"id" => TILE_CHEST,
				"x" => (int) $x,
				"y" => (int) $y,
				"z" => (int) $z,
			]);
		}
	}

	private static function spawnVillager(Level $level, MTRandom $rand, $x, $y, $z){
		$server = ServerAPI::request();
		if($server && isset($server->api) && isset($server->api->entity)){
			$v = $server->api->entity->add($level, ENTITY_MOB, MOB_VILLAGER, [
				"x" => $x + 0.5,
				"y" => $y + 0.2,
				"z" => $z + 0.5,
				"Profession" => $rand->nextInt(5),
			]);
			if($v instanceof Entity){
				$server->api->entity->spawnToAll($v);
			}
		}
	}

	private static function getVillageMaterials(Biome $biome){
		if($biome === Biome::$desert){
			return [
				"wall" => SANDSTONE, "wallMeta" => 0,
				"log" => SANDSTONE, "logMeta" => 2,
				"roofStair" => SANDSTONE_STAIRS,
				"roofSlab" => SLAB, "roofSlabMeta" => 1,
				"floor" => SANDSTONE, "floorMeta" => 2,
				"foundation" => SANDSTONE, "foundationMeta" => 0,
				"fence" => SANDSTONE, "fenceMeta" => 0,
				"road" => SANDSTONE, "roadMeta" => 0,
				"lampBase" => SANDSTONE, "lampBaseMeta" => 2,
				"lampPost" => SANDSTONE, "lampPostMeta" => 0,
				"door" => WOOD_DOOR_BLOCK,
			];
		}
		if($biome === Biome::$taiga || $biome === Biome::$tundra || $biome === Biome::$icePeaks || $biome === Biome::$iceDesert){
			return [
				"wall" => PLANKS, "wallMeta" => 1,
				"log" => WOOD, "logMeta" => 1,
				"roofStair" => SPRUCE_WOOD_STAIRS,
				"roofSlab" => WOODEN_SLAB, "roofSlabMeta" => 1,
				"floor" => COBBLESTONE, "floorMeta" => 0,
				"foundation" => COBBLESTONE, "foundationMeta" => 0,
				"fence" => FENCE, "fenceMeta" => 0,
				"road" => GRAVEL, "roadMeta" => 0,
				"lampBase" => WOOD, "lampBaseMeta" => 1,
				"lampPost" => FENCE, "lampPostMeta" => 0,
				"door" => WOOD_DOOR_BLOCK,
			];
		}
		return [
			"wall" => PLANKS, "wallMeta" => 0,
			"log" => WOOD, "logMeta" => 0,
			"roofStair" => OAK_WOOD_STAIRS,
			"roofSlab" => WOODEN_SLAB, "roofSlabMeta" => 0,
			"floor" => COBBLESTONE, "floorMeta" => 0,
			"foundation" => COBBLESTONE, "foundationMeta" => 0,
			"fence" => FENCE, "fenceMeta" => 0,
			"road" => GRAVEL, "roadMeta" => 0,
			"lampBase" => WOOD, "lampBaseMeta" => 0,
			"lampPost" => FENCE, "lampPostMeta" => 0,
			"door" => WOOD_DOOR_BLOCK,
		];
	}

	private static function villageClearTrees(PMFLevel $pmf, $minX, $maxX, $minZ, $maxZ, $baseY){
		$topY = min(126, $baseY + 24);
		for($x = $minX; $x <= $maxX; ++$x){
			for($z = $minZ; $z <= $maxZ; ++$z){
				for($y = $baseY; $y <= $topY; ++$y){
					$t = $pmf->getBlockID($x, $y, $z);
					if($t === WOOD || $t === LEAVES || $t === VINE || $t === SNOW_LAYER || $t === TALL_GRASS || $t === DOUBLE_PLANT || $t === DEAD_BUSH || $t === CACTUS){
						$pmf->setBlockRawFast($x, $y, $z, AIR, 0);
					}
				}
			}
		}
	}

	private static function villageFillFoundation(PMFLevel $pmf, $minX, $maxX, $minZ, $maxZ, $baseY, array $mat){
		for($x = $minX; $x <= $maxX; ++$x){
			for($z = $minZ; $z <= $maxZ; ++$z){
				for($d = 1; $d <= 14; ++$d){
					$yy = $baseY - $d;
					if($yy <= 1){
						break;
					}
					$cur = $pmf->getBlockID($x, $yy, $z);
					if(self::isReplaceableFoundation($cur)){
						$pmf->setBlockRawFast($x, $yy, $z, $mat["foundation"], $mat["foundationMeta"]);
					}else{
						break;
					}
				}
			}
		}
	}

	private static function villagePlaceRotated(PMFLevel $pmf, $ox, $oy, $oz, $lx, $ly, $lz, $sx, $sz, $id, $meta, $rot){
		self::rotateCoords($lx, $lz, $sx, $sz, $rot, $rx, $rz);
		$wy = $oy + $ly;
		if($wy <= 1 || $wy >= 127){
			return;
		}
		if($id === OAK_WOOD_STAIRS || $id === SPRUCE_WOOD_STAIRS || $id === SANDSTONE_STAIRS || $id === COBBLESTONE_STAIRS || $id === STONE_BRICK_STAIRS){
			$meta = self::rotateStairMeta($meta, $rot);
		}elseif($id === WOOD_DOOR_BLOCK){
			$meta = self::rotateDoorMeta($meta, $rot);
		}elseif($id === BED_BLOCK){
			$meta = self::rotateBedMeta($meta, $rot);
		}elseif($id === CHEST || $id === FURNACE || $id === LADDER){
			$meta = self::rotateFacingMeta($meta, $rot);
		}elseif($id === TORCH){
			$meta = self::rotateTorchMeta($meta, $rot);
		}
		$pmf->setBlockRawFast($ox + $rx, $wy, $oz + $rz, $id, $meta);
	}

	private static function villageSmallChestLoot(MTRandom $rand){
		$pool = [
			[BREAD, 0, 1, 3],
			[WHEAT, 0, 2, 5],
			[APPLE, 0, 1, 3],
			[IRON_INGOT, 0, 1, 3],
			[SAPLING, 0, 1, 4],
			[DIAMOND, 0, 1, 1],
			[POTATO, 0, 2, 5],
			[CARROT, 0, 2, 5],
		];
		$items = [];
		$rolls = 3 + $rand->nextInt(3);
		for($i = 0; $i < $rolls; ++$i){
			$p = $pool[$rand->nextInt(count($pool))];
			$cnt = $p[2] + ($p[3] > $p[2] ? $rand->nextInt($p[3] - $p[2] + 1) : 0);
			$items[] = [$p[0], $p[1], $cnt, $rand->nextInt(CHEST_SLOTS)];
		}
		return $items;
	}

	private static function villageLargeChestLoot(MTRandom $rand){
		$pool = [
			[IRON_SWORD, 0, 1, 1],
			[IRON_PICKAXE, 0, 1, 1],
			[IRON_HELMET, 0, 1, 1],
			[IRON_CHESTPLATE, 0, 1, 1],
			[IRON_LEGGINGS, 0, 1, 1],
			[IRON_BOOTS, 0, 1, 1],
			[IRON_INGOT, 0, 1, 5],
			[GOLD_INGOT, 0, 1, 3],
			[DIAMOND, 0, 1, 2],
			[BREAD, 0, 1, 4],
			[APPLE, 0, 1, 4],
			[OBSIDIAN, 0, 2, 5],
			[SAPLING, 0, 2, 5],
			[DYE, $rand->nextInt(16), 1, 3],
			[SPONGE, 0, 1, 1],
			[COPPER_INGOT, 0, 2, 5],
			[SADDLE, 0, 1, 1],
		];
		$items = [];
		$rolls = 4 + $rand->nextInt(5);
		for($i = 0; $i < $rolls; ++$i){
			$p = $pool[$rand->nextInt(count($pool))];
			$cnt = $p[2] + ($p[3] > $p[2] ? $rand->nextInt($p[3] - $p[2] + 1) : 0);
			$items[] = [$p[0], $p[1], $cnt, $rand->nextInt(CHEST_SLOTS)];
		}
		return $items;
	}

	private static function placeVillageWell(PMFLevel $pmf, $x, $y, $z, array $mat){
		self::villageClearTrees($pmf, $x - 2, $x + 5, $z - 2, $z + 5, $y);
		self::villageFillFoundation($pmf, $x - 1, $x + 4, $z - 1, $z + 4, $y, $mat);
		for($dx = -1; $dx <= 4; ++$dx){
			for($dz = -1; $dz <= 4; ++$dz){
				if($dx === -1 || $dx === 4 || $dz === -1 || $dz === 4){
					$pmf->setBlockRawFast($x + $dx, $y - 1, $z + $dz, $mat["road"], $mat["roadMeta"]);
					for($ly = 0; $ly <= 4; ++$ly){
						$pmf->setBlockRawFast($x + $dx, $y + $ly, $z + $dz, AIR, 0);
					}
				}
			}
		}
		for($dx = 0; $dx < 4; ++$dx){
			for($dz = 0; $dz < 4; ++$dz){
				$edge = ($dx === 0 || $dx === 3 || $dz === 0 || $dz === 3);
				for($ly = -6; $ly <= 0; ++$ly){
					if($y + $ly <= 1){
						continue;
					}
					if($ly === -6){
						$pmf->setBlockRawFast($x + $dx, $y + $ly, $z + $dz, $mat["foundation"], $mat["foundationMeta"]);
					}elseif($edge){
						$pmf->setBlockRawFast($x + $dx, $y + $ly, $z + $dz, $mat["foundation"], $mat["foundationMeta"]);
					}else{
						$pmf->setBlockRawFast($x + $dx, $y + $ly, $z + $dz, STILL_WATER, 0);
					}
				}
				for($ly = 1; $ly <= 2; ++$ly){
					$isCorner = (($dx === 0 || $dx === 3) && ($dz === 0 || $dz === 3));
					$pmf->setBlockRawFast($x + $dx, $y + $ly, $z + $dz, $isCorner ? $mat["fence"] : AIR, $isCorner ? $mat["fenceMeta"] : 0);
				}
				$pmf->setBlockRawFast($x + $dx, $y + 3, $z + $dz, $mat["foundation"], $mat["foundationMeta"]);
			}
		}
	}

	private static function placeVillageSmallHouse(Level $level, MTRandom $rand, $x, $y, $z, $rot, $variant, array $mat){
		$pmf = $level->level;
		$sx = 5;
		$sz = 5;
		self::villageClearTrees($pmf, $x - 1, $x + 5, $z - 1, $z + 5, $y);
		self::villageFillFoundation($pmf, $x, $x + 4, $z, $z + 4, $y, $mat);
		for($lx = 0; $lx < $sx; ++$lx){
			for($lz = 0; $lz < $sz; ++$lz){
				self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 0, $lz, $sx, $sz, $mat["floor"], $mat["floorMeta"], $rot);
				$edge = ($lx === 0 || $lx === 4 || $lz === 0 || $lz === 4);
				$corner = (($lx === 0 || $lx === 4) && ($lz === 0 || $lz === 4));
				for($ly = 1; $ly <= 3; ++$ly){
					if($edge){
						if($corner){
							self::villagePlaceRotated($pmf, $x, $y, $z, $lx, $ly, $lz, $sx, $sz, $mat["log"], $mat["logMeta"], $rot);
						}else{
							self::villagePlaceRotated($pmf, $x, $y, $z, $lx, $ly, $lz, $sx, $sz, $mat["wall"], $mat["wallMeta"], $rot);
						}
					}else{
						self::villagePlaceRotated($pmf, $x, $y, $z, $lx, $ly, $lz, $sx, $sz, AIR, 0, $rot);
					}
				}
			}
		}
		self::villagePlaceRotated($pmf, $x, $y, $z, 2, 1, 0, $sx, $sz, $mat["door"], 1, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 2, 2, 0, $sx, $sz, $mat["door"], 8, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 0, 2, 2, $sx, $sz, GLASS_PANE, 0, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 4, 2, 2, $sx, $sz, GLASS_PANE, 0, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 2, 2, 4, $sx, $sz, GLASS_PANE, 0, $rot);

		if($variant === 0){
			for($lx = 0; $lx < $sx; ++$lx){
				for($lz = 0; $lz < $sz; ++$lz){
					self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 4, $lz, $sx, $sz, $mat["wall"], $mat["wallMeta"], $rot);
					$edge = ($lx === 0 || $lx === 4 || $lz === 0 || $lz === 4);
					self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 5, $lz, $sx, $sz, $edge ? $mat["fence"] : AIR, $edge ? $mat["fenceMeta"] : 0, $rot);
				}
			}
		}else{
			for($lz = 0; $lz < $sz; ++$lz){
				self::villagePlaceRotated($pmf, $x, $y, $z, 0, 4, $lz, $sx, $sz, $mat["roofStair"], 0, $rot);
				self::villagePlaceRotated($pmf, $x, $y, $z, 4, 4, $lz, $sx, $sz, $mat["roofStair"], 1, $rot);
				self::villagePlaceRotated($pmf, $x, $y, $z, 1, 5, $lz, $sx, $sz, $mat["roofStair"], 0, $rot);
				self::villagePlaceRotated($pmf, $x, $y, $z, 3, 5, $lz, $sx, $sz, $mat["roofStair"], 1, $rot);
				self::villagePlaceRotated($pmf, $x, $y, $z, 2, 5, $lz, $sx, $sz, $mat["roofSlab"], $mat["roofSlabMeta"], $rot);
				for($lx = 1; $lx <= 3; ++$lx){
					if($lz === 0 || $lz === 4){
						self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 4, $lz, $sx, $sz, $mat["wall"], $mat["wallMeta"], $rot);
					}else{
						self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 4, $lz, $sx, $sz, AIR, 0, $rot);
					}
				}
			}
		}

		self::villagePlaceRotated($pmf, $x, $y, $z, 1, 3, 1, $sx, $sz, TORCH, 5, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 3, 3, 3, $sx, $sz, TORCH, 5, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 1, 1, 3, $sx, $sz, ($rand->nextInt(2) === 0 ? STONECUTTER : WORKBENCH), 0, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 1, 1, 1, $sx, $sz, BED_BLOCK, 2, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 1, 1, 2, $sx, $sz, BED_BLOCK, 10, $rot);
		if($rand->nextInt(4) === 0){
			self::rotateCoords(3, 3, $sx, $sz, $rot, $cx, $cz);
			self::placeLootChest($level, $x + $cx, $y + 1, $z + $cz, self::rotateFacingMeta(2, $rot), self::villageSmallChestLoot($rand));
		}
		self::rotateCoords(2, 2, $sx, $sz, $rot, $vx, $vz);
		self::spawnVillager($level, $rand, $x + $vx, $y + 1, $z + $vz);
	}

	private static function placeVillageLargeHouse(Level $level, MTRandom $rand, $x, $y, $z, $rot, array $mat){
		$pmf = $level->level;
		$sx = 8;
		$sz = 6;
		$wMaxX = ($rot & 1) ? $sz : $sx;
		$wMaxZ = ($rot & 1) ? $sx : $sz;
		self::villageClearTrees($pmf, $x - 1, $x + $wMaxX, $z - 1, $z + $wMaxZ, $y);
		self::villageFillFoundation($pmf, $x, $x + $wMaxX - 1, $z, $z + $wMaxZ - 1, $y, $mat);

		for($lx = 0; $lx < $sx; ++$lx){
			for($lz = 0; $lz < $sz; ++$lz){
				self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 0, $lz, $sx, $sz, $mat["floor"], $mat["floorMeta"], $rot);
				$edge = ($lx === 0 || $lx === $sx - 1 || $lz === 0 || $lz === $sz - 1);
				$corner = (($lx === 0 || $lx === $sx - 1) && ($lz === 0 || $lz === $sz - 1));
				for($ly = 1; $ly <= 4; ++$ly){
					if($edge){
						self::villagePlaceRotated($pmf, $x, $y, $z, $lx, $ly, $lz, $sx, $sz, $corner ? $mat["log"] : $mat["wall"], $corner ? $mat["logMeta"] : $mat["wallMeta"], $rot);
					}else{
						self::villagePlaceRotated($pmf, $x, $y, $z, $lx, $ly, $lz, $sx, $sz, AIR, 0, $rot);
					}
				}
			}
		}

		self::villagePlaceRotated($pmf, $x, $y, $z, 3, 1, 0, $sx, $sz, $mat["door"], 1, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 3, 2, 0, $sx, $sz, $mat["door"], 8, $rot);
		foreach([[1, 0], [5, 0], [6, 0], [2, 5], [3, 5], [5, 5], [0, 2], [0, 3], [7, 2], [7, 3]] as $win){
			self::villagePlaceRotated($pmf, $x, $y, $z, $win[0], 2, $win[1], $sx, $sz, GLASS_PANE, 0, $rot);
		}

		for($lx = 0; $lx < $sx; ++$lx){
			for($lz = 0; $lz < $sz; ++$lz){
				self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 5, $lz, $sx, $sz, AIR, 0, $rot);
				self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 6, $lz, $sx, $sz, AIR, 0, $rot);
				self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 7, $lz, $sx, $sz, AIR, 0, $rot);
			}
			self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 4, 0, $sx, $sz, $mat["roofStair"], 2, $rot);
			self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 4, 5, $sx, $sz, $mat["roofStair"], 3, $rot);
			self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 5, 1, $sx, $sz, $mat["roofStair"], 2, $rot);
			self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 5, 4, $sx, $sz, $mat["roofStair"], 3, $rot);
			self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 6, 2, $sx, $sz, $mat["roofStair"], 2, $rot);
			self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 6, 3, $sx, $sz, $mat["roofStair"], 3, $rot);
			if($lx === 0 || $lx === $sx - 1){
				for($lz = 1; $lz <= 4; ++$lz){
					self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 4, $lz, $sx, $sz, $mat["wall"], $mat["wallMeta"], $rot);
				}
				self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 5, 2, $sx, $sz, $mat["wall"], $mat["wallMeta"], $rot);
				self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 5, 3, $sx, $sz, $mat["wall"], $mat["wallMeta"], $rot);
			}
		}

		self::villagePlaceRotated($pmf, $x, $y, $z, 1, 1, 4, $sx, $sz, WORKBENCH, 0, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 2, 1, 4, $sx, $sz, FURNACE, 2, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 1, 1, 1, $sx, $sz, BED_BLOCK, 2, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 1, 1, 2, $sx, $sz, BED_BLOCK, 10, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 1, 3, 1, $sx, $sz, TORCH, 5, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 6, 3, 1, $sx, $sz, TORCH, 5, $rot);
		self::villagePlaceRotated($pmf, $x, $y, $z, 4, 3, 4, $sx, $sz, TORCH, 5, $rot);

		self::rotateCoords(6, 4, $sx, $sz, $rot, $cx, $cz);
		self::placeLootChest($level, $x + $cx, $y + 1, $z + $cz, self::rotateFacingMeta(2, $rot), self::villageLargeChestLoot($rand));

		self::rotateCoords(4, 2, $sx, $sz, $rot, $vx, $vz);
		self::spawnVillager($level, $rand, $x + $vx, $y + 1, $z + $vz);
	}

	private static function placeVillageFarm(Level $level, MTRandom $rand, $x, $y, $z, $rot, array $mat){
		$pmf = $level->level;
		$sx = 7;
		$sz = 9;
		$wMaxX = ($rot & 1) ? $sz : $sx;
		$wMaxZ = ($rot & 1) ? $sx : $sz;
		self::villageClearTrees($pmf, $x - 1, $x + $wMaxX, $z - 1, $z + $wMaxZ, $y);
		self::villageFillFoundation($pmf, $x, $x + $wMaxX - 1, $z, $z + $wMaxZ - 1, $y, $mat);
		$crops = [WHEAT_BLOCK, CARROT_BLOCK, POTATO_BLOCK];
		$cropL = $crops[$rand->nextInt(3)];
		$cropR = $crops[$rand->nextInt(3)];
		for($lx = 0; $lx < $sx; ++$lx){
			for($lz = 0; $lz < $sz; ++$lz){
				$edge = ($lx === 0 || $lx === $sx - 1 || $lz === 0 || $lz === $sz - 1);
				self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 1, $lz, $sx, $sz, AIR, 0, $rot);
				self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 2, $lz, $sx, $sz, AIR, 0, $rot);
				if($edge){
					self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 0, $lz, $sx, $sz, $mat["log"], $mat["logMeta"], $rot);
				}elseif($lx === 3){
					self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 0, $lz, $sx, $sz, STILL_WATER, 0, $rot);
					self::villagePlaceRotated($pmf, $x, $y, $z, $lx, -1, $lz, $sx, $sz, $mat["foundation"], $mat["foundationMeta"], $rot);
				}else{
					self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 0, $lz, $sx, $sz, FARMLAND, 7, $rot);
					$crop = ($lx < 3) ? $cropL : $cropR;
					self::villagePlaceRotated($pmf, $x, $y, $z, $lx, 1, $lz, $sx, $sz, $crop, 3 + $rand->nextInt(5), $rot);
				}
			}
		}
		self::rotateCoords(3, 4, $sx, $sz, $rot, $vx, $vz);
		self::spawnVillager($level, $rand, $x + $vx, $y + 1, $z + $vz);
	}

	private static function placeVillageRoad(PMFLevel $pmf, $x1, $z1, $x2, $z2, array $mat){
		$dx = abs($x2 - $x1);
		$dz = abs($z2 - $z1);
		$sx = ($x1 < $x2) ? 1 : -1;
		$sz = ($z1 < $z2) ? 1 : -1;
		$err = $dx - $dz;
		$cx = $x1;
		$cz = $z1;
		$steps = 0;
		while($steps++ < 120){
			for($rx = -1; $rx <= 1; ++$rx){
				for($rz = -1; $rz <= 1; ++$rz){
					$wx = $cx + $rx;
					$wz = $cz + $rz;
					$gy = self::getGroundY($pmf, $wx, $wz) - 1;
					if($gy < 60 || $gy > 115){
						continue;
					}
					$cur = $pmf->getBlockID($wx, $gy, $wz);
					if($cur === GRASS || $cur === DIRT || $cur === SAND || $cur === MYCELIUM){
						$pmf->setBlockRawFast($wx, $gy, $wz, $mat["road"], $mat["roadMeta"]);
						$above = $pmf->getBlockID($wx, $gy + 1, $wz);
						if($above === SNOW_LAYER || $above === TALL_GRASS || $above === DOUBLE_PLANT || $above === DANDELION || $above === ROSE || $above === DEAD_BUSH){
							$pmf->setBlockRawFast($wx, $gy + 1, $wz, AIR, 0);
						}
					}elseif($cur === STILL_WATER || $cur === WATER){
						$pmf->setBlockRawFast($wx, $gy, $wz, PLANKS, $mat["wallMeta"]);
					}
				}
			}
			if($cx === $x2 && $cz === $z2){
				break;
			}
			$e2 = $err * 2;
			if($e2 > -$dz){
				$err -= $dz;
				$cx += $sx;
			}
			if($e2 < $dx){
				$err += $dx;
				$cz += $sz;
			}
		}
	}

	private static function placeVillageLamp(PMFLevel $pmf, $x, $y, $z, array $mat){
		if($y <= 60 || $y >= 120){
			return;
		}
		self::villageFillFoundation($pmf, $x, $x, $z, $z, $y, $mat);
		$pmf->setBlockRawFast($x, $y, $z, $mat["lampBase"], $mat["lampBaseMeta"]);
		$pmf->setBlockRawFast($x, $y + 1, $z, $mat["lampPost"], $mat["lampPostMeta"]);
		$pmf->setBlockRawFast($x, $y + 2, $z, $mat["lampPost"], $mat["lampPostMeta"]);
		$pmf->setBlockRawFast($x, $y + 3, $z, GLOWSTONE_BLOCK, 0);
	}

	public static function placeVillage(Level $level, MTRandom $rand, $x, $y, $z, Biome $biome){
		$pmf = $level->level;
		$wy = self::getGroundY($pmf, $x + 2, $z + 2);
		if($wy < 63 || $wy > 105){
			return false;
		}
		$g = $pmf->getBlockID($x + 2, $wy - 1, $z + 2);
		if($g === STILL_WATER || $g === WATER || $g === LAVA || $g === STILL_LAVA || $g === ICE){
			return false;
		}
		$mat = self::getVillageMaterials($biome);
		self::placeVillageWell($pmf, $x, $wy, $z, $mat);

		$boxes = [[$x - 2, $z - 2, $x + 5, $z + 5]];
		$targetBuildings = 4 + $rand->nextInt(4);
		$placed = 0;
		$wellCenterX = $x + 2;
		$wellCenterZ = $z + 2;

		for($attempt = 0; $attempt < 40 && $placed < $targetBuildings; ++$attempt){
			$typeRoll = $rand->nextInt(10);
			if($typeRoll < 5){
				$bType = 0;
				$bsx = 5;
				$bsz = 5;
			}elseif($typeRoll < 8){
				$bType = 1;
				$bsx = 8;
				$bsz = 6;
			}else{
				$bType = 2;
				$bsx = 7;
				$bsz = 9;
			}
			$rot = $rand->nextInt(4);
			$wxSize = ($rot & 1) ? $bsz : $bsx;
			$wzSize = ($rot & 1) ? $bsx : $bsz;
			$angle = ($rand->nextInt(360)) * 0.01745329;
			$dist = 10 + $rand->nextInt(16);
			$bx = (int) round($wellCenterX + cos($angle) * $dist - $wxSize * 0.5);
			$bz = (int) round($wellCenterZ + sin($angle) * $dist - $wzSize * 0.5);

			$overlap = false;
			foreach($boxes as $box){
				if(!($bx + $wxSize + 2 < $box[0] || $bx - 2 > $box[2] || $bz + $wzSize + 2 < $box[1] || $bz - 2 > $box[3])){
					$overlap = true;
					break;
				}
			}
			if($overlap){
				continue;
			}

			$by = self::getGroundY($pmf, $bx + (int) ($wxSize / 2), $bz + (int) ($wzSize / 2));
			if($by < 63 || $by > 105 || abs($by - $wy) > 8){
				continue;
			}
			$bg = $pmf->getBlockID($bx + (int) ($wxSize / 2), $by - 1, $bz + (int) ($wzSize / 2));
			if($bg === STILL_WATER || $bg === WATER || $bg === LAVA || $bg === STILL_LAVA){
				continue;
			}

			if($bType === 0){
				self::placeVillageSmallHouse($level, $rand, $bx, $by, $bz, $rot, $rand->nextInt(2), $mat);
				self::rotateCoords(2, 0, $bsx, $bsz, $rot, $drx, $drz);
			}elseif($bType === 1){
				self::placeVillageLargeHouse($level, $rand, $bx, $by, $bz, $rot, $mat);
				self::rotateCoords(3, 0, $bsx, $bsz, $rot, $drx, $drz);
			}else{
				self::placeVillageFarm($level, $rand, $bx, $by, $bz, $rot, $mat);
				self::rotateCoords(3, 0, $bsx, $bsz, $rot, $drx, $drz);
			}
			self::placeVillageRoad($pmf, $wellCenterX, $wellCenterZ, $bx + $drx, $bz + $drz, $mat);
			$boxes[] = [$bx, $bz, $bx + $wxSize - 1, $bz + $wzSize - 1];
			++$placed;
		}

		foreach([[-2, -2], [5, -2], [-2, 5], [5, 5]] as $lp){
			$lx = $x + $lp[0];
			$lz = $z + $lp[1];
			$ly = self::getGroundY($pmf, $lx, $lz);
			self::placeVillageLamp($pmf, $lx, $ly, $lz, $mat);
		}
		return true;
	}

	private static function dtPlaceRotated(PMFLevel $pmf, $ox, $oy, $oz, $lx, $ly, $lz, $id, $meta, $rot){
		self::rotateCoords($lx, $lz, 21, 21, $rot, $rx, $rz);
		$wy = $oy + $ly;
		if($wy <= 1 || $wy >= 127){
			return;
		}
		if($id === SANDSTONE_STAIRS){
			$meta = self::rotateStairMeta($meta, $rot);
		}elseif($id === CHEST){
			$meta = self::rotateFacingMeta($meta, $rot);
		}
		$pmf->setBlockRawFast($ox + $rx, $wy, $oz + $rz, $id, $meta);
	}

	private static function desertTempleLoot(MTRandom $rand){
		$pool = [
			[IRON_INGOT, 0, 1, 5],
			[DIAMOND, 0, 1, 3],
			[GOLD_INGOT, 0, 2, 7],
			[COBWEB, 0, 1, 3],
			[STICK, 0, 2, 6],
			[BONE, 0, 4, 8],
			[BREAD, 0, 1, 3],
			[TNT, 0, 1, 3],
			[DYE, $rand->nextInt(16), 1, 4],
			[SADDLE, 0, 1, 1],
			[GUNPOWDER, 0, 2, 6],
		];
		$items = [];
		$rolls = 4 + $rand->nextInt(4);
		for($i = 0; $i < $rolls; ++$i){
			$p = $pool[$rand->nextInt(count($pool))];
			$cnt = $p[2] + ($p[3] > $p[2] ? $rand->nextInt($p[3] - $p[2] + 1) : 0);
			$items[] = [$p[0], $p[1], $cnt, $rand->nextInt(CHEST_SLOTS)];
		}
		return $items;
	}

	public static function placeDesertTemple(Level $level, MTRandom $rand, $x, $y, $z){
		$pmf = $level->level;
		$gy = self::getGroundY($pmf, $x + 10, $z + 10);
		if($gy < 63 || $gy > 100){
			return false;
		}
		$g = $pmf->getBlockID($x + 10, $gy - 1, $z + 10);
		if($g === STILL_WATER || $g === WATER){
			return false;
		}
		$y = $gy;
		$rot = $rand->nextInt(4);

		for($lx = 0; $lx < 21; ++$lx){
			for($lz = 0; $lz < 21; ++$lz){
				for($d = 1; $d <= 10; ++$d){
					self::rotateCoords($lx, $lz, 21, 21, $rot, $rx, $rz);
					$wy = $y - $d;
					if($wy <= 1){
						break;
					}
					$cur = $pmf->getBlockID($x + $rx, $wy, $z + $rz);
					if(self::isReplaceableFoundation($cur)){
						$pmf->setBlockRawFast($x + $rx, $wy, $z + $rz, SANDSTONE, 0);
					}else{
						break;
					}
				}
				self::dtPlaceRotated($pmf, $x, $y, $z, $lx, 0, $lz, SANDSTONE, 0, $rot);
			}
		}

		for($layer = 0; $layer <= 8; ++$layer){
			$min = $layer;
			$max = 20 - $layer;
			for($lx = $min; $lx <= $max; ++$lx){
				for($lz = $min; $lz <= $max; ++$lz){
					$isEdge = ($lx === $min || $lx === $max || $lz === $min || $lz === $max);
					if($isEdge || $layer === 8){
						$meta = ($layer === 8 || $layer === 0) ? 2 : 0;
						self::dtPlaceRotated($pmf, $x, $y, $z, $lx, $layer + 1, $lz, SANDSTONE, $meta, $rot);
					}else{
						self::dtPlaceRotated($pmf, $x, $y, $z, $lx, $layer + 1, $lz, AIR, 0, $rot);
					}
				}
			}
		}

		for($lx = 9; $lx <= 11; ++$lx){
			for($lz = 9; $lz <= 11; ++$lz){
				self::dtPlaceRotated($pmf, $x, $y, $z, $lx, 9, $lz, AIR, 0, $rot);
			}
		}

		foreach([0, 16] as $tx0){
			for($dx = 0; $dx < 5; ++$dx){
				for($dz = 0; $dz < 5; ++$dz){
					$lx = $tx0 + $dx;
					$lz = $dz;
					$edge = ($dx === 0 || $dx === 4 || $dz === 0 || $dz === 4);
					for($ly = 1; $ly <= 10; ++$ly){
						if($edge){
							$id = SANDSTONE;
							$meta = 0;
							if($ly === 10){
								$meta = 2;
							}elseif($dz === 0){
								if($ly === 4 && ($dx === 1 || $dx === 2 || $dx === 3)){
									$id = WOOL;
									$meta = ($dx === 2) ? 11 : 1;
								}elseif($ly === 5 && ($dx === 1 || $dx === 3)){
									$id = WOOL;
									$meta = 1;
								}elseif($ly === 6 && ($dx === 1 || $dx === 2 || $dx === 3)){
									$id = WOOL;
									$meta = 1;
								}elseif($ly === 7 && $dx === 2){
									$id = WOOL;
									$meta = 1;
								}elseif($ly === 3 && $dx === 2){
									$id = SANDSTONE;
									$meta = 1;
								}
							}
							self::dtPlaceRotated($pmf, $x, $y, $z, $lx, $ly, $lz, $id, $meta, $rot);
						}else{
							self::dtPlaceRotated($pmf, $x, $y, $z, $lx, $ly, $lz, AIR, 0, $rot);
						}
					}
					if($edge && (($dx + $dz) % 2 === 0)){
						self::dtPlaceRotated($pmf, $x, $y, $z, $lx, 11, $lz, SANDSTONE, 0, $rot);
					}else{
						self::dtPlaceRotated($pmf, $x, $y, $z, $lx, 11, $lz, AIR, 0, $rot);
					}
				}
			}
			self::dtPlaceRotated($pmf, $x, $y, $z, $tx0 + 2, 1, 0, AIR, 0, $rot);
			self::dtPlaceRotated($pmf, $x, $y, $z, $tx0 + 2, 2, 0, AIR, 0, $rot);
			self::dtPlaceRotated($pmf, $x, $y, $z, $tx0 + 2, 1, 4, AIR, 0, $rot);
			self::dtPlaceRotated($pmf, $x, $y, $z, $tx0 + 2, 2, 4, AIR, 0, $rot);
		}

		for($lx = 8; $lx <= 12; ++$lx){
			for($lz = 0; $lz <= 4; ++$lz){
				for($ly = 1; $ly <= 5; ++$ly){
					if($lx === 8 || $lx === 12 || $ly === 5){
						$meta = ($ly === 4 && ($lx === 8 || $lx === 12)) ? 1 : 0;
						self::dtPlaceRotated($pmf, $x, $y, $z, $lx, $ly, $lz, SANDSTONE, $meta, $rot);
					}elseif($ly <= 3 && $lx >= 9 && $lx <= 11){
						self::dtPlaceRotated($pmf, $x, $y, $z, $lx, $ly, $lz, AIR, 0, $rot);
					}else{
						self::dtPlaceRotated($pmf, $x, $y, $z, $lx, $ly, $lz, SANDSTONE, 2, $rot);
					}
				}
			}
		}

		foreach([[7, 7], [13, 7], [7, 13], [13, 13]] as $p){
			for($ly = 1; $ly <= 6; ++$ly){
				self::dtPlaceRotated($pmf, $x, $y, $z, $p[0], $ly, $p[1], SANDSTONE, ($ly === 1 || $ly === 6) ? 1 : 2, $rot);
			}
		}

		for($lx = 9; $lx <= 11; ++$lx){
			for($lz = 9; $lz <= 11; ++$lz){
				$isCenter = ($lx === 10 && $lz === 10);
				$isCross = ($lx === 10 || $lz === 10);
				if($isCenter){
					self::dtPlaceRotated($pmf, $x, $y, $z, $lx, 0, $lz, WOOL, 11, $rot);
				}elseif($isCross){
					self::dtPlaceRotated($pmf, $x, $y, $z, $lx, 0, $lz, WOOL, 1, $rot);
				}else{
					self::dtPlaceRotated($pmf, $x, $y, $z, $lx, 0, $lz, SANDSTONE, 2, $rot);
				}
			}
		}

		for($ly = -1; $ly >= -14; --$ly){
			for($lx = 8; $lx <= 12; ++$lx){
				for($lz = 8; $lz <= 12; ++$lz){
					$edge = ($lx === 8 || $lx === 12 || $lz === 8 || $lz === 12);
					self::dtPlaceRotated($pmf, $x, $y, $z, $lx, $ly, $lz, $edge ? SANDSTONE : AIR, 0, $rot);
				}
			}
		}

		for($ly = -15; $ly <= -11; ++$ly){
			for($lx = 7; $lx <= 13; ++$lx){
				for($lz = 7; $lz <= 13; ++$lz){
					$edge = ($lx === 7 || $lx === 13 || $lz === 7 || $lz === 13 || $ly === -15);
					if($ly === -11 && $lx >= 9 && $lx <= 11 && $lz >= 9 && $lz <= 11){
						continue;
					}
					if($edge){
						self::dtPlaceRotated($pmf, $x, $y, $z, $lx, $ly, $lz, SANDSTONE, ($ly === -15 ? 2 : 0), $rot);
					}else{
						self::dtPlaceRotated($pmf, $x, $y, $z, $lx, $ly, $lz, AIR, 0, $rot);
					}
				}
			}
		}

		for($lx = 9; $lx <= 11; ++$lx){
			for($lz = 9; $lz <= 11; ++$lz){
				self::dtPlaceRotated($pmf, $x, $y, $z, $lx, -16, $lz, TNT, 0, $rot);
			}
		}
		self::dtPlaceRotated($pmf, $x, $y, $z, 10, -14, 10, STONE_PRESSURE_PLATE, 0, $rot);

		$chests = [
			[10, 8, 3],
			[10, 12, 2],
			[8, 10, 5],
			[12, 10, 4],
		];
		foreach($chests as $ch){
			self::rotateCoords($ch[0], $ch[1], 21, 21, $rot, $rx, $rz);
			self::placeLootChest($level, $x + $rx, $y - 14, $z + $rz, self::rotateFacingMeta($ch[2], $rot), self::desertTempleLoot($rand));
		}
		return true;
	}

	private static function shPlaceRotated(PMFLevel $pmf, $ox, $oy, $oz, $lx, $ly, $lz, $id, $meta, $rot){
		self::rotateCoords($lx, $lz, 7, 9, $rot, $rx, $rz);
		$wy = $oy + $ly;
		if($wy <= 1 || $wy >= 127){
			return;
		}
		if($id === SPRUCE_WOOD_STAIRS){
			$meta = self::rotateStairMeta($meta, $rot);
		}
		$pmf->setBlockRawFast($ox + $rx, $wy, $oz + $rz, $id, $meta);
	}

	public static function placeSwampHut(Level $level, MTRandom $rand, $x, $y, $z){
		$pmf = $level->level;
		$gy = self::getGroundY($pmf, $x + 3, $z + 4);
		if($gy < 60 || $gy > 84){
			return false;
		}
		$rot = $rand->nextInt(4);
		$baseY = $gy + 2;

		$wMaxX = ($rot & 1) ? 9 : 7;
		$wMaxZ = ($rot & 1) ? 7 : 9;
		self::villageClearTrees($pmf, $x - 1, $x + $wMaxX, $z - 1, $z + $wMaxZ, $gy);

		foreach([[1, 2], [5, 2], [1, 7], [5, 7]] as $stilt){
			self::rotateCoords($stilt[0], $stilt[1], 7, 9, $rot, $rx, $rz);
			for($wy = $baseY - 1; $wy >= 2; --$wy){
				$cur = $pmf->getBlockID($x + $rx, $wy, $z + $rz);
				if(self::isReplaceableFoundation($cur)){
					$pmf->setBlockRawFast($x + $rx, $wy, $z + $rz, WOOD, 0);
				}else{
					break;
				}
			}
		}

		for($lx = 1; $lx <= 5; ++$lx){
			for($lz = 0; $lz <= 7; ++$lz){
				self::shPlaceRotated($pmf, $x, $baseY, $z, $lx, 0, $lz, PLANKS, 1, $rot);
			}
		}

		for($lx = 1; $lx <= 5; ++$lx){
			for($lz = 2; $lz <= 7; ++$lz){
				$edge = ($lx === 1 || $lx === 5 || $lz === 2 || $lz === 7);
				$corner = (($lx === 1 || $lx === 5) && ($lz === 2 || $lz === 7));
				for($ly = 1; $ly <= 3; ++$ly){
					if($edge){
						self::shPlaceRotated($pmf, $x, $baseY, $z, $lx, $ly, $lz, $corner ? WOOD : PLANKS, $corner ? 0 : 1, $rot);
					}else{
						self::shPlaceRotated($pmf, $x, $baseY, $z, $lx, $ly, $lz, AIR, 0, $rot);
					}
				}
			}
		}

		for($lx = 1; $lx <= 5; ++$lx){
			for($lz = 0; $lz <= 1; ++$lz){
				for($ly = 1; $ly <= 3; ++$ly){
					self::shPlaceRotated($pmf, $x, $baseY, $z, $lx, $ly, $lz, AIR, 0, $rot);
				}
			}
		}
		self::shPlaceRotated($pmf, $x, $baseY, $z, 1, 1, 0, FENCE, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 1, 1, 1, FENCE, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 5, 1, 0, FENCE, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 5, 1, 1, FENCE, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 1, 2, 0, FENCE, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 5, 2, 0, FENCE, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 1, 3, 0, FENCE, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 5, 3, 0, FENCE, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 2, 1, 0, FENCE, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 4, 1, 0, FENCE, 0, $rot);

		self::shPlaceRotated($pmf, $x, $baseY, $z, 2, 1, 2, AIR, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 2, 2, 2, AIR, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 4, 2, 2, AIR, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 1, 2, 4, AIR, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 5, 2, 4, AIR, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 3, 2, 7, AIR, 0, $rot);

		for($lx = 0; $lx <= 6; ++$lx){
			for($lz = 0; $lz <= 8; ++$lz){
				if($lx === 0){
					self::shPlaceRotated($pmf, $x, $baseY, $z, $lx, 4, $lz, SPRUCE_WOOD_STAIRS, 0, $rot);
				}elseif($lx === 6){
					self::shPlaceRotated($pmf, $x, $baseY, $z, $lx, 4, $lz, SPRUCE_WOOD_STAIRS, 1, $rot);
				}elseif($lz === 0){
					self::shPlaceRotated($pmf, $x, $baseY, $z, $lx, 4, $lz, SPRUCE_WOOD_STAIRS, 2, $rot);
				}elseif($lz === 8){
					self::shPlaceRotated($pmf, $x, $baseY, $z, $lx, 4, $lz, SPRUCE_WOOD_STAIRS, 3, $rot);
				}else{
					self::shPlaceRotated($pmf, $x, $baseY, $z, $lx, 4, $lz, PLANKS, 1, $rot);
				}
			}
		}

		self::shPlaceRotated($pmf, $x, $baseY, $z, 2, 1, 6, WORKBENCH, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 4, 1, 6, RED_MUSHROOM, 0, $rot);
		self::shPlaceRotated($pmf, $x, $baseY, $z, 5, 2, 4, FLOWER_POT_BLOCK, 1 + $rand->nextInt(6), $rot);
		return true;
	}

	private static function iglooPlaceRotated(PMFLevel $pmf, $ox, $oy, $oz, $lx, $ly, $lz, $id, $meta, $rot){
		self::rotateCoords($lx, $lz, 7, 7, $rot, $rx, $rz);
		$wy = $oy + $ly;
		if($wy <= 1 || $wy >= 127){
			return;
		}
		if($id === FURNACE || $id === CHEST || $id === LADDER){
			$meta = self::rotateFacingMeta($meta, $rot);
		}elseif($id === BED_BLOCK){
			$meta = self::rotateBedMeta($meta, $rot);
		}elseif($id === TORCH){
			$meta = self::rotateTorchMeta($meta, $rot);
		}
		$pmf->setBlockRawFast($ox + $rx, $wy, $oz + $rz, $id, $meta);
	}

	public static function placeIgloo(Level $level, MTRandom $rand, $x, $y, $z){
		$pmf = $level->level;
		$gy = self::getGroundY($pmf, $x + 3, $z + 3);
		if($gy < 63 || $gy > 100){
			return false;
		}
		for($cx = 0; $cx < 7; $cx += 3){
			for($cz = 0; $cz < 7; $cz += 3){
				$ch = self::getGroundY($pmf, $x + $cx, $z + $cz);
				if(abs($ch - $gy) > 4){
					return false;
				}
				$bg = $pmf->getBlockID($x + $cx, $ch - 1, $z + $cz);
				if($bg === STILL_WATER || $bg === WATER || $bg === LAVA || $bg === STILL_LAVA){
					return false;
				}
			}
		}

		$rot = $rand->nextInt(4);
		self::villageClearTrees($pmf, $x - 1, $x + 7, $z - 2, $z + 8, $gy);

		for($lx = 0; $lx < 7; ++$lx){
			for($lz = -2; $lz < 7; ++$lz){
				if($lz < 0 && ($lx < 2 || $lx > 4)){
					continue;
				}
				self::rotateCoords($lx, $lz, 7, 7, $rot, $rx, $rz);
				for($d = 1; $d <= 6; ++$d){
					$wy = $gy - $d;
					if($wy <= 1){
						break;
					}
					$cur = $pmf->getBlockID($x + $rx, $wy, $z + $rz);
					if(self::isReplaceableFoundation($cur)){
						$pmf->setBlockRawFast($x + $rx, $wy, $z + $rz, SNOW_BLOCK, 0);
					}else{
						break;
					}
				}
			}
		}

		for($lx = 0; $lx < 7; ++$lx){
			for($lz = 0; $lz < 7; ++$lz){
				$dx = $lx - 3;
				$dz = $lz - 3;
				$d2 = $dx * $dx + $dz * $dz;
				if($d2 <= 10){
					self::iglooPlaceRotated($pmf, $x, $gy, $z, $lx, -1, $lz, SNOW_BLOCK, 0, $rot);
				}
				for($ly = 0; $ly <= 4; ++$ly){
					if($ly === 0 || $ly === 1){
						$outer = 10;
						$inner = 5;
					}elseif($ly === 2){
						$outer = 8;
						$inner = 4;
					}elseif($ly === 3){
						$outer = 5;
						$inner = 1;
					}else{
						$outer = 2;
						$inner = 0;
					}
					if($d2 <= $outer && $d2 >= $inner){
						self::iglooPlaceRotated($pmf, $x, $gy, $z, $lx, $ly, $lz, SNOW_BLOCK, 0, $rot);
					}elseif($d2 < $inner){
						self::iglooPlaceRotated($pmf, $x, $gy, $z, $lx, $ly, $lz, AIR, 0, $rot);
					}
				}
			}
		}

		for($lz = -2; $lz <= 0; ++$lz){
			for($lx = 2; $lx <= 4; ++$lx){
				self::iglooPlaceRotated($pmf, $x, $gy, $z, $lx, -1, $lz, SNOW_BLOCK, 0, $rot);
				for($ly = 0; $ly <= 2; ++$ly){
					$isTunnel = ($lx === 3 && $ly <= 1);
					self::iglooPlaceRotated($pmf, $x, $gy, $z, $lx, $ly, $lz, $isTunnel ? AIR : SNOW_BLOCK, 0, $rot);
				}
			}
		}

		self::iglooPlaceRotated($pmf, $x, $gy, $z, 0, 1, 3, ICE, 0, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 6, 1, 3, ICE, 0, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 3, 5, 3, SNOW_LAYER, 0, $rot);

		self::iglooPlaceRotated($pmf, $x, $gy, $z, 2, 0, 2, CARPET, 0, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 3, 0, 2, CARPET, 0, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 4, 0, 2, CARPET, 0, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 2, 0, 3, CARPET, 0, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 3, 0, 3, CARPET, 14, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 4, 0, 3, CARPET, 0, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 2, 0, 4, CARPET, 0, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 3, 0, 4, CARPET, 0, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 4, 0, 4, CARPET, 0, $rot);

		self::iglooPlaceRotated($pmf, $x, $gy, $z, 1, 0, 3, WORKBENCH, 0, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 5, 0, 3, FURNACE, 4, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 2, 0, 5, BED_BLOCK, 2, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 2, 0, 4, BED_BLOCK, 10, $rot);
		self::iglooPlaceRotated($pmf, $x, $gy, $z, 4, 2, 5, TORCH, 5, $rot);

		if($rand->nextInt(2) === 0 && $gy > 22){
			self::iglooPlaceRotated($pmf, $x, $gy, $z, 3, -1, 3, TRAPDOOR, 0, $rot);
			for($ly = -2; $ly >= -10; --$ly){
				for($lx = 2; $lx <= 4; ++$lx){
					for($lz = 2; $lz <= 4; ++$lz){
						if($lx === 3 && $lz === 3){
							self::iglooPlaceRotated($pmf, $x, $gy, $z, $lx, $ly, $lz, LADDER, 3, $rot);
						}else{
							self::iglooPlaceRotated($pmf, $x, $gy, $z, $lx, $ly, $lz, STONE_BRICKS, $rand->nextInt(3), $rot);
						}
					}
				}
			}

			for($ly = -15; $ly <= -10; ++$ly){
				for($lx = 0; $lx <= 6; ++$lx){
					for($lz = 0; $lz <= 6; ++$lz){
						if($ly === -10 && $lx === 3 && $lz === 3){
							continue;
						}
						$shell = ($lx === 0 || $lx === 6 || $lz === 0 || $lz === 6 || $ly === -15 || $ly === -10);
						if($shell){
							self::iglooPlaceRotated($pmf, $x, $gy, $z, $lx, $ly, $lz, STONE_BRICKS, $rand->nextInt(3), $rot);
						}else{
							self::iglooPlaceRotated($pmf, $x, $gy, $z, $lx, $ly, $lz, AIR, 0, $rot);
						}
					}
				}
			}

			self::iglooPlaceRotated($pmf, $x, $gy, $z, 3, -14, 3, LADDER, 3, $rot);
			self::iglooPlaceRotated($pmf, $x, $gy, $z, 3, -13, 3, LADDER, 3, $rot);
			self::iglooPlaceRotated($pmf, $x, $gy, $z, 3, -12, 3, LADDER, 3, $rot);
			self::iglooPlaceRotated($pmf, $x, $gy, $z, 3, -11, 3, LADDER, 3, $rot);

			self::iglooPlaceRotated($pmf, $x, $gy, $z, 1, -14, 1, BOOKSHELF, 0, $rot);
			self::iglooPlaceRotated($pmf, $x, $gy, $z, 1, -13, 1, BOOKSHELF, 0, $rot);
			self::iglooPlaceRotated($pmf, $x, $gy, $z, 2, -14, 1, BOOKSHELF, 0, $rot);
			self::iglooPlaceRotated($pmf, $x, $gy, $z, 1, -14, 5, WORKBENCH, 0, $rot);
			self::iglooPlaceRotated($pmf, $x, $gy, $z, 2, -14, 5, FURNACE, 2, $rot);
			self::iglooPlaceRotated($pmf, $x, $gy, $z, 5, -12, 5, TORCH, 5, $rot);
			self::iglooPlaceRotated($pmf, $x, $gy, $z, 1, -12, 5, TORCH, 5, $rot);

			self::rotateCoords(5, 1, 7, 7, $rot, $rx, $rz);
			self::placeLootChest($level, $x + $rx, $gy - 14, $z + $rz, self::rotateFacingMeta(3, $rot), [
				[GOLDEN_APPLE, 0, 1, 13],
				[GOLD_INGOT, 0, 2 + $rand->nextInt(4), 4],
				[APPLE, 0, 1 + $rand->nextInt(3), 10],
				[COAL, 0, 3 + $rand->nextInt(5), 16],
				[DIAMOND, 0, ($rand->nextInt(2) === 0 ? 1 : 2), 22],
			]);
		}
		return true;
	}

	private static function mineshaftBoxIntersects(array $occupied, array $b){
		foreach($occupied as $o){
			if(!($b[3] < $o[0] || $b[0] > $o[3] || $b[4] < $o[1] || $b[1] > $o[4] || $b[5] < $o[2] || $b[2] > $o[5])){
				return true;
			}
		}
		return false;
	}

	private static function mineshaftCarve(PMFLevel $pmf, $x, $y, $z){
		if($y <= 5 || $y >= 55){
			return;
		}
		$cur = $pmf->getBlockID($x, $y, $z);
		if($cur !== BEDROCK && $cur !== STILL_WATER && $cur !== WATER && $cur !== STILL_LAVA && $cur !== LAVA){
			$pmf->setBlockRawFast($x, $y, $z, AIR, 0);
		}
	}

	private static function mineshaftPlaceFloor(PMFLevel $pmf, $x, $y, $z){
		if($y <= 4 || $y >= 55){
			return;
		}
		$cur = $pmf->getBlockID($x, $y, $z);
		if($cur === AIR || $cur === WATER || $cur === STILL_WATER || $cur === LAVA || $cur === STILL_LAVA){
			$pmf->setBlockRawFast($x, $y, $z, PLANKS, 0);
		}
	}

	private static function mineshaftPlaceSupport(PMFLevel $pmf, MTRandom $rand, $x, $y, $z, $dir){
		$alongX = ($dir === 0 || $dir === 2);
		for($s = -1; $s <= 1; ++$s){
			$px = $alongX ? $x : $x + $s;
			$pz = $alongX ? $z + $s : $z;
			if($s === -1 || $s === 1){
				if($rand->nextInt(8) !== 0){
					$pmf->setBlockRawFast($px, $y, $pz, FENCE, 0);
					$pmf->setBlockRawFast($px, $y + 1, $pz, FENCE, 0);
				}
			}
			if($rand->nextInt(10) !== 0){
				$pmf->setBlockRawFast($px, $y + 2, $pz, PLANKS, 0);
			}
		}
		if($rand->nextInt(4) === 0){
			$pmf->setBlockRawFast($x, $y + 1, $z, TORCH, 5);
		}
	}

	private static function mineshaftLoot(MTRandom $rand){
		$pool = [
			[IRON_INGOT, 0, 1, 5],
			[GOLD_INGOT, 0, 1, 3],
			[REDSTONE, 0, 4, 9],
			[DYE, 4, 4, 9],
			[DIAMOND, 0, 1, 2],
			[COAL, 0, 3, 8],
			[BREAD, 0, 1, 3],
			[MELON_SEEDS, 0, 2, 4],
			[PUMPKIN_SEEDS, 0, 2, 4],
			[BEETROOT_SEEDS, 0, 2, 4],
			[RAIL, 0, 4, 8],
			[TORCH, 0, 2, 6],
			[IRON_PICKAXE, 0, 1, 1],
			[SADDLE, 0, 1, 1],
			[STRING, 0, 2, 5],
		];
		$items = [];
		$rolls = 4 + $rand->nextInt(5);
		for($i = 0; $i < $rolls; ++$i){
			$p = $pool[$rand->nextInt(count($pool))];
			$cnt = $p[2] + ($p[3] > $p[2] ? $rand->nextInt($p[3] - $p[2] + 1) : 0);
			$items[] = [$p[0], $p[1], $cnt, $rand->nextInt(CHEST_SLOTS)];
		}
		return $items;
	}

	private static function mineshaftCorridor(Level $level, MTRandom $rand, array &$occupied, $x, $y, $z, $dir, $depth){
		if($depth > 6 || $y < 10 || $y > 46){
			return;
		}
		$pmf = $level->level;
		$len = 5 + $rand->nextInt(10);
		$dx = ($dir === 0) ? 1 : (($dir === 2) ? -1 : 0);
		$dz = ($dir === 1) ? 1 : (($dir === 3) ? -1 : 0);
		$x0 = min($x, $x + $dx * $len) - ($dz !== 0 ? 1 : 0);
		$x1 = max($x, $x + $dx * $len) + ($dz !== 0 ? 1 : 0);
		$z0 = min($z, $z + $dz * $len) - ($dx !== 0 ? 1 : 0);
		$z1 = max($z, $z + $dz * $len) + ($dx !== 0 ? 1 : 0);
		$box = [$x0, $y, $z0, $x1, $y + 2, $z1];
		if(self::mineshaftBoxIntersects($occupied, $box)){
			return;
		}
		$occupied[] = $box;

		$hasRails = ($rand->nextInt(10) < 7);
		$hasSpiderWebs = ($rand->nextInt(4) === 0);
		$chestPlaced = false;

		for($i = 0; $i < $len; ++$i){
			$cx = $x + $dx * $i;
			$cz = $z + $dz * $i;
			for($s = -1; $s <= 1; ++$s){
				$bx = ($dx === 0) ? $cx + $s : $cx;
				$bz = ($dz === 0) ? $cz + $s : $cz;
				self::mineshaftPlaceFloor($pmf, $bx, $y - 1, $bz);
				for($ly = 0; $ly <= 2; ++$ly){
					self::mineshaftCarve($pmf, $bx, $y + $ly, $bz);
				}
			}
			if($i % 5 === 2){
				self::mineshaftPlaceSupport($pmf, $rand, $cx, $y, $cz, $dir);
			}
			if($hasRails && $rand->nextInt(5) !== 0){
				$below = $pmf->getBlockID($cx, $y - 1, $cz);
				if($below !== AIR && $below !== WATER && $below !== STILL_WATER){
					$pmf->setBlockRawFast($cx, $y, $cz, RAIL, ($dx !== 0 ? 1 : 0));
				}
			}
			if($hasSpiderWebs && $rand->nextInt(3) === 0){
				$sx = ($dx === 0) ? $cx + ($rand->nextInt(3) - 1) : $cx;
				$sz = ($dz === 0) ? $cz + ($rand->nextInt(3) - 1) : $cz;
				$pmf->setBlockRawFast($sx, $y + 1 + $rand->nextInt(2), $sz, COBWEB, 0);
			}elseif($rand->nextInt(14) === 0){
				$pmf->setBlockRawFast($cx, $y + 2, $cz, COBWEB, 0);
			}
			if(!$chestPlaced && $i > 1 && $i < $len - 1 && $rand->nextInt(18) === 0){
				$side = ($rand->nextInt(2) === 0) ? -1 : 1;
				$chx = ($dx === 0) ? $cx + $side : $cx;
				$chz = ($dz === 0) ? $cz + $side : $cz;
				self::placeLootChest($level, $chx, $y, $chz, 2 + $rand->nextInt(4), self::mineshaftLoot($rand));
				$chestPlaced = true;
			}
		}

		$endX = $x + $dx * $len;
		$endZ = $z + $dz * $len;
		self::mineshaftExpand($level, $rand, $occupied, $endX, $y, $endZ, $dir, $depth + 1);
	}

	private static function mineshaftStairs(Level $level, MTRandom $rand, array &$occupied, $x, $y, $z, $dir, $depth){
		if($depth > 6 || $y < 16 || $y > 46){
			return;
		}
		$pmf = $level->level;
		$steps = 4 + $rand->nextInt(5);
		$dx = ($dir === 0) ? 1 : (($dir === 2) ? -1 : 0);
		$dz = ($dir === 1) ? 1 : (($dir === 3) ? -1 : 0);
		$x0 = min($x, $x + $dx * $steps) - ($dz !== 0 ? 1 : 0);
		$x1 = max($x, $x + $dx * $steps) + ($dz !== 0 ? 1 : 0);
		$z0 = min($z, $z + $dz * $steps) - ($dx !== 0 ? 1 : 0);
		$z1 = max($z, $z + $dz * $steps) + ($dx !== 0 ? 1 : 0);
		$box = [$x0, $y - $steps, $z0, $x1, $y + 2, $z1];
		if(self::mineshaftBoxIntersects($occupied, $box)){
			return;
		}
		$occupied[] = $box;

		for($i = 0; $i < $steps; ++$i){
			$cx = $x + $dx * $i;
			$cz = $z + $dz * $i;
			$cy = $y - $i;
			for($s = -1; $s <= 1; ++$s){
				$bx = ($dx === 0) ? $cx + $s : $cx;
				$bz = ($dz === 0) ? $cz + $s : $cz;
				self::mineshaftPlaceFloor($pmf, $bx, $cy - 1, $bz);
				for($ly = 0; $ly <= 3; ++$ly){
					self::mineshaftCarve($pmf, $bx, $cy + $ly, $bz);
				}
			}
		}
		self::mineshaftExpand($level, $rand, $occupied, $x + $dx * $steps, $y - $steps, $z + $dz * $steps, $dir, $depth + 1);
	}

	private static function mineshaftCrossing(Level $level, MTRandom $rand, array &$occupied, $x, $y, $z, $dir, $depth){
		if($depth > 6 || $y < 10 || $y > 46){
			return;
		}
		$pmf = $level->level;
		$box = [$x - 1, $y, $z - 1, $x + 1, $y + 2, $z + 1];
		if(self::mineshaftBoxIntersects($occupied, $box)){
			return;
		}
		$occupied[] = $box;

		for($dx = -1; $dx <= 1; ++$dx){
			for($dz = -1; $dz <= 1; ++$dz){
				self::mineshaftPlaceFloor($pmf, $x + $dx, $y - 1, $z + $dz);
				for($ly = 0; $ly <= 2; ++$ly){
					self::mineshaftCarve($pmf, $x + $dx, $y + $ly, $z + $dz);
				}
			}
		}
		foreach([[-1, -1], [1, -1], [-1, 1], [1, 1]] as $p){
			$pmf->setBlockRawFast($x + $p[0], $y, $z + $p[1], PLANKS, 0);
			$pmf->setBlockRawFast($x + $p[0], $y + 1, $z + $p[1], PLANKS, 0);
			$pmf->setBlockRawFast($x + $p[0], $y + 2, $z + $p[1], PLANKS, 0);
		}
		for($d = 0; $d < 4; ++$d){
			if($d === (($dir + 2) & 3)){
				continue;
			}
			if($rand->nextInt(3) !== 0){
				$nx = $x + (($d === 0) ? 2 : (($d === 2) ? -2 : 0));
				$nz = $z + (($d === 1) ? 2 : (($d === 3) ? -2 : 0));
				self::mineshaftExpand($level, $rand, $occupied, $nx, $y, $nz, $d, $depth + 1);
			}
		}
	}

	private static function mineshaftExpand(Level $level, MTRandom $rand, array &$occupied, $x, $y, $z, $dir, $depth){
		if($depth > 6){
			return;
		}
		$roll = $rand->nextInt(100);
		if($roll < 70){
			self::mineshaftCorridor($level, $rand, $occupied, $x, $y, $z, $dir, $depth);
		}elseif($roll < 85){
			self::mineshaftCrossing($level, $rand, $occupied, $x, $y, $z, $dir, $depth);
		}else{
			self::mineshaftStairs($level, $rand, $occupied, $x, $y, $z, $dir, $depth);
		}
	}

	public static function placeMineshaft(Level $level, MTRandom $rand, $x, $y, $z){
		$pmf = $level->level;
		$baseY = max(14, min(38, $y));
		$occupied = [[$x - 4, $baseY, $z - 4, $x + 4, $baseY + 4, $z + 4]];

		for($dx = -4; $dx <= 4; ++$dx){
			for($dz = -4; $dz <= 4; ++$dz){
				self::mineshaftPlaceFloor($pmf, $x + $dx, $baseY - 1, $z + $dz);
				$pmf->setBlockRawFast($x + $dx, $baseY - 1, $z + $dz, DIRT, 0);
				for($ly = 0; $ly <= 4; ++$ly){
					if($ly === 4 && ($dx === -4 || $dx === 4 || $dz === -4 || $dz === 4)){
						continue;
					}
					self::mineshaftCarve($pmf, $x + $dx, $baseY + $ly, $z + $dz);
				}
			}
		}
		foreach([[-3, -3], [3, -3], [-3, 3], [3, 3]] as $p){
			for($ly = 0; $ly <= 3; ++$ly){
				$pmf->setBlockRawFast($x + $p[0], $baseY + $ly, $z + $p[1], FENCE, 0);
			}
		}
		$pmf->setBlockRawFast($x, $baseY, $z, TORCH, 5);

		$exits = [
			[$x + 5, $z, 0],
			[$x, $z + 5, 1],
			[$x - 5, $z, 2],
			[$x, $z - 5, 3],
		];
		$branches = 2 + $rand->nextInt(3);
		for($b = 0; $b < $branches; ++$b){
			$e = $exits[$b % 4];
			self::mineshaftExpand($level, $rand, $occupied, $e[0], $baseY, $e[1], $e[2], 1);
		}
		return true;
	}
}