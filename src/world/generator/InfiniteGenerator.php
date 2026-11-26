<?php

/***REM_START***/
require_once("LevelGenerator.php");
require_once("NewAdditionsStructures.php");
/***REM_END***/

class InfiniteGenerator implements LevelGenerator{
	public $level;
	private $options;
	private $seed;
	private $rand;
	public $biomeSource;
	private $upperInterpolationNoise, $lowerInterpolationNoise, $interpolationNoise;
	private $beachNoise, $surfaceDepthNoise, $biomeNoise, $depthNoise, $treeNoise;
	private $biomeCache = [];
	private static $emptyMini = null;

	public function __construct(array $options = []){
		$this->options = $options;
	}

	public function init(Level $level, Random $random){
		$this->level = $level;
		$this->seed = (int) $level->getSeed();
		$this->biomeSource = new BiomeSource($level, true);
		$this->rand = new MTRandom($this->seed);
		$this->upperInterpolationNoise = new NoiseGeneratorOctaves($this->rand, 16);
		$this->lowerInterpolationNoise = new NoiseGeneratorOctaves($this->rand, 16);
		$this->interpolationNoise = new NoiseGeneratorOctaves($this->rand, 8);
		$this->beachNoise = new NoiseGeneratorOctaves($this->rand, 4);
		$this->surfaceDepthNoise = new NoiseGeneratorOctaves($this->rand, 4);
		$this->biomeNoise = new NoiseGeneratorOctaves($this->rand, 10);
		$this->depthNoise = new NoiseGeneratorOctaves($this->rand, 16);
		$this->treeNoise = new NoiseGeneratorOctaves($this->rand, 8);
		if(self::$emptyMini === null){
			self::$emptyMini = str_repeat("\x00", 8192);
		}
	}

	public function getBiomeAt($wx, $wz){
		$cx = $wx >> 4;
		$cz = $wz >> 4;
		$key = "$cz:$cx";
		if(!isset($this->biomeCache[$key])){
			if(count($this->biomeCache) > 256){
				$this->biomeCache = array_slice($this->biomeCache, -128, null, true);
			}
			$this->biomeCache[$key] = $this->biomeSource->getBiomeBlock($cx << 4, $cz << 4, 16, 16);
		}
		return $this->biomeCache[$key][(($wx & 0xf) * 16) + ($wz & 0xf)];
	}

	private function getHeights($chunkX, $chunkY, $chunkZ, $scaleX, $scaleY, $scaleZ, $tempNoises, $rainNoises){
		$heights = array_fill(0, $scaleX * $scaleY * $scaleZ, 0.0);
		$biomeNoises = $this->biomeNoise->generateNoiseOctaves($chunkX, $chunkZ, $scaleX, $scaleZ, 1.121, 1.121, 0.5);
		$depthNoises = $this->depthNoise->generateNoiseOctaves($chunkX, $chunkZ, $scaleX, $scaleZ, 200.0, 200.0, 0.5);
		$interp = $this->interpolationNoise->generateNoiseOctaves($chunkX, $chunkY, $chunkZ, $scaleX, $scaleY, $scaleZ, 8.5552, 4.2776, 8.5552);
		$upper = $this->upperInterpolationNoise->generateNoiseOctaves($chunkX, $chunkY, $chunkZ, $scaleX, $scaleY, $scaleZ, 684.41, 684.41, 684.41);
		$lower = $this->lowerInterpolationNoise->generateNoiseOctaves($chunkX, $chunkY, $chunkZ, $scaleX, $scaleY, $scaleZ, 684.41, 684.41, 684.41);

		$k1 = 0;
		$l1 = 0;
		$step = (int) (16 / $scaleX);
		$halfStep = (int) ($step / 2);

		for($j2 = 0; $j2 < $scaleX; ++$j2){
			$k2 = $j2 * $step + $halfStep;
			for($l2 = 0; $l2 < $scaleZ; ++$l2){
				$i3 = $l2 * $step + $halfStep;
				$idx = $k2 * 16 + $i3;
				$d2 = $tempNoises[$idx];
				$d3 = $rainNoises[$idx] * $d2;
				$d4 = 1.0 - $d3;
				$d4 *= $d4;
				$d4 *= $d4;
				$d4 = 1.0 - $d4;

				$d5 = (($biomeNoises[$l1] + 256.0) / 512.0) * $d4;
				if($d5 > 1.0) $d5 = 1.0;

				$d6 = $depthNoises[$l1] / 8000.0;
				if($d6 < 0.0) $d6 = -$d6 * 0.3;
				$d6 = $d6 * 3.0 - 2.0;
				if($d6 < 0.0){
					$d6 *= 0.5;
					if($d6 < -1.0) $d6 = -1.0;
					$d6 = ($d6 / 1.4) * 0.5;
					$d5 = 0.0;
				}else{
					if($d6 > 1.0) $d6 = 1.0;
					$d6 *= 0.125;
				}
				if($d5 < 0.0) $d5 = 0.0;
				$d5 += 0.5;
				$d7 = ($scaleY * 0.5) + (($d6 * $scaleY) * 0.25);
				++$l1;

				for($j3 = 0; $j3 < $scaleY; ++$j3){
					$d9 = (($j3 - $d7) * 12.0) / $d5;
					if($d9 < 0.0) $d9 *= 4.0;
					$d10 = $upper[$k1] * 0.001953125;
					$d11 = $lower[$k1] * 0.001953125;
					$d12 = ($interp[$k1] * 0.1 + 1.0) * 0.5;
					if($d12 < 0.0){
						$d8 = $d10;
					}elseif($d12 > 1.0){
						$d8 = $d11;
					}else{
						$d8 = $d10 + ($d11 - $d10) * $d12;
					}
					$d8 -= $d9;
					if($j3 > $scaleY - 4){
						$d13 = ($j3 - ($scaleY - 4)) / 3.0;
						$d8 = $d8 * (1.0 - $d13) - 10.0 * $d13;
					}
					$heights[$k1++] = $d8;
				}
			}
		}
		return $heights;
	}

	public function generateChunk($chunkX, $chunkZ){
		$chunkX = (int) $chunkX;
		$chunkZ = (int) $chunkZ;
		$rand = new MTRandom((($chunkX * 341872712) + ($chunkZ * 132899541)) & 0xffffffff);
		$biomes = $this->biomeSource->getBiomeBlock($chunkX << 4, $chunkZ << 4, 16, 16);
		$this->biomeCache["$chunkZ:$chunkX"] = $biomes;
		$tempNoises = $this->biomeSource->temperatureNoises;
		$rainNoises = $this->biomeSource->rainfallNoises;

		$heights = $this->getHeights($chunkX * 4, 0, $chunkZ * 4, 5, 17, 5, $tempNoises, $rainNoises);
		$chunks = array_fill(0, 8, self::$emptyMini);
		$stoneChr = "\x01";
		$waterChr = "\x09";

		for($unkX = 0; $unkX < 4; ++$unkX){
			$bxBase = $unkX << 2;
			for($unkZ = 0; $unkZ < 4; ++$unkZ){
				$bzBase = $unkZ << 2;
				for($unkY = 0; $unkY < 16; ++$unkY){
					$byBase = $unkY << 3;
					$i00 = ((($unkX * 5) + $unkZ) * 17) + $unkY;
					$i01 = ((($unkX * 5) + $unkZ + 1) * 17) + $unkY;
					$i10 = (((($unkX + 1) * 5) + $unkZ) * 17) + $unkY;
					$i11 = (((($unkX + 1) * 5) + $unkZ + 1) * 17) + $unkY;

					$f = $heights[$i00];
					$f2 = $heights[$i01];
					$f3 = $heights[$i10];
					$f4 = $heights[$i11];
					$f5 = ($heights[$i00 + 1] - $f) * 0.125;
					$f6 = ($heights[$i01 + 1] - $f2) * 0.125;
					$f7 = ($heights[$i10 + 1] - $f3) * 0.125;
					$f8 = ($heights[$i11 + 1] - $f4) * 0.125;

					for($unkYY = 0; $unkYY < 8; ++$unkYY){
						$fy = $byBase + $unkYY;
						$cy = $fy >> 4;
						$ly = $fy & 0xf;
						$f9 = $f;
						$f10 = $f2;
						$f11 = ($f3 - $f) * 0.25;
						$f12 = ($f4 - $f2) * 0.25;

						for($unkXX = 0; $unkXX < 4; ++$unkXX){
							$fx = $bxBase + $unkXX;
							$xOff = $ly + ($fx << 5);
							$f13 = $f9;
							$f14 = ($f10 - $f9) * 0.25;

							for($unkZZ = 0; $unkZZ < 4; ++$unkZZ){
								if($f13 > 0.0){
									$chunks[$cy][$xOff + (($bzBase + $unkZZ) << 9)] = $stoneChr;
								}elseif($fy < 64){
									$chunks[$cy][$xOff + (($bzBase + $unkZZ) << 9)] = $waterChr;
								}
								$f13 += $f14;
							}
							$f9 += $f11;
							$f10 += $f12;
						}
						$f += $f5;
						$f2 += $f6;
						$f3 += $f7;
						$f4 += $f8;
					}
				}
			}
		}

		$this->buildSurfaces($chunkX, $chunkZ, $chunks, $biomes, $rand);
		$this->carveCaves($chunkX, $chunkZ, $chunks);

		$pmf = $this->level->level;
		$index = $pmf->getIndex($chunkX, $chunkZ);
		$pmf->chunks[$index] = $chunks;
		$pmf->chunkChange[$index] = [-1 => true];
		for($Y = 0; $Y < 8; ++$Y){
			$pmf->chunkChange[$index][$Y] = 8192;
		}
	}

