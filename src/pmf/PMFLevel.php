<?php

define("PMF_CURRENT_LEVEL_VERSION", 0x00);

class PMFLevel extends PMF{
	const NC_DATA_VERSION = 1;
	public $isLoaded = true;
	private $levelData = [];
	public $hasLight = "";
	public $locationTable = [];
	private $log = 4; //must be 4 or else rip world
	private $payloadOffset = 0;
	public $chunks = [];
	public $chunkChange = [];
	public $populated = [];
	public $level;
	public $infinite = false;
	public $generator = null;
	private $generating = [];
	private $populating = [];
	public $checkLight = [];

	public function __construct($file, $blank = false){
		if(is_array($blank)){
			$this->infinite = isset($blank["extra"]) && str_contains((string) $blank["extra"], "INFINITE");
			$this->create($file, 0);
			$this->levelData = $blank;
			$this->createBlank();
			$this->isLoaded = true;
		}else{
			if($this->load($file) !== false){
				$this->parseInfo();
				if($this->parseLevel() === false){
					$this->isLoaded = false;
				}else{
					$this->isLoaded = true;
				}
			}else{
				$this->isLoaded = false;
			}
		}
	}

	private function createBlank(){
		$this->saveData(false);
		$this->locationTable = [];
		$cnt = $this->levelData["width"] * $this->levelData["width"];
		$dirname = dirname($this->file) . "/chunks/";
		if(!is_dir($dirname)){
			@mkdir($dirname, 0755, true);
		}
		$this->hasLight = str_repeat("\x00", 16 * 16);
		if($this->infinite){
			$this->chunks = [];
			$this->chunkChange = [];
			$this->populated = [];
			$this->locationTable = [];
			for($index = 0; $index < $cnt; ++$index){
				$this->write(Utils::writeShort(0));
			}
		}else{
			for($index = 0; $index < $cnt; ++$index){
				$this->chunks[$index] = false;
				$this->chunkChange[$index] = false;
				$this->locationTable[$index] = [0 => 0];
				$this->write(Utils::writeShort(0));
				$X = $Z = null;
				$this->getXZ($index, $X, $Z);
				@file_put_contents($this->getChunkPath($X, $Z), gzdeflate("", PMF_LEVEL_DEFLATE_LEVEL));
			}
		}
		@fflush($this->fp);
		if(!file_exists(dirname($this->file) . "/entities.yml")){
			$entities = new Config(dirname($this->file) . "/entities.yml", CONFIG_YAML);
			$entities->save();
		}
		if(!file_exists(dirname($this->file) . "/tiles.yml")){
			$tiles = new Config(dirname($this->file) . "/tiles.yml", CONFIG_YAML);
			$tiles->save();
		}
	}

	public function saveData($locationTable = true){
		$this->levelData["version"] = PMF_CURRENT_LEVEL_VERSION;
		@ftruncate($this->fp, 5);
		$this->seek(5);
		$this->write(chr($this->levelData["version"]));
		$this->write(Utils::writeShort(strlen($this->levelData["name"])) . $this->levelData["name"]);
		$this->write(Utils::writeInt($this->levelData["seed"]));
		$this->write(Utils::writeInt($this->levelData["time"]));
		$this->write(Utils::writeFloat($this->levelData["spawnX"]));
		$this->write(Utils::writeFloat($this->levelData["spawnY"]));
		$this->write(Utils::writeFloat($this->levelData["spawnZ"]));
		$this->write(chr($this->levelData["width"]));
		$this->write(chr($this->levelData["height"]));
		$extra = gzdeflate((string) $this->levelData["extra"], PMF_LEVEL_DEFLATE_LEVEL);
		$this->write(Utils::writeShort(strlen($extra)) . $extra);
		$this->payloadOffset = ftell($this->fp);

		if($locationTable !== false){
			$this->writeLocationTable();
		}
		@fflush($this->fp);
		$this->writeNCData();
	}

	public function writeNCData(){
		$dir = dirname($this->file);
		$path = "$dir/ncleveldata.pmf";
		$tmp = "$path.tmp." . getmypid();
		$data = chr(self::NC_DATA_VERSION) . str_pad($this->hasLight, 256, "\x00");
		if(@file_put_contents($tmp, substr($data, 0, 257), LOCK_EX) !== false){
			if(!@rename($tmp, $path)){
				@file_put_contents($path, substr($data, 0, 257), LOCK_EX);
				@unlink($tmp);
			}
		}
	}

	public function readNCData(){
		$this->hasLight = str_repeat("\x00", 16 * 16);
		$dir = dirname($this->file);
		$path = "$dir/ncleveldata.pmf";
		if(!is_file($path)){
			return;
		}
		$file = @fopen($path, "rb");
		if($file === false){
			return;
		}
		try{
			$ncdv = ord(fread($file, 1));
			$v = self::NC_DATA_VERSION;
			if($ncdv !== $v){
				ConsoleAPI::notice("NC level data version on server($v) does not match the world($ncdv)! Creating NC level data backup.");
				$newpath = "$path.bak." . microtime(true);
				@copy($path, $newpath);
			}
			$hl = fread($file, 16 * 16);
			$this->hasLight = str_pad($hl === false ? "" : $hl, 256, "\x00");
		}finally{
			fclose($file);
		}
	}

