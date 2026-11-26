<?php

class Biome{
	public static $biomes = [];
	public static $newBiomes = [];
	public static $rainForest, $swampLand, $seasonalForest, $forest, $savanna, $shrubland, $taiga, $desert, $plains, $iceDesert, $tundra;
	public static $jungle, $equatorialRainforest, $birchForest, $mountain, $icePeaks, $mushroom, $ocean;

	public $name;
	public $id = 0;
	public $topBlock = GRASS;
	public $fillerBlock = DIRT;
	public $temperature = 0.5;
	public $downfall = 0.5;
	public $snowCovered = false;

	public static function init(){
		self::$rainForest = new Biome("Rainforest", 1);
		self::$rainForest->temperature = 1.2;
		self::$rainForest->downfall = 0.9;

		self::$swampLand = new Biome("Swampland", 2);
		self::$swampLand->temperature = 0.8;
		self::$swampLand->downfall = 0.9;

		self::$seasonalForest = new Biome("Seasonal Forest", 3);

		self::$forest = new ForestBiome("Forest", 4);
		self::$forest->temperature = 0.7;
		self::$forest->downfall = 0.8;

		self::$savanna = new FlatBiome("Savanna", 5);
		self::$savanna->temperature = 0.8;
		self::$savanna->downfall = 0.4;

		self::$shrubland = new Biome("Shrubland", 6);

		self::$taiga = new TaigaBiome("Taiga", 7);
		self::$taiga->temperature = 0.05;
		self::$taiga->downfall = 0.8;
		self::$taiga->snowCovered = true;

		self::$desert = new FlatBiome("Desert", 8);
		self::$desert->temperature = 2.0;
		self::$desert->downfall = 0.0;

		self::$plains = new FlatBiome("Plains", 9);
		self::$plains->temperature = 0.8;
		self::$plains->downfall = 0.4;

		self::$iceDesert = new FlatBiome("Ice Desert", 10);
		self::$iceDesert->temperature = 0.0;
		self::$iceDesert->downfall = 0.5;
		self::$iceDesert->snowCovered = true;

		self::$tundra = new Biome("Tundra", 11);
		self::$tundra->temperature = 0.05;
		self::$tundra->downfall = 0.8;
		self::$tundra->snowCovered = true;

		self::$jungle = new Biome("Jungle", 12);
		self::$jungle->temperature = 0.95;
		self::$jungle->downfall = 0.9;

		self::$equatorialRainforest = new Biome("Equatorial Rainforest", 13);
		self::$equatorialRainforest->temperature = 1.3;
		self::$equatorialRainforest->downfall = 1.0;

		self::$birchForest = new Biome("Birch Forest", 14);
		self::$birchForest->temperature = 0.7;
		self::$birchForest->downfall = 0.8;

		self::$mountain = new Biome("Mountains", 15);
		self::$mountain->topBlock = STONE;
		self::$mountain->fillerBlock = STONE;
		self::$mountain->temperature = 0.2;
		self::$mountain->downfall = 0.3;

		self::$icePeaks = new Biome("Ice Peaks", 16);
		self::$icePeaks->topBlock = SNOW_BLOCK;
		self::$icePeaks->fillerBlock = SNOW_BLOCK;
		self::$icePeaks->temperature = 0.0;
		self::$icePeaks->downfall = 0.5;
		self::$icePeaks->snowCovered = true;

		self::$mushroom = new Biome("Mushrooms", 17);
		self::$mushroom->topBlock = MYCELIUM;
		self::$mushroom->fillerBlock = DIRT;
		self::$mushroom->temperature = 0.9;
		self::$mushroom->downfall = 1.0;

		self::$ocean = new Biome("Ocean", 18);
		self::$ocean->topBlock = SAND;
		self::$ocean->fillerBlock = SAND;

		self::recalc();
	}

	public static function recalc(){
		for($i = 0; $i < 64; ++$i){
			for($j = 0; $j < 64; ++$j){
				self::$biomes[$i + ($j * 64)] = self::__getBiome(((float) $i / 63.0), ((float) $j / 63.0));
				self::$newBiomes[$i + ($j * 64)] = self::__getNewBiome(((float) $i / 63.0), ((float) $j / 63.0));
			}
		}
		self::$desert->topBlock = self::$desert->fillerBlock = SAND;
		self::$iceDesert->topBlock = self::$iceDesert->fillerBlock = SAND;
	}

	public static function getBiome($temp, $rain){
		$i = (int) ($temp * 63.0);
		$j = (int) ($rain * 63.0);
		if($i < 0) $i = 0; elseif($i > 63) $i = 63;
		if($j < 0) $j = 0; elseif($j > 63) $j = 63;
		return self::$biomes[$i + ($j * 64)];
	}

	public static function getNewBiome($temp, $rain){
		$i = (int) ($temp * 63.0);
		$j = (int) ($rain * 63.0);
		if($i < 0) $i = 0; elseif($i > 63) $i = 63;
		if($j < 0) $j = 0; elseif($j > 63) $j = 63;
		return self::$newBiomes[$i + ($j * 64)];
	}

	public static function __getNewBiome($temp, $rain){
		if($temp < 0.1){
			return ($rain < 0.2) ? self::$icePeaks : self::$tundra;
		}
		$newRain = $rain * $temp;
		if($newRain >= 0.2){
			if($newRain <= 0.5 || $temp >= 0.7){
				if($temp >= 0.5){
					if($temp >= 0.85 && $newRain >= 0.75){
						if($newRain >= 0.85){
							return self::$mushroom;
						}
						return ($temp >= 0.95 && $newRain >= 0.80) ? self::$equatorialRainforest : self::$jungle;
					}elseif($temp >= 0.97){
						if($newRain >= 0.45){
							return self::$seasonalForest;
						}
						return self::$plains;
					}elseif($newRain >= 0.35){
						return ($newRain > 0.6) ? self::$birchForest : self::$forest;
					}else{
						return self::$mountain;
					}
				}else{
					return self::$taiga;
				}
			}else{
				return self::$swampLand;
			}
		}else{
			if($temp < 0.5){
				return ($rain < 0.2) ? self::$icePeaks : self::$tundra;
			}
			if($temp >= 0.95){
				return self::$desert;
			}
			return self::$savanna;
		}
	}

	public static function __getBiome($temp, $rain){
		$rain *= $temp;
		if($temp < 0.1) return self::$tundra;
		if($rain < 0.2){
			if($temp < 0.5) return self::$tundra;
			if($temp < 0.95) return self::$savanna;
			return self::$desert;
		}
		if($rain > 0.5 && $temp < 0.7) return self::$swampLand;
		if($temp < 0.5) return self::$taiga;
		if($temp < 0.97){
			if($rain < 0.45) return self::$shrubland;
			return self::$forest;
		}
		if($rain < 0.45) return self::$plains;
		if($rain < 0.9) return self::$seasonalForest;
		return self::$rainForest;
	}

	public function __construct($name, $id = 0){
		$this->name = $name;
		$this->id = $id;
	}

	public function getTreeFeature(MTRandom $rand){
		$rand->nextInt();
		return Feature::$TREE;
	}
}
