<?php

class PumpkinBlock extends SolidBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(PUMPKIN, $meta, "Pumpkin");
		$this->hardness = 5;
		$this->breakTime = 1;
		$this->material = Material::$vegetable;
		$this->lightBlock = 255;
	}
	
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if($this->level->level->getBlockID($block->x, $block->y - 1, $block->z) === SNOW_BLOCK && $this->level->level->getBlockID($block->x, $block->y - 2, $block->z) === SNOW_BLOCK){
			$this->level->fastSetBlockUpdate($block->x, $block->y - 1, $block->z, AIR, 0, true);
			$this->level->fastSetBlockUpdate($block->x, $block->y - 2, $block->z, AIR, 0, true);
			$server = ServerAPI::request();
			$e = $server->api->entity->add($this->level, ENTITY_MOB, MOB_SNOWMAN, [
				"x" => $block->x + 0.5,
				"y" => $block->y - 1.95,
				"z" => $block->z + 0.5,
			]);
			if($e instanceof Entity){
				$server->api->entity->spawnToAll($e);
			}
			return true;
		}
		$faces = array(
			0 => 1,
			1 => 2,
			2 => 3,
			3 => 0,
		);
		$this->meta = $faces[$player->entity->getDirection()];
		$this->level->setBlock($block, $this, true, false, true);
		return true;
	}
	
	public function getDrops(Item $item, Player $player){
		return [
			[PUMPKIN, 0, 1]
		];
	}
}