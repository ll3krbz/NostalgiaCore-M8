<?php
// One-time repair for worlds that were converted from finite (256x256) to
// infinite BEFORE the PMFLevel::getXZ() transpose fix. Such conversions
// swapped every off-diagonal chunk (X,Z) <-> (Z,X) inside the 0..15 range.
// This script swaps them back. Run with the server STOPPED:
//
//   php tools/repair_infinite_transpose.php [worldDir]
//
// It only touches chunks in the original 0..15 x 0..15 area; chunks outside
// that area (generated after conversion) are left untouched.

error_reporting(E_ALL & ~E_DEPRECATED);
$root = dirname(__DIR__) . "/";
$worldDir = ($argv[1] ?? "worlds/world") . "/";
if(!str_ends_with($worldDir, "/")) $worldDir .= "/";

define("PMF_LEVEL_DEFLATE_LEVEL", 6);
define("CONFIG_YAML", 1);
define("INVISIBLE_BEDROCK", 95);
define("AIR", 0);
class ConsoleAPI { public static function notice($m){} public static function error($m){} public static function warn($m){} }
class PocketMinecraftServer { public static $ENABLE_LIGHT_UPDATES = false; }
class Config { public function __construct($f = null, $t = null){} public function save(){} }
class StubBlock { public static function onPlace($l, $x, $y, $z){} }
class StaticBlock { public static function getBlock($id){ return new StubBlock(); } }
function console($m = null, $a = null, $b = null, $c = null){}
class Level { public $level; public function __construct($p = null){ $this->level = $p; } public function updateLight($a,$b,$c,$d,$e,$f,$g){} }

require $root . "src/utils/Utils.php";
require $root . "src/pmf/PMF.php";
require $root . "src/pmf/PMFLevel.php";

$lvl = new PMFLevel($worldDir . "level.pmf");
$lvl->level = new Level($lvl);
if(!$lvl->infinite){
	echo "World is not infinite - nothing to repair.\n";
	exit(0);
}
$swapped = 0;
for($x = 0; $x < 16; ++$x){
	for($z = $x + 1; $z < 16; ++$z){
		$lvl->loadChunk($x, $z);
		$lvl->loadChunk($z, $x);
		$i1 = $lvl->getIndex($x, $z);
		$i2 = $lvl->getIndex($z, $x);
		$tmp = $lvl->chunks[$i1] ?? false;
		$lvl->chunks[$i1] = $lvl->chunks[$i2] ?? false;
		$lvl->chunks[$i2] = $tmp;
		$lvl->chunkChange[$i1][-1] = true;
		$lvl->chunkChange[$i2][-1] = true;
		$lvl->saveChunk($x, $z);
		$lvl->saveChunk($z, $x);
		++$swapped;
	}
}
$lvl->saveData();
echo "Swapped back $swapped chunk pairs in $worldDir\n";
