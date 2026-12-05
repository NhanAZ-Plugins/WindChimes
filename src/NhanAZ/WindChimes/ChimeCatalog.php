<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

use AxolotlBucketLabs\Customies\Entity\EntityDefinition;
use AxolotlBucketLabs\Customies\Item\CreativeInventoryInfo;
use AxolotlBucketLabs\Customies\Item\ItemComponents;
use AxolotlBucketLabs\Customies\Item\ItemDefinition;
use AxolotlBucketLabs\Customies\Registry\EntityRegistry;
use AxolotlBucketLabs\Customies\Registry\ItemRegistry;
use pocketmine\block\Block;
use pocketmine\item\ItemIdentifier;
use pocketmine\item\StringToItemParser;
use pocketmine\inventory\CreativeCategory;

final class ChimeCatalog
{
    /**
     * @var list<array{
     *     identifier: string,
     *     name: string,
     *     geometry: string,
     *     texture: string,
     *     entityIdentifier: string,
     *     entity: class-string<WindChimeEntity>
     * }>
     */
    private const DEFINITIONS = [
        [
            "identifier" => "wind_chimes:amethyst_chimes",
            "name" => "Amethyst Wind Chime",
            "geometry" => "geometry.amethyst_chimes",
            "texture" => "wind_chimes:amethyst_chimes",
            "entityIdentifier" => "wind_chimes:amethyst_chimes",
            "entity" => AmethystChimeEntity::class,
        ],
        [
            "identifier" => "wind_chimes:iron_chimes",
            "name" => "Iron Wind Chime",
            "geometry" => "geometry.iron_chimes",
            "texture" => "wind_chimes:iron_chimes",
            "entityIdentifier" => "wind_chimes:iron_chimes",
            "entity" => IronChimeEntity::class,
        ],
        [
            "identifier" => "wind_chimes:gold_chimes",
            "name" => "Gold Wind Chime",
            "geometry" => "geometry.gold_chimes",
            "texture" => "wind_chimes:gold_chimes",
            "entityIdentifier" => "wind_chimes:gold_chimes",
            "entity" => GoldChimeEntity::class,
        ],
        [
            "identifier" => "wind_chimes:netherite_chimes",
            "name" => "Netherite Wind Chime",
            "geometry" => "geometry.netherite_chimes",
            "texture" => "wind_chimes:netherite_chimes",
            "entityIdentifier" => "wind_chimes:netherite_chimes",
            "entity" => NetheriteChimeEntity::class,
        ],
        [
            "identifier" => "wind_chimes:bamboo_chimes",
            "name" => "Bamboo Wind Chime",
            "geometry" => "geometry.bamboo_chimes",
            "texture" => "wind_chimes:bamboo_chimes",
            "entityIdentifier" => "wind_chimes:bamboo_chimes",
            "entity" => BambooChimeEntity::class,
        ],
        [
            "identifier" => "wind_chimes:carved_bamboo_chimes",
            "name" => "Carved Bamboo Wind Chime",
            "geometry" => "geometry.carved_bamboo_chimes",
            "texture" => "wind_chimes:carved_bamboo_chimes",
            "entityIdentifier" => "wind_chimes:carved_bamboo_chimes",
            "entity" => CarvedBambooChimeEntity::class,
        ],
        [
            "identifier" => "wind_chimes:copper_chimes",
            "name" => "Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes",
            "entityIdentifier" => "wind_chimes:copper_chimes",
            "entity" => CopperChimeEntity::class,
        ],
        [
            "identifier" => "wind_chimes:copper_chimes_exposed",
            "name" => "Exposed Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes_exposed",
            "entityIdentifier" => "wind_chimes:copper_chimes_exposed",
            "entity" => ExposedCopperChimeEntity::class,
        ],
        [
            "identifier" => "wind_chimes:copper_chimes_weathered",
            "name" => "Weathered Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes_weathered",
            "entityIdentifier" => "wind_chimes:copper_chimes_weathered",
            "entity" => WeatheredCopperChimeEntity::class,
        ],
        [
            "identifier" => "wind_chimes:copper_chimes_oxidized",
            "name" => "Oxidized Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes_oxidized",
            "entityIdentifier" => "wind_chimes:copper_chimes_oxidized",
            "entity" => OxidizedCopperChimeEntity::class,
        ],
        [
            "identifier" => "wind_chimes:waxed_copper_chimes",
            "name" => "Waxed Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes",
            "entityIdentifier" => "wind_chimes:copper_chimes",
            "entity" => CopperChimeEntity::class,
        ],
        [
            "identifier" => "wind_chimes:waxed_copper_chimes_exposed",
            "name" => "Waxed Exposed Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes_exposed",
            "entityIdentifier" => "wind_chimes:copper_chimes_exposed",
            "entity" => ExposedCopperChimeEntity::class,
        ],
        [
            "identifier" => "wind_chimes:waxed_copper_chimes_weathered",
            "name" => "Waxed Weathered Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes_weathered",
            "entityIdentifier" => "wind_chimes:copper_chimes_weathered",
            "entity" => WeatheredCopperChimeEntity::class,
        ],
        [
            "identifier" => "wind_chimes:waxed_copper_chimes_oxidized",
            "name" => "Waxed Oxidized Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes_oxidized",
            "entityIdentifier" => "wind_chimes:copper_chimes_oxidized",
            "entity" => OxidizedCopperChimeEntity::class,
        ],
    ];