	private function buildSurfaces($chunkX, $chunkZ, &$chunks, $biomes, MTRandom $rand){
		$wx0 = $chunkX * 16;
		$wz0 = $chunkZ * 16;
		$sandNoises = $this->beachNoise->generateNoiseOctaves($wx0, $wz0, 0, 16, 16, 1, 0.03125, 0.03125, 1.0);
		$gravelNoises = $this->beachNoise->generateNoiseOctaves($wx0, 109.01, $wz0, 16, 1, 16, 0.03125, 1.0, 0.03125);
		$depthNoises = $this->surfaceDepthNoise->generateNoiseOctaves($wx0, $wz0, 0, 16, 16, 1, 0.0625, 0.0625, 0.0625);

		$bedrockChr = "\x07";
		$dirtChr = "\x03";
		$waterChr = "\x09";

		for($bx = 0; $bx < 16; ++$bx){
			$xShift = $bx << 5;
			for($bz = 0; $bz < 16; ++$bz){
				$xzOff = $xShift + ($bz << 9);
				$bIdx = ($bx * 16) + $bz;
				$biome = $biomes[$bIdx];
				$isSandBeach = ($sandNoises[$bIdx] + ($rand->nextFloat() * 0.2)) > 0.0;
				$isGravelBeach = ($gravelNoises[$bIdx] + ($rand->nextFloat() * 0.2)) > 3.0;
				$depth = (int) (($depthNoises[$bIdx] / 3.0) + 3.0 + ($rand->nextFloat() * 0.25));
				$run = -1;
				$top = $biome->topBlock;
				$filler = $biome->fillerBlock;

				for($y = 127; $y >= 0; --$y){
					$cy = $y >> 4;
					$off = ($y & 0xf) + $xzOff;
					if($y <= ($rand->nextInt(5))){
						$chunks[$cy][$off] = $bedrockChr;
					}else{
						$cur = ord($chunks[$cy][$off]);
						if($cur === 0){
							$run = -1;
						}elseif($cur === STONE){
							if($run === -1){
								if($depth > 0){
									if($y >= 61 && $y <= 63){
										$top = $biome->topBlock;
										$filler = $biome->fillerBlock;
										if($biome !== Biome::$mushroom){
											if($isGravelBeach){
												$top = 0;
												$filler = GRAVEL;
											}
											if($isSandBeach){
												$top = SAND;
												$filler = SAND;
											}
										}
									}
								}else{
									$top = 0;
									$filler = STONE;
								}
								if($y < 64 && $top === 0){
									$top = STILL_WATER;
								}
								$run = $depth;
								$chunks[$cy][$off] = chr($y >= 63 ? $top : $filler);
							}elseif($run > 0){
								--$run;
								$chunks[$cy][$off] = chr($filler);
								if($run === 0 && $filler === SAND){
									$run = $rand->nextInt(4);
									$filler = SANDSTONE;
								}
							}
						}
					}
				}

				if($biome === Biome::$equatorialRainforest){
					for($y = 64; $y >= 61; --$y){
						$cy = $y >> 4;
						$off = ($y & 0xf) + $xzOff;
						$cur = ord($chunks[$cy][$off]);
						if($y >= 63 && $cur === GRASS){
							if((($bx * 7 + $bz * 13) % 10) < 8){
								$chunks[$cy][$off] = $waterChr;
								$yB = $y - 1;
								$chunks[$yB >> 4][($yB & 0xf) + $xzOff] = $dirtChr;
							}
						}elseif($y <= 63 && $cur === 0){
							$chunks[$cy][$off] = $waterChr;
						}
					}
				}
			}
		}
	}

	private function carveCaves($chunkX, $chunkZ, &$chunks){
		$r = new MTRandom($this->seed);
		$k1 = $r->nextInt();
		$k2 = $r->nextInt();
		$range = 2;

		for($cx = $chunkX - $range; $cx <= $chunkX + $range; ++$cx){
			for($cz = $chunkZ - $range; $cz <= $chunkZ + $range; ++$cz){
				$cSeed = ((($cx * $k1) ^ ($cz * $k2)) ^ $this->seed) & 0xffffffff;
				$cr = new MTRandom($cSeed);
				if($cr->nextInt(15) !== 0) continue;

				$tunnels = $cr->nextInt($cr->nextInt(3) + 1) + 1;
				for($t = 0; $t < $tunnels; ++$t){
					$px = ($cx << 4) + $cr->nextInt(16);
					$py = $cr->nextInt($cr->nextInt(60) + 8) + 6;
					$pz = ($cz << 4) + $cr->nextInt(16);
					$yaw = $cr->nextFloat() * 6.2831853;
					$pitch = ($cr->nextFloat() - 0.5) * 0.25;
					$radius = $cr->nextFloat() * 1.5 + $cr->nextFloat() + 0.5;
					$steps = 24 + $cr->nextInt(24);
					$this->carveTunnel($chunkX, $chunkZ, $chunks, $cr, $px, $py, $pz, $radius, $yaw, $pitch, $steps);
				}
			}
		}
	}

	private function carveTunnel($chunkX, $chunkZ, &$chunks, MTRandom $cr, $x, $y, $z, $radius, $yaw, $pitch, $steps){
		$chunkMidX = ($chunkX << 4) + 8;
		$chunkMidZ = ($chunkZ << 4) + 8;
		$yawChange = 0.0;
		$pitchChange = 0.0;
		$minWX = $chunkX << 4;
		$minWZ = $chunkZ << 4;

		for($s = 0; $s < $steps; ++$s){
			$radH = 1.5 + sin($s * 3.1415927 / $steps) * $radius;
			$radV = $radH * 0.85;
			$cosPitch = cos($pitch);
			$x += cos($yaw) * $cosPitch;
			$y += sin($pitch);
			$z += sin($yaw) * $cosPitch;
			$pitch = $pitch * 0.7 + $pitchChange * 0.1;
			$yaw += $yawChange * 0.1;
			$pitchChange = $pitchChange * 0.9 + ($cr->nextFloat() - $cr->nextFloat()) * $cr->nextFloat() * 2.0;
			$yawChange = $yawChange * 0.75 + ($cr->nextFloat() - $cr->nextFloat()) * $cr->nextFloat() * 4.0;

			$dx = $x - $chunkMidX;
			$dz = $z - $chunkMidZ;
			$rem = $steps - $s;
			$maxReach = $radius + 18.0;
			if(($dx * $dx + $dz * $dz) - ($rem * $rem) > ($maxReach * $maxReach)){
				return;
			}
			if($x < $chunkMidX - 16.0 - $radH * 2.0 || $z < $chunkMidZ - 16.0 - $radH * 2.0 || $x > $chunkMidX + 16.0 + $radH * 2.0 || $z > $chunkMidZ + 16.0 + $radH * 2.0){
				continue;
			}

			$x0 = max(0, (int) floor($x - $radH) - $minWX);
			$x1 = min(16, (int) floor($x + $radH) - $minWX + 1);
			$y0 = max(2, (int) floor($y - $radV));
			$y1 = min(120, (int) floor($y + $radV) + 1);
			$z0 = max(0, (int) floor($z - $radH) - $minWZ);
			$z1 = min(16, (int) floor($z + $radH) - $minWZ + 1);

			$hitWater = false;
			for($lx = $x0; $lx < $x1 && !$hitWater; ++$lx){
				for($lz = $z0; $lz < $z1 && !$hitWater; ++$lz){
					$xzOff = ($lx << 5) + ($lz << 9);
					for($ly = $y1; $ly >= $y0 - 1; --$ly){
						if($ly < 0 || $ly > 127) continue;
						$b = ord($chunks[$ly >> 4][($ly & 0xf) + $xzOff]);
						if($b === WATER || $b === STILL_WATER){
							$hitWater = true;
							break;
						}
					}
				}
			}
			if($hitWater) continue;

			$invH = 1.0 / max(0.01, $radH);
			$invV = 1.0 / max(0.01, $radV);
			for($lx = $x0; $lx < $x1; ++$lx){
				$nx = (($minWX + $lx + 0.5) - $x) * $invH;
				$nx2 = $nx * $nx;
				if($nx2 >= 1.0) continue;
				for($lz = $z0; $lz < $z1; ++$lz){
					$nz = (($minWZ + $lz + 0.5) - $z) * $invH;
					$nxz = $nx2 + $nz * $nz;
					if($nxz >= 1.0) continue;
					$xzOff = ($lx << 5) + ($lz << 9);
					for($ly = $y1 - 1; $ly >= $y0; --$ly){
						$ny = (($ly + 0.5) - $y) * $invV;
						if($ny > -0.7 && ($nxz + $ny * $ny) < 1.0){
							$cy = $ly >> 4;
							$off = ($ly & 0xf) + $xzOff;
							$cur = ord($chunks[$cy][$off]);
							if($cur === STONE || $cur === DIRT || $cur === GRASS || $cur === GRAVEL || $cur === SANDSTONE){
								$chunks[$cy][$off] = $ly < 10 ? "\x0b" : "\x00";
							}
						}
					}
				}
			}
		}
	}

	private function getHeightmapAt($x, $z){
		$pmf = $this->level->level;
		$cx = $x >> 4;
		$cz = $z >> 4;
		if(!$pmf->isChunkLoaded($cx, $cz)){
			$pmf->loadChunkTerrainOnly($cx, $cz);
		}
		$idx = $pmf->getIndex($cx, $cz);
		$lx = $x & 0xf;
		$lz = $z & 0xf;
		$xzOff = ($lx << 5) + ($lz << 9);
		for($Y = 7; $Y >= 0; --$Y){
			$mini = $pmf->chunks[$idx][$Y] ?? false;
			if($mini === false) continue;
			for($ly = 15; $ly >= 0; --$ly){
				if(ord($mini[$ly + $xzOff]) !== 0){
					return ($Y << 4) + $ly + 1;
				}
			}
		}
		return 0;
	}