	public function hasSkylight($X, $Z){
		if($this->infinite) return true;
		if($X < 0 || $X > 15 || $Z < 0 || $Z > 15) return false;
		$index = $this->getIndex($X, $Z);
		return (ord($this->hasLight[$index]) & 2) > 0;
	}

	public function hasBlocklight($X, $Z){
		if($this->infinite) return true;
		if($X < 0 || $X > 15 || $Z < 0 || $Z > 15) return false;
		$index = $this->getIndex($X, $Z);
		return (ord($this->hasLight[$index]) & 1) > 0;
	}

	public function markHasBlocklight($X, $Z){
		if($this->infinite) return true;
		if($X < 0 || $X > 15 || $Z < 0 || $Z > 15) return false;
		$index = $this->getIndex($X, $Z);
		$o = ord($this->hasLight[$index]);
		$this->hasLight[$index] = chr($o | 1);
		return true;
	}

	public function markHasSkylight($X, $Z){
		if($this->infinite) return true;
		if($X < 0 || $X > 15 || $Z < 0 || $Z > 15) return false;
		$index = $this->getIndex($X, $Z);
		$o = ord($this->hasLight[$index]);
		$this->hasLight[$index] = chr($o | 2);
		return true;
	}

	private function writeLocationTable(){
		$cnt = pow($this->levelData["width"], 2);
		@ftruncate($this->fp, $this->payloadOffset);
		$this->seek($this->payloadOffset);
		if($this->infinite){
			$this->write(str_repeat("\x00\x00", $cnt));
			$this->backupLocTable();
			return;
		}
		for($index = 0; $index < $cnt; ++$index){
			$this->write(Utils::writeShort($this->locationTable[$index][0]));
		}
		$this->backupLocTable();
	}

	public function backupLocTable(){
		$dir = dirname($this->file);
		$path = "$dir/loctable.pmf";
		if(is_file($path)){
			@copy($path, "$path.old");
		}
		$cnt = pow($this->levelData["width"], 2);
		$buf = "";
		if($this->infinite){
			$buf = str_repeat("\x00\x00", $cnt);
		}else{
			for($index = 0; $index < $cnt; ++$index){
				$buf .= Utils::writeShort($this->locationTable[$index][0] ?? 0);
			}
		}
		$tmp = "$path.tmp." . getmypid();
		if(@file_put_contents($tmp, $buf, LOCK_EX) !== false){
			if(!@rename($tmp, $path)){
				@file_put_contents($path, $buf, LOCK_EX);
				@unlink($tmp);
			}
		}
	}

	public function getXZ($index, &$X = null, &$Z = null){
		if($this->infinite){
			$parts = explode(":", (string) $index);
			$Z = (int) ($parts[0] ?? 0);
			$X = (int) ($parts[1] ?? 0);
			return [$X, $Z];
		}
		$X = $index & 0xf;
		$Z = $index >> 4;
		return [$X, $Z];
	}

	private function getChunkPath($X, $Z){
		return dirname($this->file) . "/chunks/" . $Z . "." . $X . ".pmc";
	}

	protected function parseLevel(){
		if($this->getType() !== 0x00){
			return false;
		}
		$this->seek(5);
		$this->levelData["version"] = ord($this->read(1));
		if($this->levelData["version"] > PMF_CURRENT_LEVEL_VERSION){
			return false;
		}
		$this->levelData["name"] = $this->read(Utils::readShort($this->read(2), false));
		$this->levelData["seed"] = Utils::readInt($this->read(4));
		$this->levelData["time"] = Utils::readInt($this->read(4));
		$this->levelData["spawnX"] = Utils::readFloat($this->read(4));
		$this->levelData["spawnY"] = Utils::readFloat($this->read(4));
		$this->levelData["spawnZ"] = Utils::readFloat($this->read(4));
		$this->levelData["width"] = ord($this->read(1));
		$this->levelData["height"] = ord($this->read(1));
		if(($this->levelData["width"] !== 16 and $this->levelData["width"] !== 32) or $this->levelData["height"] !== 8){
			return false;
		}
		$lastseek = ftell($this->fp);
		if(($len = $this->read(2)) === false or ($this->levelData["extra"] = @gzinflate($this->read(Utils::readShort($len, false)))) === false){
			console("[NOTICE] Empty/corrupt location table detected, forcing recovery");
			fseek($this->fp, $lastseek);
			$c = gzdeflate("");
			$this->write(Utils::writeShort(strlen($c)) . $c);
			$this->payloadOffset = ftell($this->fp);
			$this->levelData["extra"] = "";
			$cnt = pow($this->levelData["width"], 2);
			for($index = 0; $index < $cnt; ++$index){
				$this->write("\x00\xFF");
			}
			fseek($this->fp, $this->payloadOffset);
		}else{
			$this->payloadOffset = ftell($this->fp);
		}
		$this->infinite = str_contains((string) $this->levelData["extra"], "INFINITE");
		$this->readNCData();
		return $this->readLocationTable();
	}

