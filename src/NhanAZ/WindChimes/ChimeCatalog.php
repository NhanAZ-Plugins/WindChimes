<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

use AxolotlBucketLabs\Customies\Block\BlockDefinition;
use AxolotlBucketLabs\Customies\Block\BlockMaterialInstance;
use AxolotlBucketLabs\Customies\Block\BlockPalette;
use AxolotlBucketLabs\Customies\Entity\EntityDefinition;
use AxolotlBucketLabs\Customies\Item\CreativeInventoryInfo;
use AxolotlBucketLabs\Customies\Registry\BlockRegistry;
use AxolotlBucketLabs\Customies\Registry\EntityRegistry;
use pocketmine\block\BlockIdentifier;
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
            "identifier" => "wind_chimes:amethyst_chimes",
            "name" => "Amethyst Wind Chime",
            "geometry" => "geometry.amethyst_chimes",
            "texture" => "wind_chimes:amethyst_chimes",
            "entityIdentifier" => "wind_chimes:amethyst_chimes",
            "entity" => AmethystChimeEntity::class,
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

    public static function spawnEntityForBlock(WindChimeBlock $block, float $yaw = 0.0): ?WindChimeEntity
    {
        foreach ($block->getPosition()->getWorld()->getEntities() as $entity) {
            if ($entity instanceof WindChimeEntity && $entity->matchesBlock($block)) {
                return $entity;
            }
        }

        return match ($block->getCustomIdentifier()) {
            "wind_chimes:iron_chimes" => IronChimeEntity::fromBlock($block, $yaw),
            "wind_chimes:gold_chimes" => GoldChimeEntity::fromBlock($block, $yaw),
            "wind_chimes:amethyst_chimes" => AmethystChimeEntity::fromBlock($block, $yaw),
            "wind_chimes:netherite_chimes" => NetheriteChimeEntity::fromBlock($block, $yaw),
            "wind_chimes:bamboo_chimes" => BambooChimeEntity::fromBlock($block, $yaw),
            "wind_chimes:carved_bamboo_chimes" => CarvedBambooChimeEntity::fromBlock($block, $yaw),
            "wind_chimes:copper_chimes", "wind_chimes:waxed_copper_chimes" => CopperChimeEntity::fromBlock($block, $yaw),
            "wind_chimes:copper_chimes_exposed", "wind_chimes:waxed_copper_chimes_exposed" => ExposedCopperChimeEntity::fromBlock($block, $yaw),
            "wind_chimes:copper_chimes_weathered", "wind_chimes:waxed_copper_chimes_weathered" => WeatheredCopperChimeEntity::fromBlock($block, $yaw),
            "wind_chimes:copper_chimes_oxidized", "wind_chimes:waxed_copper_chimes_oxidized" => OxidizedCopperChimeEntity::fromBlock($block, $yaw),
            default => null,
        };
    }

    public static function register(BlockRegistry $blocks): void
    {
        foreach (self::DEFINITIONS as $definition) {
            $palette = BlockPalette::customGeometry(
                geometryIdentifier: $definition["geometry"],
                materials: [
                    "*" => BlockMaterialInstance::opaque($definition["texture"]),
                ],
            );
            $blocks->register(new BlockDefinition(
                identifier: $definition["identifier"],
                factory: static fn(int $typeId): WindChimeBlock => new WindChimeBlock(
                    new BlockIdentifier($typeId),
                    $definition["identifier"],
                    $definition["name"],
                ),
                palette: $palette,
                creativeInfo: new CreativeInventoryInfo(category: CreativeCategory::NATURE),
            ));
        }
    }
}