	private function getGroundHeightAt($x, $z){
		$pmf = $this->level->level;
		$cx = $x >> 4;
		$cz = $z >> 4;
		if(!$pmf->isChunkLoaded($cx, $cz)){
			$pmf->loadChunkTerrainOnly($cx, $cz);
		}
		$idx = $pmf->getIndex($cx, $cz);
		$lx = $x & 0xf;
		$lz = $z & 0xf;
		$xzOff = ($lx << 5) + ($lz << 9);
		for($Y = 7; $Y >= 0; --$Y){
			$mini = $pmf->chunks[$idx][$Y] ?? false;
			if($mini === false) continue;
			for($ly = 15; $ly >= 0; --$ly){
				$id = ord($mini[$ly + $xzOff]);
				if($id === 0 || $id === LEAVES || $id === WOOD || $id === VINE || $id === TALL_GRASS || $id === DOUBLE_PLANT || $id === SNOW_LAYER || $id === DEAD_BUSH || $id === DANDELION || $id === ROSE || $id === BROWN_MUSHROOM || $id === RED_MUSHROOM || $id === SWEET_BERRY_BUSH){
					continue;
				}
				return ($Y << 4) + $ly + 1;
			}
		}
		return 0;
	}

	private function getTopSolidY($x, $z){
		$pmf = $this->level->level;
		for($y = 127; $y >= 1; --$y){
			$id = $pmf->getBlockIDLoaded($x, $y, $z);
			if($id !== 0 && StaticBlock::getIsSolid($id) && $id !== LEAVES && $id !== VINE){
				return $y + 1;
			}
		}
		return 0;
	}

	private function seagrassHash($seed, $x, $z){
		$h = (($x * 374761393) + ($z * 668265263) + ($seed * 1442695041)) & 0xffffffff;
		$h = (($h ^ ($h >> 13)) * 1274126177) & 0xffffffff;
		$h = ($h ^ ($h >> 16)) & 0xffff;
		return $h / 65535.0;
	}

	private function seagrassSmoothNoise($seed, $x, $z){
		$ix = (int) floor($x);
		$iz = (int) floor($z);
		$fx = $x - $ix;
		$fz = $z - $iz;
		$u = $fx * $fx * (3.0 - 2.0 * $fx);
		$v = $fz * $fz * (3.0 - 2.0 * $fz);
		$a = $this->seagrassHash($seed, $ix, $iz);
		$b = $this->seagrassHash($seed, $ix + 1, $iz);
		$c = $this->seagrassHash($seed, $ix, $iz + 1);
		$d = $this->seagrassHash($seed, $ix + 1, $iz + 1);
		return ($a + ($b - $a) * $u) * (1.0 - $v) + ($c + ($d - $c) * $u) * $v;
	}