	private function readLocationTable(){
		$this->locationTable = [];
		$cnt = pow($this->levelData["width"], 2);
		$this->seek($this->payloadOffset);
		if($this->infinite){
			$this->chunks = [];
			$this->chunkChange = [];
			$this->populated = [];
			for($index = 0; $index < $cnt; ++$index){
				Utils::readShort($this->read(2));
			}
			return true;
		}
		for($index = 0; $index < $cnt; ++$index){
			$this->chunks[$index] = false;
			$this->chunkChange[$index] = false;
			$this->locationTable[$index] = [
				0 => Utils::readShort($this->read(2)),
			];
		}
		return true;
	}

	public function getData($index){
		if(!isset($this->levelData[$index])){
			return false;
		}
		return $this->levelData[$index];
	}

	public function setData($index, $data){
		if(!isset($this->levelData[$index])){
			return false;
		}
		$this->levelData[$index] = $data;
		return true;
	}

	public function close(){
		$this->chunks = [];
		$this->chunkChange = [];
		$this->populated = [];
		$this->locationTable = [];
		parent::close();
	}

	public function unloadChunk($X, $Z, $save = true){
		$X = (int) $X;
		$Z = (int) $Z;
		if(!$this->isChunkLoaded($X, $Z)){
			return false;
		}
		if($save !== false){
			$this->saveChunk($X, $Z);
		}
		$index = $this->getIndex($X, $Z);
		unset($this->chunks[$index], $this->chunkChange[$index], $this->populated[$index]);
		return true;
	}

	public function isChunkLoaded($X, $Z){
		$index = $this->getIndex($X, $Z);
		return isset($this->chunks[$index]) && $this->chunks[$index] !== false;
	}

	public function isChunkPopulated($X, $Z){
		$index = $this->getIndex($X, $Z);
		return !empty($this->populated[$index]);
	}

	public function getIndex($X, $Z){
		if($this->infinite){
			return ((int) $Z) . ":" . ((int) $X);
		}
		return ((int) $Z << 4) + (int) $X;
	}

	public function saveChunk($X, $Z){
		$X = (int) $X;
		$Z = (int) $Z;
		if(!$this->isChunkLoaded($X, $Z)){
			return false;
		}
		$index = $this->getIndex($X, $Z);
		if(!isset($this->chunkChange[$index]) or $this->chunkChange[$index][-1] === false){
			return true;
		}

		if($this->infinite){
			$dirname = dirname($this->file) . "/chunks/";
			if(!is_dir($dirname)){
				@mkdir($dirname, 0755, true);
			}
			$bitmap = 0;
			$out = "";
			for($Y = 0; $Y < $this->levelData["height"]; ++$Y){
				if(isset($this->chunks[$index][$Y]) and $this->chunks[$index][$Y] !== false and !$this->isMiniChunkEmpty($X, $Z, $Y)){
					$out .= $this->chunks[$index][$Y];
					$bitmap |= 1 << $Y;
				}else{
					$this->chunks[$index][$Y] = false;
				}
				$this->chunkChange[$index][$Y] = 0;
			}
			$flags = !empty($this->populated[$index]) ? 0x01 : 0x00;
			$payload = chr($bitmap) . $out . chr($flags);
			$compressed = gzencode($payload, PMF_LEVEL_DEFLATE_LEVEL);
			if($compressed === false){
				return false;
			}
			$path = $this->getChunkPath($X, $Z);
			$tmp = $path . ".tmp." . getmypid();
			if(@file_put_contents($tmp, $compressed, LOCK_EX) === false){
				return false;
			}
			if(!@rename($tmp, $path)){
				@file_put_contents($path, $compressed, LOCK_EX);
				@unlink($tmp);
			}
			$this->chunkChange[$index][-1] = false;
			return true;
		}

		$path = $this->getChunkPath($X, $Z);
		$tmp = $path . ".tmp." . getmypid();
		$chunk = @gzopen($tmp, "wb" . PMF_LEVEL_DEFLATE_LEVEL);
		if($chunk === false){
			return false;
		}
		$bitmap = 0;
		for($Y = 0; $Y < $this->levelData["height"]; ++$Y){
			if($this->chunks[$index][$Y] !== false and ((isset($this->chunkChange[$index][$Y]) and $this->chunkChange[$index][$Y] === 0) or !$this->isMiniChunkEmpty($X, $Z, $Y))){
				gzwrite($chunk, $this->chunks[$index][$Y]);
				$bitmap |= 1 << $Y;
			}else{
				$this->chunks[$index][$Y] = false;
			}
			$this->chunkChange[$index][$Y] = 0;
		}
		@gzclose($chunk);
		if(!@rename($tmp, $path)){
			@copy($tmp, $path);
			@unlink($tmp);
		}
		$this->chunkChange[$index][-1] = false;
		$this->locationTable[$index][0] = $bitmap;
		$this->seek($this->payloadOffset + ($index << 1));
		$this->write(Utils::writeShort($this->locationTable[$index][0]));
		return true;
	}

