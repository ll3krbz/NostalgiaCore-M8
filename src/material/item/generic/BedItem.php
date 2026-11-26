<?php

class BedItem extends Item{
	public function __construct($meta = 0, $count = 1){
		$color = $meta & 0x0F;
		$blockId = BedBlock::getBedIDFromColor($color);
		$this->block = BlockAPI::get($blockId);
		parent::__construct(BED, $color, $count, "Bed");
		$this->maxStackSize = 1;
	}
}