	public function populateChunk($chunkX, $chunkZ){
		$chunkX = (int) $chunkX;
		$chunkZ = (int) $chunkZ;
		$chunkXStart = $chunkX << 4;
		$chunkZStart = $chunkZ << 4;
		$pmf = $this->level->level;

		$biomeAtChunk = $this->getBiomeAt($chunkXStart + 16, $chunkZStart + 16);
		$rand = new MTRandom($this->seed);
		$k1 = (int) (((int) ($rand->nextInt() / 2)) * 2 + 1);
		$k2 = (int) (((int) ($rand->nextInt() / 2)) * 2 + 1);
		$rand->setSeed((($chunkX * $k1 + $chunkZ * $k2) ^ $this->seed) & 0xffffffff);

		for($i = 0; $i < 6; ++$i){
			ClayFeature::place($this->level, $rand, $chunkXStart + $rand->nextInt(16), $rand->nextInt(128), $chunkZStart + $rand->nextInt(16));
		}
		for($i = 0; $i < 12; ++$i){
			OreFeature::place($this->level, $rand, $chunkXStart + $rand->nextInt(16), $rand->nextInt(128), $chunkZStart + $rand->nextInt(16), DIRT, 32);
		}
		for($i = 0; $i < 6; ++$i){
			OreFeature::place($this->level, $rand, $chunkXStart + $rand->nextInt(16), $rand->nextInt(128), $chunkZStart + $rand->nextInt(16), GRAVEL, 32);
		}
		for($i = 0; $i < 12; ++$i){
			OreFeature::place($this->level, $rand, $chunkXStart + $rand->nextInt(16), $rand->nextInt(128), $chunkZStart + $rand->nextInt(16), COAL_ORE, 16);
		}
		for($i = 0; $i < 12; ++$i){
			OreFeature::place($this->level, $rand, $chunkXStart + $rand->nextInt(16), $rand->nextInt(64), $chunkZStart + $rand->nextInt(16), IRON_ORE, 8);
		}
		for($i = 0; $i < 10; ++$i){
			OreFeature::place($this->level, $rand, $chunkXStart + $rand->nextInt(16), $rand->nextInt(96), $chunkZStart + $rand->nextInt(16), COPPER_ORE, 8);
		}
		for($i = 0; $i < 2; ++$i){
			OreFeature::place($this->level, $rand, $chunkXStart + $rand->nextInt(16), $rand->nextInt(32), $chunkZStart + $rand->nextInt(16), GOLD_ORE, 8);
		}
		for($i = 0; $i < 5; ++$i){
			OreFeature::place($this->level, $rand, $chunkXStart + $rand->nextInt(16), $rand->nextInt(16), $chunkZStart + $rand->nextInt(16), REDSTONE_ORE, 7);
		}
		if($rand->nextInt(2) === 0){
			OreFeature::place($this->level, $rand, $chunkXStart + $rand->nextInt(16), $rand->nextInt(16), $chunkZStart + $rand->nextInt(16), DIAMOND_ORE, 7);
		}
		if($rand->nextInt(2) === 0){
			OreFeature::place($this->level, $rand, $chunkXStart + $rand->nextInt(16), $rand->nextInt(16) + $rand->nextInt(16), $chunkZStart + $rand->nextInt(16), LAPIS_ORE, 6);
		}
		for($i = 0; $i < 8; ++$i){
			OreFeature::place($this->level, $rand, $chunkXStart + $rand->nextInt(16), 4 + $rand->nextInt(68), $chunkZStart + $rand->nextInt(16), GLOWSTONE_ORE, 8);
		}

		$v = $this->treeNoise->getValue($chunkXStart * 0.5, $chunkZStart * 0.5);
		$baseTrees = (int) ((($rand->nextFloat() * 4.0) + ($v * 0.125) + 4.0) / 3.0);
		$amountOfTrees = ($rand->nextInt(10) === 0) ? 1 : 0;
		if($biomeAtChunk === Biome::$forest || $biomeAtChunk === Biome::$rainForest){
			$amountOfTrees += $baseTrees + 2;
		}elseif($biomeAtChunk === Biome::$birchForest){
			$amountOfTrees += $baseTrees + 3;
		}elseif($biomeAtChunk === Biome::$jungle || $biomeAtChunk === Biome::$equatorialRainforest){
			$amountOfTrees += $baseTrees + 5;
		}elseif($biomeAtChunk === Biome::$seasonalForest){
			$amountOfTrees += $baseTrees + 1;
		}elseif($biomeAtChunk === Biome::$swampLand){
			$amountOfTrees += $baseTrees + 2;
		}elseif($biomeAtChunk === Biome::$taiga){
			$amountOfTrees += $baseTrees + 1;
		}elseif($biomeAtChunk === Biome::$desert || $biomeAtChunk === Biome::$tundra || $biomeAtChunk === Biome::$plains || $biomeAtChunk === Biome::$icePeaks || $biomeAtChunk === Biome::$iceDesert){
			$amountOfTrees -= 20;
		}
		if($biomeAtChunk !== Biome::$desert && $biomeAtChunk !== Biome::$tundra && $biomeAtChunk !== Biome::$plains && $biomeAtChunk !== Biome::$icePeaks && $biomeAtChunk !== Biome::$iceDesert && $biomeAtChunk !== Biome::$mushroom){
			$amountOfTrees += 2;
		}

		if($amountOfTrees < 0) $amountOfTrees = 0;
		if($amountOfTrees > 5) $amountOfTrees = 5;
		for($t = 0; $t < $amountOfTrees; ++$t){
			$xx = $chunkXStart + $rand->nextInt(16) + 8;
			$zz = $chunkZStart + $rand->nextInt(16) + 8;
			$hm = $this->getGroundHeightAt($xx, $zz);
			$this->placeBiomeTree($biomeAtChunk, $rand, $xx, $hm, $zz);
		}

		if($biomeAtChunk === Biome::$jungle || $biomeAtChunk === Biome::$rainForest){
			for($jb = 0; $jb < 3; ++$jb){
				$bx = $chunkXStart + $rand->nextInt(16) + 8;
				$bz = $chunkZStart + $rand->nextInt(16) + 8;
				$by = $this->getGroundHeightAt($bx, $bz);
				$this->placeJungleBush($rand, $bx, $by, $bz);
			}
		}

		if($biomeAtChunk === Biome::$plains && $rand->nextInt(4) === 0){
			$gx = $chunkXStart + $rand->nextInt(16) + 8;
			$gz = $chunkZStart + $rand->nextInt(16) + 8;
			$cnt = 2 + $rand->nextInt(4);
			for($t = 0; $t < $cnt; ++$t){
				$tx = $gx + $rand->nextInt(9) - 4;
				$tz = $gz + $rand->nextInt(9) - 4;
				$thm = $this->getGroundHeightAt($tx, $tz);
				if($thm > 0 && $pmf->getBlockID($tx, $thm - 1, $tz) === GRASS){
					$this->placeSimpleTree($rand, $tx, $thm, $tz, 0);
				}
			}
		}

		if($biomeAtChunk === Biome::$birchForest && $rand->nextInt(5) === 0){
			$xx = $chunkXStart + $rand->nextInt(16) + 8;
			$zz = $chunkZStart + $rand->nextInt(16) + 8;
			$hm = $this->getHeightmapAt($xx, $zz);
			$len = 3 + $rand->nextInt(3);
			$dx = ($rand->nextInt(2) === 0) ? 1 : 0;
			$dz = 1 - $dx;
			$meta = ($dx === 1) ? 6 : 10;
			$ok = true;
			for($i = 0; $i < $len; ++$i){
				$tx = $xx + $i * $dx;
				$tz = $zz + $i * $dz;
				if($this->getHeightmapAt($tx, $tz) !== $hm || $pmf->getBlockID($tx, $hm, $tz) !== AIR){
					$ok = false;
					break;
				}
				$g = $pmf->getBlockID($tx, $hm - 1, $tz);
				if($g !== GRASS && $g !== DIRT){
					$ok = false;
					break;
				}
			}
			if($ok){
				for($i = 0; $i < $len; ++$i){
					$pmf->setBlockRawFast($xx + $i * $dx, $hm, $zz + $i * $dz, WOOD, $meta);
				}
				if($rand->nextInt(2) === 0){
					$mi = $rand->nextInt($len);
					$mx = $xx + $mi * $dx;
					$mz = $zz + $mi * $dz;
					if($pmf->getBlockID($mx, $hm + 1, $mz) === AIR){
						$pmf->setBlockRawFast($mx, $hm + 1, $mz, $rand->nextInt(2) === 0 ? BROWN_MUSHROOM : RED_MUSHROOM, 0);
					}
				}
			}
		}

		if($biomeAtChunk === Biome::$jungle || $biomeAtChunk === Biome::$rainForest){
			if($rand->nextInt(2) === 0){
				$mpCnt = 1 + $rand->nextInt(2);
				for($mp = 0; $mp < $mpCnt; ++$mp){
					$mx = $chunkXStart + $rand->nextInt(16) + 8;
					$mz = $chunkZStart + $rand->nextInt(16) + 8;
					$my = $this->getHeightmapAt($mx, $mz);
					for($k = 0; $k < 6; ++$k){
						$px = $mx + $rand->nextInt(7) - 3;
						$pz = $mz + $rand->nextInt(7) - 3;
						$py = $this->getHeightmapAt($px, $pz);
						if($py > 1 && $py < 126 && $pmf->getBlockID($px, $py, $pz) === AIR && $pmf->getBlockID($px, $py - 1, $pz) === GRASS){
							$pmf->setBlockRawFast($px, $py, $pz, MELON_BLOCK, 0);
						}
					}
				}
			}
			for($vIdx = 0; $vIdx < 8; ++$vIdx){
				$vx = $chunkXStart + $rand->nextInt(16) + 8;
				$vz = $chunkZStart + $rand->nextInt(16) + 8;
				$vy = 64 + $rand->nextInt(40);
				if($pmf->getBlockID($vx, $vy, $vz) === AIR){
					$this->tryPlaceVine($vx, $vy, $vz);
				}
			}
		}

		if($biomeAtChunk === Biome::$swampLand || $biomeAtChunk === Biome::$equatorialRainforest){
			$lilyCnt = ($biomeAtChunk === Biome::$equatorialRainforest) ? 8 : 4;
			for($i = 0; $i < $lilyCnt; ++$i){
				$wx = $chunkXStart + $rand->nextInt(16) + 8;
				$wz = $chunkZStart + $rand->nextInt(16) + 8;
				$wy = $this->getHeightmapAt($wx, $wz);
				if($wy > 60 && $wy < 70 && $pmf->getBlockID($wx, $wy, $wz) === AIR){
					$below = $pmf->getBlockID($wx, $wy - 1, $wz);
					if($below === STILL_WATER || $below === WATER){
						$pmf->setBlockRawFast($wx, $wy, $wz, WATER_LILY, 0);
					}
				}
			}
			if($biomeAtChunk === Biome::$swampLand && $rand->nextInt(6) === 0){
				$px = $chunkXStart + $rand->nextInt(16) + 8;
				$pz = $chunkZStart + $rand->nextInt(16) + 8;
				$pCnt = 1 + $rand->nextInt(4);
				for($p = 0; $p < $pCnt; ++$p){
					$spx = $px + $rand->nextInt(7) - 3;
					$spz = $pz + $rand->nextInt(7) - 3;
					$spy = $this->getHeightmapAt($spx, $spz);
					if($spy > 1 && $spy < 126 && $pmf->getBlockID($spx, $spy, $spz) === AIR && $pmf->getBlockID($spx, $spy - 1, $spz) === GRASS){
						$pmf->setBlockRawFast($spx, $spy, $spz, PUMPKIN, $rand->nextInt(4));
					}
				}
			}
		}

		if($biomeAtChunk === Biome::$taiga && $rand->nextInt(4) === 0){
			$bx = $chunkXStart + $rand->nextInt(16) + 8;
			$bz = $chunkZStart + $rand->nextInt(16) + 8;
			$sy = $this->getTopSolidY($bx, $bz) - 1;
			if($sy >= 68 && $sy < 124){
				$g = $pmf->getBlockID($bx, $sy, $bz);
				if($g === GRASS || $g === DIRT || $g === STONE){
					$offsets = [[0, 0, 0], [0, -1, 0], [1, 0, 0], [0, 0, 1], [-1, 0, 0], [0, 0, -1]];
					$target = 4 + $rand->nextInt(2);
					for($o = 0; $o < $target; ++$o){
						$pmf->setBlockRawFast($bx + $offsets[$o][0], $sy + $offsets[$o][1], $bz + $offsets[$o][2], MOSS_STONE, 0);
					}
				}
			}
		}

		if($biomeAtChunk === Biome::$taiga || $biomeAtChunk === Biome::$tundra || $biomeAtChunk === Biome::$icePeaks){
			if($rand->nextInt(5) === 0){
				$bx = $chunkXStart + $rand->nextInt(16) + 8;
				$bz = $chunkZStart + $rand->nextInt(16) + 8;
				for($l = 0; $l < 8; ++$l){
					$px = $bx + $rand->nextInt(7) - $rand->nextInt(7);
					$pz = $bz + $rand->nextInt(7) - $rand->nextInt(7);
					$py = $this->getHeightmapAt($px, $pz);
					if($py > 1 && $py < 126 && ($pmf->getBlockID($px, $py, $pz) === AIR || $pmf->getBlockID($px, $py, $pz) === SNOW_LAYER)){
						$below = $pmf->getBlockID($px, $py - 1, $pz);
						if($below === GRASS || $below === DIRT){
							$pmf->setBlockRawFast($px, $py, $pz, SWEET_BERRY_BUSH, 1 + $rand->nextInt(3));
						}
					}
				}
			}
		}

		if($biomeAtChunk !== Biome::$desert && $biomeAtChunk !== Biome::$iceDesert && $biomeAtChunk !== Biome::$icePeaks && $biomeAtChunk !== Biome::$mushroom){
			$grassAttempts = ($biomeAtChunk === Biome::$jungle || $biomeAtChunk === Biome::$rainForest || $biomeAtChunk === Biome::$equatorialRainforest) ? 16 : 8;
			for($g = 0; $g < $grassAttempts; ++$g){
				$gx = $chunkXStart + $rand->nextInt(16) + 8;
				$gz = $chunkZStart + $rand->nextInt(16) + 8;
				$gy = $this->getTopSolidY($gx, $gz);
				if($gy > 1 && $gy < 125 && $pmf->getBlockID($gx, $gy, $gz) === AIR){
					$below = $pmf->getBlockID($gx, $gy - 1, $gz);
					if($below === GRASS || $below === DIRT){
						$meta = ($biomeAtChunk === Biome::$taiga || $biomeAtChunk === Biome::$jungle || $biomeAtChunk === Biome::$equatorialRainforest) && $rand->nextInt(3) === 0 ? 2 : 1;
						$pmf->setBlockRawFast($gx, $gy, $gz, TALL_GRASS, $meta);
					}
				}
			}
			if($rand->nextInt(4) === 0){
				$fx = $chunkXStart + $rand->nextInt(16) + 8;
				$fz = $chunkZStart + $rand->nextInt(16) + 8;
				$fy = $this->getHeightmapAt($fx, $fz);
				$this->placeDoublePlant($fx, $fy, $fz, $rand->nextInt(2));
			}
			$isWarm = ($biomeAtChunk === Biome::$plains || $biomeAtChunk === Biome::$forest || $biomeAtChunk === Biome::$birchForest || $biomeAtChunk === Biome::$seasonalForest || $biomeAtChunk === Biome::$savanna);
			if($isWarm){
				$bigChance = ($biomeAtChunk === Biome::$plains) ? 6 : 14;
				if($rand->nextInt($bigChance) === 0){
					$fx = $chunkXStart + $rand->nextInt(16) + 8;
					$fz = $chunkZStart + $rand->nextInt(16) + 8;
					$fy = $this->getHeightmapAt($fx, $fz);
					$this->placeDoublePlant($fx, $fy, $fz, ($rand->nextInt(2) === 0) ? 2 : 3);
				}
				$smallChance = ($biomeAtChunk === Biome::$plains) ? 2 : 4;
				if($rand->nextInt($smallChance) === 0){
					$flowers = [DANDELION, ROSE, FLOWER_ROSE, FLOWER_PAEONIA, FLOWER_DAISY, FLOWER_HOUSTONIA, FLOWER_ORCHID, FLOWER_ALLIUM];
					$fl = $flowers[$rand->nextInt(8)];
					$fx = $chunkXStart + $rand->nextInt(16) + 8;
					$fz = $chunkZStart + $rand->nextInt(16) + 8;
					$cnt = 1 + $rand->nextInt(3);
					for($c = 0; $c < $cnt; ++$c){
						$sfx = $fx + $rand->nextInt(3) - 1;
						$sfz = $fz + $rand->nextInt(3) - 1;
						$sfy = $this->getHeightmapAt($sfx, $sfz);
						if($sfy > 1 && $sfy < 126 && $pmf->getBlockID($sfx, $sfy, $sfz) === AIR && $pmf->getBlockID($sfx, $sfy - 1, $sfz) === GRASS){
							$pmf->setBlockRawFast($sfx, $sfy, $sfz, $fl, 0);
						}
					}
				}
			}
		}

		if($biomeAtChunk === Biome::$mushroom){
			$hmCnt = 2 + $rand->nextInt(3);
			for($h = 0; $h < $hmCnt; ++$h){
				$hx = $chunkXStart + $rand->nextInt(16) + 8;
				$hz = $chunkZStart + $rand->nextInt(16) + 8;
				$hy = $this->getHeightmapAt($hx, $hz);
				$this->placeHugeMushroom($rand, $hx, $hy, $hz, $rand->nextInt(2));
			}
			for($sm = 0; $sm < 16; ++$sm){
				$mx = $chunkXStart + $rand->nextInt(16) + 8;
				$mz = $chunkZStart + $rand->nextInt(16) + 8;
				$my = $this->getHeightmapAt($mx, $mz);
				if($my > 1 && $my < 126 && $pmf->getBlockID($mx, $my, $mz) === AIR){
					$g = $pmf->getBlockID($mx, $my - 1, $mz);
					if($g === MYCELIUM || $g === DIRT || $g === GRASS){
						$pmf->setBlockRawFast($mx, $my, $mz, $rand->nextInt(2) === 0 ? BROWN_MUSHROOM : RED_MUSHROOM, 0);
					}
				}
			}
		}

		$reedsCnt = ($biomeAtChunk === Biome::$desert || $biomeAtChunk === Biome::$iceDesert) ? 20 : (($biomeAtChunk === Biome::$swampLand || $biomeAtChunk === Biome::$equatorialRainforest) ? 16 : 8);
		for($r = 0; $r < $reedsCnt; ++$r){
			$rx = $chunkXStart + $rand->nextInt(16) + 8;
			$rz = $chunkZStart + $rand->nextInt(16) + 8;
			$ry = $this->getHeightmapAt($rx, $rz);
			if($ry > 62 && $ry < 67 && $pmf->getBlockID($rx, $ry, $rz) === AIR){
				$below = $pmf->getBlockID($rx, $ry - 1, $rz);
				if($below === GRASS || $below === DIRT || $below === SAND){
					$hasW = ($pmf->getBlockID($rx + 1, $ry - 1, $rz) === STILL_WATER || $pmf->getBlockID($rx - 1, $ry - 1, $rz) === STILL_WATER || $pmf->getBlockID($rx, $ry - 1, $rz + 1) === STILL_WATER || $pmf->getBlockID($rx, $ry - 1, $rz - 1) === STILL_WATER);
					if($hasW){
						$h = 1 + $rand->nextInt($rand->nextInt(3) + 1);
						for($rh = 0; $rh < $h && $ry + $rh < 127; ++$rh){
							if($pmf->getBlockID($rx, $ry + $rh, $rz) === AIR){
								$pmf->setBlockRawFast($rx, $ry + $rh, $rz, SUGARCANE_BLOCK, 0);
							}
						}
					}
				}
			}
		}

		if($biomeAtChunk === Biome::$desert){
			for($c = 0; $c < 10; ++$c){
				$cx = $chunkXStart + $rand->nextInt(16) + 8;
				$cz = $chunkZStart + $rand->nextInt(16) + 8;
				$cy = $this->getHeightmapAt($cx, $cz);
				if($cy > 62 && $cy < 120 && $pmf->getBlockID($cx, $cy, $cz) === AIR && $pmf->getBlockID($cx, $cy - 1, $cz) === SAND){
					if($pmf->getBlockID($cx + 1, $cy, $cz) === AIR && $pmf->getBlockID($cx - 1, $cy, $cz) === AIR && $pmf->getBlockID($cx, $cy, $cz + 1) === AIR && $pmf->getBlockID($cx, $cy, $cz - 1) === AIR){
						$ch = 1 + $rand->nextInt($rand->nextInt(3) + 1);
						for($k = 0; $k < $ch; ++$k){
							$pmf->setBlockRawFast($cx, $cy + $k, $cz, CACTUS, 0);
						}
					}
				}
			}
			for($db = 0; $db < 6; ++$db){
				$dx = $chunkXStart + $rand->nextInt(16) + 8;
				$dz = $chunkZStart + $rand->nextInt(16) + 8;
				$dy = $this->getHeightmapAt($dx, $dz);
				if($dy > 62 && $dy < 126 && $pmf->getBlockID($dx, $dy, $dz) === AIR && $pmf->getBlockID($dx, $dy - 1, $dz) === SAND){
					$pmf->setBlockRawFast($dx, $dy, $dz, DEAD_BUSH, 0);
				}
			}
		}

		$this->populateSeagrass($chunkXStart, $chunkZStart, $rand);
		$this->populateStructures($chunkX, $chunkZ, $chunkXStart, $chunkZStart, $biomeAtChunk, $rand);
		$this->populateSnowAndIce($chunkXStart, $chunkZStart);
	}