	protected function isMiniChunkEmpty($X, $Z, $Y){
		$index = $this->getIndex($X, $Z);
		if($this->chunks[$index][$Y] !== false){
			if(substr_count($this->chunks[$index][$Y], "\x00") < 8192){
				return false;
			}
		}
		return true;
	}

	public function getMiniChunk($X, $Z, $Y){
		if($this->loadChunk($X, $Z) === false){
			return str_repeat("\x00", 8192);
		}
		$index = $this->getIndex($X, $Z);
		if(!isset($this->chunks[$index][$Y]) or $this->chunks[$index][$Y] === false or !is_string($this->chunks[$index][$Y])){
			return str_repeat("\x00", 8192);
		}
		return $this->chunks[$index][$Y];
	}

	public function convertToInfinite(){
		if($this->infinite) return true;
		for($X = 0; $X < 16; ++$X){
			for($Z = 0; $Z < 16; ++$Z){
				$this->loadChunk($X, $Z);
			}
		}
		$newChunks = [];
		$newChange = [];
		$newPop = [];
		foreach($this->chunks as $index => $chunkData){
			if($chunkData === false or !is_array($chunkData)) continue;
			$this->getXZ($index, $X, $Z);
			$newIndex = ((int) $Z) . ":" . ((int) $X);
			$newChunks[$newIndex] = $chunkData;
			$newChange[$newIndex] = [-1 => true];
			$newPop[$newIndex] = true;
		}
		$this->chunks = $newChunks;
		$this->chunkChange = $newChange;
		$this->populated = $newPop;
		$this->checkLight = [];
		$this->infinite = true;
		foreach($newChunks as $index => $chunkData){
			$this->getXZ($index, $X, $Z);
			$this->saveChunk($X, $Z);
		}
		$this->levelData["extra"] = "INFINITE";
		$this->saveData();
		return true;
	}

	private static $genTickBucket = -1;
	private static $genCountInBucket = 0;

	public function loadChunkTerrainOnly($X, $Z){
		$X = (int) $X;
		$Z = (int) $Z;
		$index = $this->getIndex($X, $Z);
		if($this->isChunkLoaded($X, $Z)){
			return true;
		}
		if(!$this->infinite){
			return $this->loadChunk($X, $Z);
		}
		if(isset($this->generating[$index])){
			return true;
		}
		$path = $this->getChunkPath($X, $Z);
		if(file_exists($path)){
			return $this->readInfiniteChunkFile($X, $Z, $index, $path);
		}
		$bucket = (int)(microtime(true) * 20);
		if($bucket !== self::$genTickBucket){
			self::$genTickBucket = $bucket;
			self::$genCountInBucket = 0;
		}
		if(self::$genCountInBucket >= 2){
			return false;
		}
		$this->chunks[$index] = array_fill(0, $this->levelData["height"], false);
		$this->chunkChange[$index] = [-1 => false];
		$this->populated[$index] = false;
		if($this->generator !== null){
			++self::$genCountInBucket;
			$this->generating[$index] = true;
			$this->generator->generateChunk($X, $Z);
			unset($this->generating[$index]);
			$this->chunkChange[$index][-1] = true;
		}
		return true;
	}

	private function readInfiniteChunkFile($X, $Z, $index, $path){
		$chunk = @gzopen($path, "rb");
		if($chunk === false){
			return false;
		}
		$bitmapByte = gzread($chunk, 1);
		$bitmap = ($bitmapByte === false or $bitmapByte === "") ? 0 : ord($bitmapByte);
		$this->chunks[$index] = [];
		$this->chunkChange[$index] = [-1 => false];
		for($Y = 0; $Y < $this->levelData["height"]; ++$Y){
			if((($bitmap >> $Y) & 1) === 1){
				$data = gzread($chunk, 8192);
				if($data === false) $data = "";
				if(strlen($data) < 8192){
					$data = str_pad($data, 8192, "\x00");
				}
				$this->chunks[$index][$Y] = $data;
			}else{
				$this->chunks[$index][$Y] = false;
			}
		}
		$flagByte = gzread($chunk, 1);
		$this->populated[$index] = ($flagByte === false or $flagByte === "") ? true : ((ord($flagByte) & 0x01) === 1);
		@gzclose($chunk);
		return true;
	}

