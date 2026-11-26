<?php

require_once(__DIR__ . "/BedBlock.php");

class WhiteBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_WHITE, "White Bed", 0); }
}
class OrangeBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_ORANGE, "Orange Bed", 1); }
}
class MagentaBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_MAGENTA, "Magenta Bed", 2); }
}
class LightBlueBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_LIGHT_BLUE, "Light Blue Bed", 3); }
}
class YellowBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_YELLOW, "Yellow Bed", 4); }
}
class LimeBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_LIME, "Lime Bed", 5); }
}
class PinkBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_PINK, "Pink Bed", 6); }
}
class GrayBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_GRAY, "Gray Bed", 7); }
}
class SilverBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_SILVER, "Light Gray Bed", 8); }
}
class CyanBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_CYAN, "Cyan Bed", 9); }
}
class PurpleBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_PURPLE, "Purple Bed", 10); }
}
class BlueBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_BLUE, "Blue Bed", 11); }
}
class BrownBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_BROWN, "Brown Bed", 12); }
}
class GreenBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_GREEN, "Green Bed", 13); }
}
class BlackBedBlock extends BedBlock{
	public static $blockID;
	public function __construct($meta = 0){ parent::__construct($meta, BED_BLACK, "Black Bed", 15); }
}