	private function populateSeagrass($chunkXStart, $chunkZStart, MTRandom $rand){
		$pmf = $this->level->level;
		$seed = $this->seed;
		for($ox = 8; $ox < 24; $ox += 2){
			for($oz = 8; $oz < 24; $oz += 2){
				$sx = $chunkXStart + $ox;
				$sz = $chunkZStart + $oz;
				$localBiome = $this->getBiomeAt($sx, $sz);
				if($localBiome === Biome::$mushroom || $localBiome === Biome::$taiga || $localBiome === Biome::$tundra || $localBiome === Biome::$icePeaks || $localBiome === Biome::$iceDesert){
					continue;
				}
				$macro = $this->seagrassSmoothNoise($seed ^ 0x4A1B2C3D, $sx / 18.0, $sz / 18.0);
				$detail = $this->seagrassSmoothNoise($seed ^ 0x1F2E3D4C, $sx / 5.5, $sz / 5.5);
				$density = $macro * 0.65 + $detail * 0.35;
				if($localBiome === Biome::$swampLand || $localBiome === Biome::$equatorialRainforest){
					$density += 0.08;
				}
				if($density < 0.44) continue;
				$meadow = min(1.0, ($density - 0.44) / 0.56);

				for($sy = 63; $sy >= 36; --$sy){
					$cur = $pmf->getBlockIDLoaded($sx, $sy, $sz);
					if($cur === STILL_WATER || $cur === WATER){
						$below = $pmf->getBlockIDLoaded($sx, $sy - 1, $sz);
						if($below === DIRT || $below === SAND || $below === GRAVEL || $below === CLAY_BLOCK || $below === GRASS){
							$waterDepth = 64 - $sy;
							$chance = (int) ((0.30 + $meadow * 0.50) * 100);
							if($rand->nextInt(100) < $chance){
								if($waterDepth >= 2 && $rand->nextInt(100) < 35 && $pmf->getBlockIDLoaded($sx, $sy + 1, $sz) === STILL_WATER){
									$pmf->setBlockRawFast($sx, $sy, $sz, SEAGRASS, 1);
									$pmf->setBlockRawFast($sx, $sy + 1, $sz, SEAGRASS, 2);
								}else{
									$pmf->setBlockRawFast($sx, $sy, $sz, SEAGRASS, 0);
								}
							}
							break;
						}
					}
				}
			}
		}
	}

	private function populateSnowAndIce($chunkXStart, $chunkZStart){
		$pmf = $this->level->level;
		for($dx = 0; $dx < 16; ++$dx){
			for($dz = 0; $dz < 16; ++$dz){
				$wx = $chunkXStart + $dx + 8;
				$wz = $chunkZStart + $dz + 8;
				$localBiome = $this->getBiomeAt($wx, $wz);
				if($localBiome !== Biome::$tundra && $localBiome !== Biome::$icePeaks && $localBiome !== Biome::$taiga && $localBiome !== Biome::$iceDesert){
					continue;
				}
				$freeze = ($localBiome === Biome::$tundra || $localBiome === Biome::$icePeaks || $localBiome === Biome::$iceDesert);
				$froze = false;
				$top = $this->getHeightmapAt($wx, $wz);
				if($freeze){
					for($y = min(127, $top); $y >= 60; --$y){
						$t = $pmf->getBlockIDLoaded($wx, $y, $wz);
						if($t === AIR || $t === SNOW_LAYER || $t === TALL_GRASS) continue;
						if($t === STILL_WATER || $t === WATER){
							$pmf->setBlockRawFast($wx, $y, $wz, ICE, 0);
							$froze = true;
							break;
						}
						if($t === LEAVES) continue;
						if($t === ICE) $froze = true;
						break;
					}
				}
				if(!$froze){
					$ty = $this->getTopSolidY($wx, $wz);
					if($ty > 1 && $ty < 127 && $pmf->getBlockIDLoaded($wx, $ty, $wz) === AIR){
						$below = $pmf->getBlockIDLoaded($wx, $ty - 1, $wz);
						if($below !== ICE && $below !== STILL_WATER && $below !== WATER && StaticBlock::getIsSolid($below)){
							$pmf->setBlockRawFast($wx, $ty, $wz, SNOW_LAYER, 0);
						}
					}
				}
			}
		}
	}

	private function canReplaceWithLeaves($id){
		return $id === AIR || $id === LEAVES || $id === VINE || $id === SNOW_LAYER || $id === TALL_GRASS || $id === DOUBLE_PLANT;
	}