	public function loadChunk($X, $Z, $populate = true){
		$X = (int) $X;
		$Z = (int) $Z;
		$index = $this->getIndex($X, $Z);

		if($this->infinite){
			if(!$this->isChunkLoaded($X, $Z)){
				if($this->loadChunkTerrainOnly($X, $Z) === false){
					return false;
				}
			}
			if($populate && empty($this->populated[$index]) && $this->generator !== null && empty($this->populating[$index]) && empty($this->generating[$index])){
				$this->populating[$index] = true;
				$this->populated[$index] = true;
				$this->loadChunkTerrainOnly($X + 1, $Z);
				$this->loadChunkTerrainOnly($X, $Z + 1);
				$this->loadChunkTerrainOnly($X + 1, $Z + 1);
				$this->generator->populateChunk($X, $Z);
				unset($this->populating[$index]);
				$this->chunkChange[$index][-1] = true;
			}
			return true;
		}

		if($this->isChunkLoaded($X, $Z)){
			return true;
		}
		if(!isset($this->locationTable[$index])){
			return false;
		}

		$info = $this->locationTable[$index];
		$this->seek($info[0]);

		$chunk = @gzopen($this->getChunkPath($X, $Z), "rb");
		if($chunk === false){
			return false;
		}
		$this->chunks[$index] = [];
		$this->chunkChange[$index] = [-1 => false];
		for($Y = 0; $Y < $this->levelData["height"]; ++$Y){
			$t = 1 << $Y;
			if(($info[0] & $t) === $t){
				if(strlen($this->chunks[$index][$Y] = gzread($chunk, 8192)) < 8192){
					console("[NOTICE] Empty corrupt chunk detected [$X,$Z,:$Y], recovering contents", true, true, 2);
					$this->fillMiniChunk($X, $Z, $Y);
				}
			}else{
				$this->chunks[$index][$Y] = false;
			}
		}
		$this->checkLight[$index] = [$X, $Z];
		@gzclose($chunk);
		return true;
	}

	public function ensureReadyForSend($X, $Z){
		if(!$this->infinite){
			return;
		}
		for($dx = -1; $dx <= 1; ++$dx){
			for($dz = -1; $dz <= 1; ++$dz){
				if($dx === 0 && $dz === 0) continue;
				$this->loadChunkTerrainOnly($X + $dx, $Z + $dz);
			}
		}
		$this->loadChunk($X, $Z, true);
	}

	public function forceLightUpdatesIfNeeded(){
		if($this->infinite){
			$this->checkLight = [];
			return;
		}
		if(!PocketMinecraftServer::$ENABLE_LIGHT_UPDATES){
			$this->checkLight = [];
			return;
		}
		foreach($this->checkLight as $index => [$X, $Z]){
			$update = false;
			if(!$this->hasBlocklight($X, $Z)){
				ConsoleAPI::notice("Chunk $X $Z (Level: {$this->level->getName()}) has no blocklight! Forcing light update(it might take a while).");
				$this->level->updateLight(0, $X * 16, 0, $Z * 16, $X * 16 + 15, 127, $Z * 16 + 15);
				$update = true;
				$this->markHasBlocklight($X, $Z);
			}
			if($update) while($this->level->updateLights());
			unset($this->checkLight[$index]);
		}
	}

	protected function fillMiniChunk($X, $Z, $Y){
		if($this->isChunkLoaded($X, $Z) === false){
			return false;
		}
		$index = $this->getIndex($X, $Z);
		$this->chunks[$index][$Y] = str_repeat("\x00", 8192);
		$this->chunkChange[$index][-1] = true;
		$this->chunkChange[$index][$Y] = 8192;
		if(!$this->infinite) $this->locationTable[$index][0] |= 1 << $Y;
		return true;
	}

	public function setMiniChunk($X, $Z, $Y, $data){
		if($this->isChunkLoaded($X, $Z) === false){
			$this->loadChunkTerrainOnly($X, $Z);
		}
		if(strlen($data) !== 8192){
			return false;
		}
		$index = $this->getIndex($X, $Z);
		$this->chunks[$index][$Y] = (string) $data;
		$this->chunkChange[$index][-1] = true;
		$this->chunkChange[$index][$Y] = 8192;
		if(!$this->infinite) $this->locationTable[$index][0] |= 1 << $Y;
		return true;
	}
	/**
	 * This method is faster, but may cause a lot of problems with unchecked values
	 * @param integer $chunkX chunk(0-16)
	 * @param integer $chunkY chunk(0-8)
	 * @param integer $chunkZ chunk(0-16)
	 * @param integer $blockX block(0-16)
	 * @param integer $blockY block(0-16)
	 * @param integer $blockZ block(0-16)
	 * @param integer $index chunk index
	 * @return number
	 */
	public function fastGetBlockID($chunkX, $chunkY, $chunkZ, $blockX, $blockY, $blockZ, $index){
		return ($this->chunks[$index][$chunkY] === false) ? 0 : ord($this->chunks[$index][$chunkY][$blockY + ($blockX << 5) + ($blockZ << 9)]);
	}

