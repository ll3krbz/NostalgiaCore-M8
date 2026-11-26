<?php

class SpawnEggItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(SPAWN_EGG, $meta, $count, "Spawn Egg");
		$this->meta = $meta;
		$this->isActivable = true;
	}
	
	public function onActivate(Level $level, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$ageable = in_array($this->meta, [MOB_CHICKEN, MOB_COW, MOB_SHEEP, MOB_PIG, MOB_WOLF, MOB_OCELOT, MOB_FOX, MOB_POLAR_BEAR, MOB_TURTLE, MOB_VILLAGER, MOB_VILLAGER_ALT], true);
		$data = array(
			"x" => $block->x + 0.5,
			"y" => $block->y,
			"z" => $block->z + 0.5,
			"IsBaby" => $ageable ? (mt_rand(0, 5) == 0 ? 1 : 0) : 0
		);
		$e = ServerAPI::request()->api->entity->add($block->level, ENTITY_MOB, $this->meta, $data);
		if($e instanceof Entity){
			ServerAPI::request()->api->entity->spawnToAll($e);
			$player->consumeSingleItem();
			return true;
		}
		return false;
	}
}