	private function placeBiomeTree(Biome $biome, MTRandom $rand, $x, $y, $z){
		if($y < 60 || $y > 110) return;
		if($biome === Biome::$birchForest){
			$this->placeSimpleTree($rand, $x, $y, $z, 2);
		}elseif($biome === Biome::$taiga){
			if($rand->nextInt(3) === 0){
				Feature::$PINE_TREE->place($this->level, $rand, $x, $y, $z);
			}else{
				Feature::$SPRUCE_TREE->place($this->level, $rand, $x, $y, $z);
			}
		}elseif($biome === Biome::$equatorialRainforest){
			if($rand->nextInt(2) === 0){
				$this->placeEquatorialTree($rand, $x, $y, $z);
			}elseif($rand->nextInt(3) === 0){
				$this->placeMegaJungleTree($rand, $x, $y, $z);
			}else{
				$this->placeSimpleTree($rand, $x, $y, $z, 3);
			}
		}elseif($biome === Biome::$jungle || $biome === Biome::$rainForest){
			$r = $rand->nextInt(10);
			if($r < 3){
				$this->placeMegaJungleTree($rand, $x, $y, $z);
			}elseif($r < 5){
				$this->placeJungleBush($rand, $x, $y, $z);
			}else{
				$this->placeSimpleTree($rand, $x, $y, $z, 3);
			}
		}elseif($biome === Biome::$swampLand){
			$this->placeSwampTree($rand, $x, $y, $z);
		}elseif($biome === Biome::$forest){
			$this->placeSimpleTree($rand, $x, $y, $z, ($rand->nextInt(5) === 0) ? 2 : 0);
		}elseif($biome === Biome::$mushroom){
			$this->placeHugeMushroom($rand, $x, $y, $z, $rand->nextInt(2));
		}else{
			$this->placeSimpleTree($rand, $x, $y, $z, 0);
		}
	}

	private function placeSimpleTree(MTRandom $rand, $x, $y, $z, $type){
		$pmf = $this->level->level;
		if($y < 63 || $y > 116) return;
		$ground = $pmf->getBlockID($x, $y - 1, $z);
		if($ground !== GRASS && $ground !== DIRT) return;
		$h = ($type === 3) ? (5 + $rand->nextInt(7)) : (4 + $rand->nextInt(3));
		if($y + $h + 2 > 127) return;
		for($cy = $y; $cy <= $y + $h + 1; ++$cy){
			$rad = ($cy === $y) ? 0 : (($cy >= $y + $h - 1) ? 2 : 1);
			for($cx = $x - $rad; $cx <= $x + $rad; ++$cx){
				for($cz = $z - $rad; $cz <= $z + $rad; ++$cz){
					$id = $pmf->getBlockID($cx, $cy, $cz);
					if($id !== AIR && $id !== LEAVES && $id !== VINE && $id !== SNOW_LAYER && $id !== TALL_GRASS){
						return;
					}
				}
			}
		}
		$pmf->setBlockRawFast($x, $y - 1, $z, DIRT, 0);
		for($ly = $y + $h - 3; $ly <= $y + $h; ++$ly){
			$dy = $ly - ($y + $h);
			$rad = (int) (1 - ($dy / 2));
			for($lx = $x - $rad; $lx <= $x + $rad; ++$lx){
				for($lz = $z - $rad; $lz <= $z + $rad; ++$lz){
					if(abs($lx - $x) === $rad && abs($lz - $z) === $rad && ($dy === 0 || $rand->nextInt(2) === 0)) continue;
					$cur = $pmf->getBlockID($lx, $ly, $lz);
					if($this->canReplaceWithLeaves($cur)){
						$pmf->setBlockRawFast($lx, $ly, $lz, LEAVES, $type);
					}
				}
			}
		}
		for($ty = 0; $ty < $h; ++$ty){
			$cur = $pmf->getBlockID($x, $y + $ty, $z);
			if($this->canReplaceWithLeaves($cur)){
				$pmf->setBlockRawFast($x, $y + $ty, $z, WOOD, $type);
			}
		}
		if($type === 3){
			for($ly = $y + $h - 3; $ly <= $y + $h; ++$ly){
				$dy = $ly - ($y + $h);
				$rad = (int) (2 - ($dy / 2));
				for($lx = $x - $rad; $lx <= $x + $rad; ++$lx){
					for($lz = $z - $rad; $lz <= $z + $rad; ++$lz){
						if($pmf->getBlockID($lx, $ly, $lz) === LEAVES){
							if($rand->nextInt(4) === 0 && $pmf->getBlockID($lx - 1, $ly, $lz) === AIR) $this->placeHangingVine($lx - 1, $ly, $lz, 8);
							if($rand->nextInt(4) === 0 && $pmf->getBlockID($lx + 1, $ly, $lz) === AIR) $this->placeHangingVine($lx + 1, $ly, $lz, 2);
							if($rand->nextInt(4) === 0 && $pmf->getBlockID($lx, $ly, $lz - 1) === AIR) $this->placeHangingVine($lx, $ly, $lz - 1, 1);
							if($rand->nextInt(4) === 0 && $pmf->getBlockID($lx, $ly, $lz + 1) === AIR) $this->placeHangingVine($lx, $ly, $lz + 1, 4);
						}
					}
				}
			}
		}
	}

	private function placeHangingVine($x, $y, $z, $meta){
		$pmf = $this->level->level;
		for($i = 0; $i < 4 && $y - $i > 1; ++$i){
			if($pmf->getBlockID($x, $y - $i, $z) !== AIR) break;
			$pmf->setBlockRawFast($x, $y - $i, $z, VINE, $meta);
		}
	}

	private function placeLeafDisc($cx, $cy, $cz, $rad, $leafMeta, MTRandom $rand, $fuzz = false){
		$pmf = $this->level->level;
		if($cy <= 1 || $cy >= 127) return;
		$r2 = $rad * $rad;
		for($dx = -$rad; $dx <= $rad; ++$dx){
			for($dz = -$rad; $dz <= $rad; ++$dz){
				$d2 = $dx * $dx + $dz * $dz;
				if($d2 > $r2) continue;
				if($fuzz && $d2 >= $r2 - 1 && $rand->nextInt(2) === 0) continue;
				$cur = $pmf->getBlockID($cx + $dx, $cy, $cz + $dz);
				if($this->canReplaceWithLeaves($cur)){
					$pmf->setBlockRawFast($cx + $dx, $cy, $cz + $dz, LEAVES, $leafMeta);
				}
			}
		}
	}

	private function placeMegaJungleTree(MTRandom $rand, $x, $y, $z){
		$pmf = $this->level->level;
		if($y < 63 || $y > 92) return;
		$h = 10 + $rand->nextInt(16);
		if($y + $h + 4 > 126) return;

		for($ox = 0; $ox <= 1; ++$ox){
			for($oz = 0; $oz <= 1; ++$oz){
				$g = $pmf->getBlockID($x + $ox, $y - 1, $z + $oz);
				if($g !== GRASS && $g !== DIRT){
					$g2 = $pmf->getBlockID($x + $ox, $y - 2, $z + $oz);
					if($g2 !== GRASS && $g2 !== DIRT) return;
				}
			}
		}

		for($cy = $y; $cy <= $y + $h + 1; ++$cy){
			$rad = ($cy === $y) ? 1 : 2;
			for($cx = $x - $rad; $cx <= $x + 1 + $rad; ++$cx){
				for($cz = $z - $rad; $cz <= $z + 1 + $rad; ++$cz){
					$id = $pmf->getBlockID($cx, $cy, $cz);
					if($id !== AIR && $id !== LEAVES && $id !== VINE && $id !== TALL_GRASS && $id !== DOUBLE_PLANT){
						return;
					}
				}
			}
		}

		for($ox = 0; $ox <= 1; ++$ox){
			for($oz = 0; $oz <= 1; ++$oz){
				$pmf->setBlockRawFast($x + $ox, $y - 1, $z + $oz, DIRT, 0);
				if($pmf->getBlockID($x + $ox, $y - 2, $z + $oz) === AIR){
					$pmf->setBlockRawFast($x + $ox, $y - 2, $z + $oz, DIRT, 0);
				}
			}
		}

		$this->placeLeafDisc($x, $y + $h, $z, 3, 3, $rand, true);
		$this->placeLeafDisc($x, $y + $h - 1, $z, 4, 3, $rand, false);
		$this->placeLeafDisc($x, $y + $h - 2, $z, 4, 3, $rand, true);
		$this->placeLeafDisc($x, $y + $h + 1, $z, 2, 3, $rand, false);

		for($by = $y + $h - 2 - $rand->nextInt(4); $by > $y + (int) ($h / 2); $by -= 2 + $rand->nextInt(4)){
			$angle = $rand->nextFloat() * 6.2831853;
			$bx = $x;
			$bz = $z;
			for($s = 0; $s < 5; ++$s){
				$bx = (int) ($x + 0.5 + cos($angle) * $s);
				$bz = (int) ($z + 0.5 + sin($angle) * $s);
				$pmf->setBlockRawFast($bx, $by - 3 + (int) ($s / 2), $bz, WOOD, 3);
			}
			$this->placeLeafDisc($bx, $by, $bz, 2, 3, $rand, true);
			$this->placeLeafDisc($bx, $by - 1, $bz, 3, 3, $rand, true);
		}

		for($ty = 0; $ty < $h; ++$ty){
			for($ox = 0; $ox <= 1; ++$ox){
				for($oz = 0; $oz <= 1; ++$oz){
					$pmf->setBlockRawFast($x + $ox, $y + $ty, $z + $oz, WOOD, 3);
				}
			}
			if($ty > 0 && $ty < $h - 1){
				if($rand->nextInt(3) === 0 && $pmf->getBlockID($x - 1, $y + $ty, $z) === AIR) $pmf->setBlockRawFast($x - 1, $y + $ty, $z, VINE, 2);
				if($rand->nextInt(3) === 0 && $pmf->getBlockID($x + 2, $y + $ty, $z + 1) === AIR) $pmf->setBlockRawFast($x + 2, $y + $ty, $z + 1, VINE, 8);
				if($rand->nextInt(3) === 0 && $pmf->getBlockID($x, $y + $ty, $z - 1) === AIR) $pmf->setBlockRawFast($x, $y + $ty, $z - 1, VINE, 4);
				if($rand->nextInt(3) === 0 && $pmf->getBlockID($x + 1, $y + $ty, $z + 2) === AIR) $pmf->setBlockRawFast($x + 1, $y + $ty, $z + 2, VINE, 1);
			}
		}
	}