	public function getBlockIDLoaded($x, $y, $z){
		if($y > 127 || $y < 0){
			return 0;
		}
		if(!$this->infinite && ($x < 0 || $x > 255 || $z < 0 || $z > 255)){
			return INVISIBLE_BEDROCK;
		}
		$X = $x >> 4;
		$Z = $z >> 4;
		$Y = $y >> 4;
		$index = $this->getIndex($X, $Z);
		if(!isset($this->chunks[$index]) || $this->chunks[$index] === false || ($this->chunks[$index][$Y] === false) || !is_string($this->chunks[$index][$Y])){
			return 0;
		}
		return ord($this->chunks[$index][$Y][(($y & 0xf) + (($x & 0xf) << 5) + (($z & 0xf) << 9))]);
	}

	public function setBlockRawFast($x, $y, $z, $block, $meta = 0){
		if($y < 0 || $y > 127){
			return false;
		}
		if(!$this->infinite && ($x < 0 || $x > 255 || $z < 0 || $z > 255)){
			return false;
		}
		$X = $x >> 4;
		$Z = $z >> 4;
		$Y = $y >> 4;
		$index = $this->getIndex($X, $Z);
		if(!isset($this->chunks[$index]) || $this->chunks[$index] === false){
			if($this->loadChunkTerrainOnly($X, $Z) === false){
				return false;
			}
		}
		if($this->chunks[$index][$Y] === false){
			$this->fillMiniChunk($X, $Z, $Y);
		}
		$aX = $x & 0xf;
		$aZ = $z & 0xf;
		$aY = $y & 0xf;
		$bindex = $aY + ($aX << 5) + ($aZ << 9);
		$this->chunks[$index][$Y][$bindex] = chr($block & 0xFF);
		$mindex = ($aY >> 1) + 16 + ($aX << 5) + ($aZ << 9);
		$old_m = ord($this->chunks[$index][$Y][$mindex]);
		$m = ($y & 1) ? ((($meta & 0x0F) << 4) | ($old_m & 0x0F)) : (($old_m & 0xF0) | ($meta & 0x0F));
		$this->chunks[$index][$Y][$mindex] = chr($m);
		$this->chunkChange[$index][-1] = true;
		if(!isset($this->chunkChange[$index][$Y])){
			$this->chunkChange[$index][$Y] = 1;
		}else{
			++$this->chunkChange[$index][$Y];
		}
		if($this->infinite && !empty($this->populating) && $this->level instanceof Level && !empty($this->level->usedChunks["$X.$Z"])){
			$this->level->addBlockToSendQueue($x, $y, $z, $block & 0xFF, $meta & 0x0F);
		}
		return true;
	}

	public function getBlockID($x, $y, $z){
		if($y > 127 || $y < 0){
			return 0;
		}
		if(!$this->infinite && ($x < 0 || $x > 255 || $z < 0 || $z > 255)){
			return INVISIBLE_BEDROCK;
		}
		$X = $x >> 4;
		$Z = $z >> 4;
		$Y = $y >> 4;
		$index = $this->getIndex($X, $Z);
		if(!isset($this->chunks[$index]) || $this->chunks[$index] === false){
			if($this->infinite && empty($this->generating) && empty($this->populating)){
				if($this->loadChunk($X, $Z) === false){
					return 0;
				}
			}elseif($this->infinite){
				if($this->loadChunkTerrainOnly($X, $Z) === false){
					return 0;
				}
			}else{
				return 0;
			}
		}
		if(($this->chunks[$index][$Y] === false) || !is_string($this->chunks[$index][$Y])){
			return 0;
		}
		$aX = $x & 0xf;
		$aZ = $z & 0xf;
		$aY = $y & 0xf;
		return ord($this->chunks[$index][$Y][($aY + ($aX << 5) + ($aZ << 9))]);
	}

	public function setBlockID($x, $y, $z, $block){
		if((!$this->infinite && ($x < 0 || $x > 255 || $z < 0 || $z > 255)) || $y < 0 || $y > 127){
			return false;
		}
		$X = $x >> 4;
		$Z = $z >> 4;
		$Y = $y >> 4;
		$block &= 0xFF;
		$index = $this->getIndex($X, $Z);
		if(!isset($this->chunks[$index]) || $this->chunks[$index] === false){
			if($this->infinite && (!empty($this->generating) || !empty($this->populating))){
				if($this->loadChunkTerrainOnly($X, $Z) === false) return false;
			}else{
				if($this->loadChunk($X, $Z) === false) return false;
			}
		}
		if($this->chunks[$index][$Y] === false){
			$this->fillMiniChunk($X, $Z, $Y);
		}
		$aX = $x & 0xf;
		$aZ = $z & 0xf;
		$aY = $y & 0xf;
		$bind = (int) ($aY + ($aX << 5) + ($aZ << 9));
		if($this->chunks[$index][$Y][$bind] == chr($block)){
			return false;
		}else{
			$this->chunks[$index][$Y][$bind] = chr($block);
			if(empty($this->generating) && empty($this->populating)){
				if($block > 0) StaticBlock::getBlock($block)::onPlace($this->level, $x, $y, $z);
				$this->level->updateLight(0, $x, $y, $z, $x, $y, $z);
			}
		}
		if(!isset($this->chunkChange[$index][$Y])){
			$this->chunkChange[$index][$Y] = 1;
		}else{
			++$this->chunkChange[$index][$Y];
		}
		$this->chunkChange[$index][-1] = true;
		return true;
	}