    /**
     * @return list<array{
     *     identifier: string,
     *     name: string,
     *     geometry: string,
     *     texture: string,
     *     entityIdentifier: string,
     *     entity: class-string<WindChimeEntity>
     * }>
     */
    public static function definitions(): array
    {
        return self::DEFINITIONS;
    }

    public static function itemForIdentifier(string $identifier): ?WindChimeItem
    {
        $item = StringToItemParser::getInstance()->parse($identifier);

        return $item instanceof WindChimeItem ? $item : null;
    }

    public static function registerEntities(EntityRegistry $entities): void
    {
        $registered = [];
        foreach (self::DEFINITIONS as $definition) {
            if (isset($registered[$definition["entityIdentifier"]])) {
                continue;
            }

            $entities->register(new EntityDefinition(
                identifier: $definition["entityIdentifier"],
                className: $definition["entity"],
            ));
            $registered[$definition["entityIdentifier"]] = true;
        }
    }

    public static function registerItems(ItemRegistry $items): void
    {
        // Customies uses the first registered item as the group icon.
        $creativeInfo = new CreativeInventoryInfo(category: CreativeCategory::ITEMS, groupName: "Wind Chimes");
        foreach (self::DEFINITIONS as $definition) {
            $items->register(new ItemDefinition(
                identifier: $definition["identifier"],
                factory: static fn(int $typeId): WindChimeItem => new WindChimeItem(
                    new ItemIdentifier($typeId),
                    $definition["name"],
                    $definition["identifier"],
                ),
                components: ItemComponents::create()
                    ->icon($definition["identifier"]),
                creativeInfo: $creativeInfo,
            ));
        }
    }

    public static function spawnEntityAtSupport(string $identifier, Block $support, float $yaw = 0.0): ?WindChimeEntity
    {
        if (WindChimeEntity::findAtSupport($support) !== null) {
            return null;
        }

        $entity = match ($identifier) {
            "wind_chimes:iron_chimes" => IronChimeEntity::fromSupport($support, $identifier, $yaw),
            "wind_chimes:gold_chimes" => GoldChimeEntity::fromSupport($support, $identifier, $yaw),
            "wind_chimes:amethyst_chimes" => AmethystChimeEntity::fromSupport($support, $identifier, $yaw),
            "wind_chimes:netherite_chimes" => NetheriteChimeEntity::fromSupport($support, $identifier, $yaw),
            "wind_chimes:bamboo_chimes" => BambooChimeEntity::fromSupport($support, $identifier, $yaw),
            "wind_chimes:carved_bamboo_chimes" => CarvedBambooChimeEntity::fromSupport($support, $identifier, $yaw),
            "wind_chimes:copper_chimes", "wind_chimes:waxed_copper_chimes" => CopperChimeEntity::fromSupport($support, $identifier, $yaw),
            "wind_chimes:copper_chimes_exposed", "wind_chimes:waxed_copper_chimes_exposed" => ExposedCopperChimeEntity::fromSupport($support, $identifier, $yaw),
            "wind_chimes:copper_chimes_weathered", "wind_chimes:waxed_copper_chimes_weathered" => WeatheredCopperChimeEntity::fromSupport($support, $identifier, $yaw),
            "wind_chimes:copper_chimes_oxidized", "wind_chimes:waxed_copper_chimes_oxidized" => OxidizedCopperChimeEntity::fromSupport($support, $identifier, $yaw),
            default => null,
        };

        $entity?->spawnToAll();

        return $entity;
    }
}