	private function placeEquatorialTree(MTRandom $rand, $x, $y, $z){
		$pmf = $this->level->level;
		while($y > 58 && ($pmf->getBlockID($x, $y - 1, $z) === STILL_WATER || $pmf->getBlockID($x, $y - 1, $z) === WATER)){
			--$y;
		}
		if($y < 59 || $y > 92) return;
		$g = $pmf->getBlockID($x, $y - 1, $z);
		if($g !== GRASS && $g !== DIRT && $g !== CLAY_BLOCK && $g !== SAND) return;

		$h = 12 + $rand->nextInt(10);
		if($y + $h + 4 > 126) return;

		for($cy = $y + 1; $cy <= $y + $h; ++$cy){
			for($cx = $x - 1; $cx <= $x + 2; ++$cx){
				for($cz = $z - 1; $cz <= $z + 2; ++$cz){
					$id = $pmf->getBlockID($cx, $cy, $cz);
					if($id !== AIR && $id !== LEAVES && $id !== VINE && $id !== STILL_WATER && $id !== WATER && $id !== TALL_GRASS){
						return;
					}
				}
			}
		}

		for($ox = 0; $ox <= 1; ++$ox){
			for($oz = 0; $oz <= 1; ++$oz){
				for($ry = $y - 3; $ry <= $y; ++$ry){
					if($ry <= 1) continue;
					$cur = $pmf->getBlockID($x + $ox, $ry, $z + $oz);
					if($cur === AIR || $cur === STILL_WATER || $cur === WATER || $cur === GRASS || $cur === DIRT){
						$pmf->setBlockRawFast($x + $ox, $ry, $z + $oz, WOOD, 3);
					}
				}
				for($ty = 0; $ty < $h; ++$ty){
					$pmf->setBlockRawFast($x + $ox, $y + $ty, $z + $oz, WOOD, 3);
				}
			}
		}

		foreach([[-1, 0], [2, 0], [0, -1], [1, 2]] as $root){
			$rx = $x + $root[0];
			$rz = $z + $root[1];
			for($ry = $y + 1; $ry >= $y - 3; --$ry){
				if($ry <= 1) break;
				$cur = $pmf->getBlockID($rx, $ry, $rz);
				if($cur === AIR || $cur === STILL_WATER || $cur === WATER || $cur === TALL_GRASS){
					$pmf->setBlockRawFast($rx, $ry, $rz, WOOD, 3);
				}else{
					break;
				}
			}
		}

		$topY = $y + $h;
		$this->placeLeafDisc($x, $topY + 1, $z, 2, 3, $rand, false);
		$this->placeLeafDisc($x, $topY, $z, 4, 3, $rand, true);
		$this->placeLeafDisc($x, $topY - 1, $z, 5, 3, $rand, true);
		$this->placeLeafDisc($x, $topY - 2, $z, 4, 3, $rand, true);

		$branchCount = 3 + $rand->nextInt(3);
		for($b = 0; $b < $branchCount; ++$b){
			$ang = ($b * (6.2831853 / $branchCount)) + $rand->nextFloat() * 0.8;
			$by = $topY - 3 - $rand->nextInt(4);
			$blen = 3 + $rand->nextInt(3);
			$bx = $x;
			$bz = $z;
			for($s = 1; $s <= $blen; ++$s){
				$bx = (int) round($x + 0.5 + cos($ang) * $s);
				$bz = (int) round($z + 0.5 + sin($ang) * $s);
				$pmf->setBlockRawFast($bx, $by + (int) ($s / 2), $bz, WOOD, 3);
			}
			$this->placeLeafDisc($bx, $by + (int) ($blen / 2) + 1, $bz, 2, 3, $rand, false);
			$this->placeLeafDisc($bx, $by + (int) ($blen / 2), $bz, 3, 3, $rand, true);
		}

		for($lx = $x - 4; $lx <= $x + 5; ++$lx){
			for($lz = $z - 4; $lz <= $z + 5; ++$lz){
				if($pmf->getBlockID($lx, $topY - 2, $lz) === LEAVES && $rand->nextInt(5) === 0){
					$this->tryPlaceVine($lx, $topY - 3, $lz);
				}
			}
		}
	}

	private function placeJungleBush(MTRandom $rand, $x, $y, $z){
		$pmf = $this->level->level;
		if($y < 63 || $y > 120) return;
		$g = $pmf->getBlockID($x, $y - 1, $z);
		if($g !== GRASS && $g !== DIRT) return;
		$pmf->setBlockRawFast($x, $y, $z, WOOD, 3);
		for($ly = $y; $ly <= $y + 2; ++$ly){
			$dy = $ly - $y;
			$rad = 2 - $dy;
			for($lx = $x - $rad; $lx <= $x + $rad; ++$lx){
				for($lz = $z - $rad; $lz <= $z + $rad; ++$lz){
					if(abs($lx - $x) === $rad && abs($lz - $z) === $rad && $rand->nextInt(2) === 0) continue;
					$cur = $pmf->getBlockID($lx, $ly, $lz);
					if($this->canReplaceWithLeaves($cur)){
						$pmf->setBlockRawFast($lx, $ly, $lz, LEAVES, 0);
					}
				}
			}
		}
	}

	private function placeSwampTree(MTRandom $rand, $x, $y, $z){
		$pmf = $this->level->level;
		while($y > 59 && ($pmf->getBlockID($x, $y - 1, $z) === STILL_WATER || $pmf->getBlockID($x, $y - 1, $z) === WATER)){
			--$y;
		}
		if($y < 60 || $y > 110) return;
		$g = $pmf->getBlockID($x, $y - 1, $z);
		if($g !== GRASS && $g !== DIRT) return;
		$h = 5 + $rand->nextInt(4);
		if($y + $h + 2 > 126) return;
		for($cy = $y; $cy <= $y + $h + 1; ++$cy){
			$rad = ($cy === $y) ? 0 : (($cy >= $y + $h - 2) ? 2 : 1);
			for($cx = $x - $rad; $cx <= $x + $rad; ++$cx){
				for($cz = $z - $rad; $cz <= $z + $rad; ++$cz){
					$id = $pmf->getBlockID($cx, $cy, $cz);
					if($id !== AIR && $id !== LEAVES && $id !== STILL_WATER && $id !== WATER && $id !== VINE && $id !== TALL_GRASS){
						return;
					}
				}
			}
		}
		$pmf->setBlockRawFast($x, $y - 1, $z, DIRT, 0);
		for($ly = $y + $h - 3; $ly <= $y + $h; ++$ly){
			$rad = ($ly === $y + $h) ? 1 : 2;
			for($lx = $x - $rad; $lx <= $x + $rad; ++$lx){
				for($lz = $z - $rad; $lz <= $z + $rad; ++$lz){
					if(abs($lx - $x) === $rad && abs($lz - $z) === $rad && ($ly === $y + $h || $rand->nextInt(2) === 0)) continue;
					$cur = $pmf->getBlockID($lx, $ly, $lz);
					if($this->canReplaceWithLeaves($cur)){
						$pmf->setBlockRawFast($lx, $ly, $lz, LEAVES, 0);
					}
				}
			}
		}
		for($ty = 0; $ty < $h; ++$ty){
			$cur = $pmf->getBlockID($x, $y + $ty, $z);
			if($this->canReplaceWithLeaves($cur) || $cur === STILL_WATER || $cur === WATER){
				$pmf->setBlockRawFast($x, $y + $ty, $z, WOOD, 0);
			}
		}
		for($lx = $x - 2; $lx <= $x + 2; ++$lx){
			for($lz = $z - 2; $lz <= $z + 2; ++$lz){
				if($pmf->getBlockID($lx, $y + $h - 3, $lz) === LEAVES && $rand->nextInt(4) === 0){
					$this->tryPlaceVine($lx, $y + $h - 4, $lz);
				}
			}
		}
	}