	public function getBlockLight($x, $y, $z){
		if((!$this->infinite && ($x < 0 || $x > 255 || $z < 0 || $z > 255)) || $y < 0 || $y > 127 || !PocketMinecraftServer::$ENABLE_LIGHT_UPDATES) return 0;
		$X = $x >> 4;
		$Z = $z >> 4;
		$Y = $y >> 4;
		$index = $this->getIndex($X, $Z);
		if(!isset($this->chunks[$index]) || $this->chunks[$index] === false || ($this->chunks[$index][$Y] === false) || !is_string($this->chunks[$index][$Y])) return 0;
		$aX = $x & 0xf;
		$aZ = $z & 0xf;
		$aY = $y & 0xf;
		$m = ord($this->chunks[$index][$Y][(int) (($aY >> 1) + 24 + ($aX << 5) + ($aZ << 9))]);
		return $y & 1 ? $m >> 4 : $m & 0x0F;
	}

	public function setBlockLight($x, $y, $z, $value){
		if((!$this->infinite && ($x < 0 || $x > 255 || $z < 0 || $z > 255)) || $y < 0 || $y > 127 || !PocketMinecraftServer::$ENABLE_LIGHT_UPDATES) return false;
		$X = $x >> 4;
		$Z = $z >> 4;
		$Y = $y >> 4;
		$value &= 0x0F;
		$index = $this->getIndex($X, $Z);
		if(!isset($this->chunks[$index]) || $this->chunks[$index] === false){
			if($this->infinite) return false;
			if($this->loadChunk($X, $Z) === false) return false;
		}
		if($this->chunks[$index][$Y] === false){
			$this->fillMiniChunk($X, $Z, $Y);
		}
		$aX = $x & 0xf;
		$aZ = $z & 0xf;
		$aY = $y & 0xf;
		$mindex = (int) (($aY >> 1) + 24 + ($aX << 5) + ($aZ << 9));
		$old_m = ord($this->chunks[$index][$Y][$mindex]);
		if(($y & 1) === 0) $m = ($old_m & 0xF0) | $value;
		else $m = ($value << 4) | ($old_m & 0x0F);
		if($old_m != $m){
			$this->chunks[$index][$Y][$mindex] = chr($m);
			if(!isset($this->chunkChange[$index][$Y])){
				$this->chunkChange[$index][$Y] = 1;
			}else{
				++$this->chunkChange[$index][$Y];
			}
			$this->chunkChange[$index][-1] = true;
			return true;
		}
		return false;
	}

	public function getBlockDamage($x, $y, $z){
		if((!$this->infinite && ($x < 0 || $x > 255 || $z < 0 || $z > 255)) || $y < 0 || $y > 127){
			return 0;
		}
		$X = $x >> 4;
		$Z = $z >> 4;
		$Y = $y >> 4;
		$index = $this->getIndex($X, $Z);
		if(!isset($this->chunks[$index]) || $this->chunks[$index] === false){
			if($this->infinite && empty($this->generating) && empty($this->populating)){
				if($this->loadChunk($X, $Z) === false) return 0;
			}elseif($this->infinite){
				if($this->loadChunkTerrainOnly($X, $Z) === false) return 0;
			}else{
				return 0;
			}
		}
		if(($this->chunks[$index][$Y] === false) || !is_string($this->chunks[$index][$Y])){
			return 0;
		}
		$aX = $x & 0xf;
		$aZ = $z & 0xf;
		$aY = $y & 0xf;
		$m = ord($this->chunks[$index][$Y][(int) (($aY >> 1) + 16 + ($aX << 5) + ($aZ << 9))]);
		return $y & 1 ? $m >> 4 : $m & 0x0F;
	}

