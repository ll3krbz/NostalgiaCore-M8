<?php
//TODO make it extend SlabBlock
class WoodSlabBlock extends TransparentBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(WOOD_SLAB, $meta, "Wooden Slab");
		$names = array(
			0 => "Oak",
			1 => "Spruce",
			2 => "Birch",
			3 => "Jungle",
		);
		$this->name = (($this->meta & 0x08) === 0x08 ? "Upper ":"") . $names[$this->meta & 0x07] . " Wooden Slab";	
		$this->isFullBlock = false;
		$this->hardness = 30;
		$this->breakTime = 2;
		$this->material = Material::$wood;
	}
	
	public static function updateShape(Level $level, $x, $y, $z){
		SlabBlock::updateShape($level, $x, $y, $z);
	}
	
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		return SlabBlock::getCollisionBoundingBoxes($level, $x, $y, $z, $entity);
	}
	
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		return SlabBlock::placeHalfSlab($this, $item, $player, $block, $target, $face, $fx, $fy, $fz);
	}

	public function getBreakTime(Item $item, Player $player){
		if(($player->gamemode & 0x01) === 0x01){
			return 0.20;
		}
		if(!$item->isAxe()) return 3;
		
		return match ($item->getLevel()) {
			5 => 0.4,
			4 => 0.5,
			3 => 0.75,
			2 => 0.25,
			1 => 1.5,
			default => 3,
		};
	}
	
	public function getDrops(Item $item, Player $player){
		return array(
				array($this->id, $this->meta & 0x07, 1),
		);
	}
}