	private function placeHugeMushroom(MTRandom $rand, $x, $y, $z, $type){
		$pmf = $this->level->level;
		if($y < 63 || $y > 116) return;
		$g = $pmf->getBlockID($x, $y - 1, $z);
		if($g !== MYCELIUM && $g !== GRASS && $g !== DIRT) return;
		$h = 4 + $rand->nextInt(3);
		if($y + $h + 2 > 126) return;
		$block = ($type === 0) ? BROWN_MUSHROOM_BLOCK : RED_MUSHROOM_BLOCK;
		for($cy = $y; $cy <= $y + $h + 1; ++$cy){
			$rad = ($cy <= $y + 3) ? 0 : 3;
			for($cx = $x - $rad; $cx <= $x + $rad; ++$cx){
				for($cz = $z - $rad; $cz <= $z + $rad; ++$cz){
					$id = $pmf->getBlockID($cx, $cy, $cz);
					if($id !== AIR && $id !== LEAVES && $id !== BROWN_MUSHROOM && $id !== RED_MUSHROOM){
						return;
					}
				}
			}
		}
		for($ty = 0; $ty < $h; ++$ty){
			$pmf->setBlockRawFast($x, $y + $ty, $z, $block, 10);
		}
		if($type === 0){
			for($lx = $x - 3; $lx <= $x + 3; ++$lx){
				for($lz = $z - 3; $lz <= $z + 3; ++$lz){
					$dx = $lx - $x;
					$dz = $lz - $z;
					if(abs($dx) === 3 && abs($dz) === 3) continue;
					$meta = 5;
					if($lx === $x - 3){
						$meta = ($lz === $z - 2) ? 1 : (($lz === $z + 2) ? 7 : 4);
					}elseif($lx === $x + 3){
						$meta = ($lz === $z - 2) ? 3 : (($lz === $z + 2) ? 9 : 6);
					}elseif($lz === $z - 3){
						$meta = ($lx === $x - 2) ? 1 : (($lx === $x + 2) ? 3 : 2);
					}elseif($lz === $z + 3){
						$meta = ($lx === $x - 2) ? 7 : (($lx === $x + 2) ? 9 : 8);
					}
					$pmf->setBlockRawFast($lx, $y + $h, $lz, $block, $meta);
				}
			}
		}else{
			for($ly = $y + $h - 3; $ly <= $y + $h; ++$ly){
				$rad = ($ly === $y + $h) ? 1 : 2;
				for($lx = $x - $rad; $lx <= $x + $rad; ++$lx){
					for($lz = $z - $rad; $lz <= $z + $rad; ++$lz){
						$dx = $lx - $x;
						$dz = $lz - $z;
						if($ly < $y + $h && abs($dx) < $rad && abs($dz) < $rad) continue;
						if(abs($dx) === 2 && abs($dz) === 2) continue;
						$meta = 5;
						if($ly < $y + $h){
							if($dx === -2){
								$meta = ($dz === -1) ? 1 : (($dz === 1) ? 7 : 4);
							}elseif($dx === 2){
								$meta = ($dz === -1) ? 3 : (($dz === 1) ? 9 : 6);
							}elseif($dz === -2){
								$meta = ($dx === -1) ? 1 : (($dx === 1) ? 3 : 2);
							}elseif($dz === 2){
								$meta = ($dx === -1) ? 7 : (($dx === 1) ? 9 : 8);
							}
						}else{
							if($dx === -1 && $dz === -1) $meta = 1;
							elseif($dx === 0 && $dz === -1) $meta = 2;
							elseif($dx === 1 && $dz === -1) $meta = 3;
							elseif($dx === -1 && $dz === 0) $meta = 4;
							elseif($dx === 1 && $dz === 0) $meta = 6;
							elseif($dx === -1 && $dz === 1) $meta = 7;
							elseif($dx === 0 && $dz === 1) $meta = 8;
							elseif($dx === 1 && $dz === 1) $meta = 9;
						}
						$pmf->setBlockRawFast($lx, $ly, $lz, $block, $meta);
					}
				}
			}
		}
	}

	private function placeDoublePlant($x, $y, $z, $subtype){
		$pmf = $this->level->level;
		if($y < 63 || $y > 124) return;
		if($pmf->getBlockID($x, $y, $z) === AIR && $pmf->getBlockID($x, $y + 1, $z) === AIR){
			$g = $pmf->getBlockID($x, $y - 1, $z);
			if($g === GRASS || $g === DIRT){
				$pmf->setBlockRawFast($x, $y, $z, DOUBLE_PLANT, $subtype & 0x07);
				$pmf->setBlockRawFast($x, $y + 1, $z, DOUBLE_PLANT, ($subtype & 0x07) | 0x08);
			}
		}
	}

	private function tryPlaceVine($x, $y, $z){
		$pmf = $this->level->level;
		$meta = 0;
		if(StaticBlock::getIsSolid($pmf->getBlockID($x, $y, $z - 1))) $meta |= 1;
		if(StaticBlock::getIsSolid($pmf->getBlockID($x + 1, $y, $z))) $meta |= 2;
		if(StaticBlock::getIsSolid($pmf->getBlockID($x, $y, $z + 1))) $meta |= 4;
		if(StaticBlock::getIsSolid($pmf->getBlockID($x - 1, $y, $z))) $meta |= 8;
		if($meta !== 0){
			for($dy = 0; $dy < 4 && $y - $dy > 1; ++$dy){
				if($pmf->getBlockID($x, $y - $dy, $z) !== AIR) break;
				$pmf->setBlockRawFast($x, $y - $dy, $z, VINE, $meta);
			}
		}
	}

	private function populateStructures($chunkX, $chunkZ, $chunkXStart, $chunkZStart, Biome $biome, MTRandom $rand){
		$vRX = (int) floor($chunkX / 24.0);
		$vRZ = (int) floor($chunkZ / 24.0);
		$vRand = new MTRandom((($vRX * 341873128) ^ ($vRZ * 132897987) ^ $this->seed) & 0xffffffff);
		if($chunkX === ($vRX * 24 + $vRand->nextInt(16)) && $chunkZ === ($vRZ * 24 + $vRand->nextInt(16))){
			if($biome === Biome::$plains || $biome === Biome::$desert || $biome === Biome::$taiga || $biome === Biome::$tundra || $biome === Biome::$icePeaks){
				$vx = $chunkXStart + 8;
				$vz = $chunkZStart + 8;
				$vy = $this->getGroundHeightAt($vx, $vz);
				if($vy <= 0) $vy = 65;
				NewAdditionsStructures::placeVillage($this->level, $rand, $vx, $vy, $vz, $biome);
			}
		}

		$tRX = (int) floor($chunkX / 20.0);
		$tRZ = (int) floor($chunkZ / 20.0);
		$tRand = new MTRandom((($tRX * 498721981) ^ ($tRZ * 987162534) ^ $this->seed ^ 0x5DEECE66) & 0xffffffff);
		if($chunkX === ($tRX * 20 + $tRand->nextInt(12)) && $chunkZ === ($tRZ * 20 + $tRand->nextInt(12)) && $biome === Biome::$desert){
			$tx = $chunkXStart + 4;
			$tz = $chunkZStart + 4;
			$ty = $this->getGroundHeightAt($tx + 10, $tz + 10);
			if($ty <= 0) $ty = 65;
			NewAdditionsStructures::placeDesertTemple($this->level, $rand, $tx, $ty, $tz);
		}

		$hRX = (int) floor($chunkX / 32.0);
		$hRZ = (int) floor($chunkZ / 32.0);
		$hRand = new MTRandom((($hRX * 341873128) ^ ($hRZ * 132897987) ^ $this->seed ^ 14357620) & 0xffffffff);
		if($chunkX === ($hRX * 32 + $hRand->nextInt(24)) && $chunkZ === ($hRZ * 32 + $hRand->nextInt(24)) && $biome === Biome::$swampLand){
			$hx = $chunkXStart + 4;
			$hz = $chunkZStart + 4;
			$hy = $this->getGroundHeightAt($hx + 3, $hz + 4);
			if($hy <= 0) $hy = 64;
			NewAdditionsStructures::placeSwampHut($this->level, $rand, $hx, $hy, $hz);
		}

		$iRX = (int) floor($chunkX / 32.0);
		$iRZ = (int) floor($chunkZ / 32.0);
		$iRand = new MTRandom((($iRX * 341873128) ^ ($iRZ * 132897987) ^ $this->seed ^ 14357618) & 0xffffffff);
		if($chunkX === ($iRX * 32 + $iRand->nextInt(24)) && $chunkZ === ($iRZ * 32 + $iRand->nextInt(24)) && ($biome === Biome::$tundra || $biome === Biome::$icePeaks || $biome === Biome::$taiga || $biome === Biome::$iceDesert)){
			$iglooOffsets = [[4, 4], [8, 8], [2, 8], [8, 2], [2, 2], [6, 6], [9, 4], [4, 9]];
			foreach($iglooOffsets as $off){
				$ix = $chunkXStart + $off[0];
				$iz = $chunkZStart + $off[1];
				$iy = $this->getGroundHeightAt($ix + 3, $iz + 3);
				if($iy <= 0) $iy = 64;
				if(NewAdditionsStructures::placeIgloo($this->level, $rand, $ix, $iy, $iz)){
					break;
				}
			}
		}

		$mRX = (int) floor($chunkX / 16.0);
		$mRZ = (int) floor($chunkZ / 16.0);
		$mRand = new MTRandom((($mRX * 265443576) ^ ($mRZ * 224682251) ^ $this->seed ^ 0x2F6E2B1) & 0xffffffff);
		if($chunkX === ($mRX * 16 + $mRand->nextInt(10)) && $chunkZ === ($mRZ * 16 + $mRand->nextInt(10)) && $mRand->nextInt(3) === 0){
			$mx = $chunkXStart + 8;
			$mz = $chunkZStart + 8;
			$my = 20 + $rand->nextInt(16);
			NewAdditionsStructures::placeMineshaft($this->level, $rand, $mx, $my, $mz);
		}
	}

	public function populateLevel(){
	}

	public function getSpawn(){
		$pmf = $this->level->level;
		for($r = 0; $r <= 128; $r += 4){
			$candidates = [[$r, 0], [-$r, 0], [0, $r], [0, -$r], [$r, $r], [-$r, -$r], [$r, -$r], [-$r, $r]];
			foreach($candidates as $c){
				$wx = $c[0];
				$wz = $c[1];
				$cx = $wx >> 4;
				$cz = $wz >> 4;
				if(!$pmf->isChunkLoaded($cx, $cz)){
					$pmf->loadChunkTerrainOnly($cx, $cz);
				}
				$h = $this->getHeightmapAt($wx, $wz);
				if($h >= 64 && $h <= 115){
					$ground = $pmf->getBlockIDLoaded($wx, $h - 1, $wz);
					if($ground !== STILL_WATER && $ground !== WATER && $ground !== STILL_LAVA && $ground !== LAVA && $ground !== AIR && $ground !== CACTUS){
						return new Vector3($wx + 0.5, $h + 1, $wz + 0.5);
					}
				}
			}
		}
		return new Vector3(0.5, 70, 0.5);
	}
}