	public function setBlockDamage($x, $y, $z, $damage){
		if((!$this->infinite && ($x < 0 || $x > 255 || $z < 0 || $z > 255)) || $y < 0 || $y > 127){
			return false;
		}
		$X = $x >> 4;
		$Z = $z >> 4;
		$Y = $y >> 4;
		$damage &= 0x0F;
		$index = $this->getIndex($X, $Z);
		if(!isset($this->chunks[$index]) || $this->chunks[$index] === false){
			if($this->infinite && (!empty($this->generating) || !empty($this->populating))){
				if($this->loadChunkTerrainOnly($X, $Z) === false) return false;
			}else{
				if($this->loadChunk($X, $Z) === false) return false;
			}
		}
		if($this->chunks[$index][$Y] === false){
			$this->fillMiniChunk($X, $Z, $Y);
		}
		$aX = $x & 0xf;
		$aZ = $z & 0xf;
		$aY = $y & 0xf;
		$mindex = (int) (($aY >> 1) + 16 + ($aX << 5) + ($aZ << 9));
		$old_m = ord($this->chunks[$index][$Y][$mindex]);
		if(($y & 1) === 0){
			$m = ($old_m & 0xF0) | $damage;
		}else{
			$m = ($damage << 4) | ($old_m & 0x0F);
		}
		if($old_m != $m){
			$this->chunks[$index][$Y][$mindex] = chr($m);
			if(!isset($this->chunkChange[$index][$Y])){
				$this->chunkChange[$index][$Y] = 1;
			}else{
				++$this->chunkChange[$index][$Y];
			}
			$this->chunkChange[$index][-1] = true;
			return true;
		}
		return false;
	}

	public function getBlock($x, $y, $z){
		if($y < 0 || $y > 127){
			return [AIR, 0];
		}
		if(!$this->infinite && ($x < 0 || $x > 255 || $z < 0 || $z > 255)){
			return [INVISIBLE_BEDROCK, 0];
		}
		$X = $x >> 4;
		$Z = $z >> 4;
		$Y = $y >> 4;
		$index = $this->getIndex($X, $Z);
		if(!isset($this->chunks[$index]) || $this->chunks[$index] === false){
			if($this->infinite && (!empty($this->generating) || !empty($this->populating))){
				if($this->loadChunkTerrainOnly($X, $Z) === false) return [AIR, 0];
			}elseif($this->loadChunk($X, $Z) === false){
				return [AIR, 0];
			}
		}
		if($this->chunks[$index][$Y] === false or !is_string($this->chunks[$index][$Y])){
			return [AIR, 0];
		}
		$aX = $x & 0xf;
		$aZ = $z & 0xf;
		$aY = $y & 0xf;
		$b = ord($this->chunks[$index][$Y][($aY + ($aX << 5) + ($aZ << 9))]);
		$m = ord($this->chunks[$index][$Y][(($aY >> 1) + 16 + ($aX << 5) + ($aZ << 9))]);
		$m = ($y & 1) ? $m >> 4 : $m & 0xf;
		return [$b, $m];
	}

	public function setBlock($x, $y, $z, $block, $meta = 0){
		$X = $x >> 4;
		$Z = $z >> 4;
		$Y = $y >> 4;
		$block &= 0xFF;
		$meta &= 0x0F;
		if((!$this->infinite && ($x < 0 || $x > 255 || $z < 0 || $z > 255)) || $y < 0 || $y > 127){
			return false;
		}
		$index = $this->getIndex($X, $Z);
		if(!isset($this->chunks[$index]) || $this->chunks[$index] === false){
			if($this->infinite && (!empty($this->generating) || !empty($this->populating))){
				if($this->loadChunkTerrainOnly($X, $Z) === false) return false;
			}elseif($this->loadChunk($X, $Z) === false){
				return false;
			}
		}
		if($this->chunks[$index][$Y] === false){
			$this->fillMiniChunk($X, $Z, $Y);
		}
		$aX = $x & 0xf;
		$aZ = $z & 0xf;
		$aY = $y & 0xf;
		$bindex = (int) ($aY + ($aX << 5) + ($aZ << 9));
		$mindex = (int) (($aY >> 1) + 16 + ($aX << 5) + ($aZ << 9));
		$old_b = ord($this->chunks[$index][$Y][$bindex]);
		$old_m = ord($this->chunks[$index][$Y][$mindex]);
		$m = ($y & 1) ? (($meta << 4) | ($old_m & 0x0F)) : (($old_m & 0xF0) | $meta);
		if($old_b !== $block or $old_m !== $m){
			$this->chunks[$index][$Y][$bindex] = chr($block);
			$this->chunks[$index][$Y][$mindex] = chr($m);
			if(!isset($this->chunkChange[$index][$Y])){
				$this->chunkChange[$index][$Y] = 1;
			}else{
				++$this->chunkChange[$index][$Y];
			}
			$this->chunkChange[$index][-1] = true;
			if(empty($this->generating) && empty($this->populating)){
				if($block > 0) StaticBlock::getBlock($block)::onPlace($this->level, $x, $y, $z);
				$this->level->updateLight(0, $x, $y, $z, $x, $y, $z);
			}
			return true;
		}
		return false;
	}

	public function doSaveRound(){
		foreach($this->chunks as $index => $chunk){
			if($chunk === false || !is_array($chunk)) continue;
			$this->getXZ($index, $X, $Z);
			$this->saveChunk($X, $Z);
		}
	}
}
