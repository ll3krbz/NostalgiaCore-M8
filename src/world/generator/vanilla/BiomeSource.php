<?php

class BiomeSource
{
	/**
	 * @var NoiseGeneratorOctaves $temperatureNoise
	 * @var NoiseGeneratorOctaves $rainfallNoise
	 * @var NoiseGeneratorOctaves $detailNoise
	 */
	public $temperatureNoise, $rainfallNoise, $detailNoise;
	/**
	 * 
	 * @var float[] $tempNoises
	 * @var float[] $rainfallNoises
	 * @var float[] $detailNoises
	 */
	public $temperatureNoises, $rainfallNoises, $detailNoises;
	public $useNewBiomes = false;
	public $noiseScaleFactor = 1.0;

	public function __construct(Level $level, $useNewBiomes = false){
		$seed = (int) $level->getSeed();
		$this->temperatureNoise = new NoiseGeneratorOctaves(new MTRandom(($seed * 9871) & 0xffffffff), 4);
		$this->rainfallNoise = new NoiseGeneratorOctaves(new MTRandom(($seed * 39811) & 0xffffffff), 4);
		$this->detailNoise = new NoiseGeneratorOctaves(new MTRandom(($seed * 543321) & 0xffffffff), 2);
		$this->useNewBiomes = $useNewBiomes;
		$this->noiseScaleFactor = $useNewBiomes ? 0.15 : 1.0;
	}

	public function getBiome($x, $z){
		return $this->getBiomeBlock($x, $z, 1, 1)[0];
	}

	public function getTemperatureBlock($x, $z, $xSize, $zSize){
		$s = $this->noiseScaleFactor;
		$this->temperatureNoises = $this->temperatureNoise->generateNoiseOctaves($x, $z, $xSize, $zSize, 0.025 * $s, 0.025 * $s, 0.25);
		$this->detailNoises = $this->detailNoise->generateNoiseOctaves($x, $z, $xSize, $zSize, 0.25 * $s, 0.25 * $s, 0.588);

		$index = 0;
		for($blockX = 0; $blockX < $xSize; ++$blockX){
			for($blockZ = 0; $blockZ < $zSize; ++$blockZ){
				$f = 1.0 - (((($this->detailNoises[$index] * 1.1) + 0.5) * 0.01) + ((($this->temperatureNoises[$index] * 0.15) + 0.7) * 0.99));
				$f1 = 1.0 - ($f * $f);
				if($f1 < 0.0) $f1 = 0.0;
				elseif($f1 > 1.0) $f1 = 1.0;
				$this->temperatureNoises[$index++] = $f1;
			}
		}
		return $this->temperatureNoises;
	}

	public function getBiomeBlock($x, $z, $xSize, $zSize){
		$s = $this->noiseScaleFactor;
		$this->temperatureNoises = $this->temperatureNoise->generateNoiseOctaves($x, $z, $xSize, $zSize, 0.025 * $s, 0.025 * $s, 0.25);
		$this->rainfallNoises = $this->rainfallNoise->generateNoiseOctaves($x, $z, $xSize, $zSize, 0.05 * $s, 0.05 * $s, 0.3333);
		$this->detailNoises = $this->detailNoise->generateNoiseOctaves($x, $z, $xSize, $zSize, 0.25 * $s, 0.25 * $s, 0.588);

		$localBiomeArray = [];
		$index = 0;
		$useNew = $this->useNewBiomes;

		for($blockX = 0; $blockX < $xSize; ++$blockX){
			for($blockZ = 0; $blockZ < $zSize; ++$blockZ){
				$detail = ($this->detailNoises[$index] * 1.1) + 0.5;
				$rain = ($detail * 0.002) + ((($this->rainfallNoises[$index] * 0.15) + 0.5) * 0.998);
				$f1 = 1.0 - (($detail * 0.01) + ((($this->temperatureNoises[$index] * 0.15) + 0.7) * 0.99));
				$blockTemp = 1.0 - ($f1 * $f1);

				if($blockTemp < 0.0) $blockTemp = 0.0;
				elseif($blockTemp > 1.0) $blockTemp = 1.0;
				if($rain < 0.0) $rain = 0.0;
				elseif($rain > 1.0) $rain = 1.0;

				$this->temperatureNoises[$index] = $blockTemp;
				$this->rainfallNoises[$index] = $rain;
				$localBiomeArray[$index++] = $useNew ? Biome::getNewBiome($blockTemp, $rain) : Biome::getBiome($blockTemp, $rain);
			}
		}

		return $localBiomeArray;
	}
}
