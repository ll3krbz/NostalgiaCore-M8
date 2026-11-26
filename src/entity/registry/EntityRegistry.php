<?php

class EntityRegistry{
	public static $entityList;

	public static function registerEntities(){
		ConsoleAPI::info("Registering entities...");
		self::$entityList = new EntityList();
		self::registerEntity(Pig::class);
		self::registerEntity(Chicken::class);
		self::registerEntity(Sheep::class);
		self::registerEntity(Cow::class);
		self::registerEntity(Wolf::class);
		self::registerEntity(Villager::class);
		self::registerEntity(VillagerAlt::class);
		self::registerEntity(Squid::class);
		self::registerEntity(Snowman::class);
		self::registerEntity(Ocelot::class);
		self::registerEntity(PolarBear::class);
		self::registerEntity(Cod::class);
		self::registerEntity(Salmon::class);
		self::registerEntity(Pufferfish::class);
		self::registerEntity(TropicalFish::class);
		self::registerEntity(Fox::class);
		self::registerEntity(Turtle::class);
		self::registerEntity(Frog::class);
		self::registerEntity(Creeper::class);
		self::registerEntity(PigZombie::class);
		self::registerEntity(Skeleton::class);
		self::registerEntity(Spider::class);
		self::registerEntity(Zombie::class);
		self::registerEntity(Slime::class);
		self::registerEntity(ZombieVillager::class);
		self::registerEntity(ZombieVillagerAlt::class);
		self::registerEntity(Giant::class);
		self::registerEntity(Boat::class);
		self::registerEntity(ItemFrame::class);
		self::registerEntity(ArmorStand::class);
		self::registerEntity(FishingHook::class);
		self::registerEntity(Arrow::class);
		self::registerEntity(PrimedTNT::class);
		self::registerEntity(Painting::class);
		self::registerEntity(Minecart::class);
		self::registerEntity(FallingSand::class);
		self::registerEntity(ItemEntity::class);
		self::registerEntity(ThrownEgg::class);
		self::registerEntity(ThrownSnowball::class);
	}

	public static function registerEntity($className){
		$class = new \ReflectionClass($className);
		if(is_a($className, Entity::class, true) and !$class->isAbstract()){
			self::$entityList->addEntity(new PropertyEntity($className::CLASS_TYPE, $className::TYPE, $className));
			return true;
		}
		return false;
	}
}