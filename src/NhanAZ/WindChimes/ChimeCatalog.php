<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

use AxolotlBucketLabs\Customies\Block\BlockDefinition;
use AxolotlBucketLabs\Customies\Block\BlockPalette;
use AxolotlBucketLabs\Customies\Item\CreativeInventoryInfo;
use AxolotlBucketLabs\Customies\Registry\BlockRegistry;
use pocketmine\block\BlockIdentifier;
use pocketmine\inventory\CreativeCategory;

final class ChimeCatalog
{
    /**
     * @var list<array{identifier: string, name: string, geometry: string, texture: string}>
     */
    private const DEFINITIONS = [
        [
            "identifier" => "wind_chimes:iron_chimes",
            "name" => "Iron Wind Chime",
            "geometry" => "geometry.iron_chimes",
            "texture" => "wind_chimes:iron_chimes",
        ],
        [
            "identifier" => "wind_chimes:gold_chimes",
            "name" => "Gold Wind Chime",
            "geometry" => "geometry.gold_chimes",
            "texture" => "wind_chimes:gold_chimes",
        ],
        [
            "identifier" => "wind_chimes:amethyst_chimes",
            "name" => "Amethyst Wind Chime",
            "geometry" => "geometry.amethyst_chimes",
            "texture" => "wind_chimes:amethyst_chimes",
        ],
        [
            "identifier" => "wind_chimes:netherite_chimes",
            "name" => "Netherite Wind Chime",
            "geometry" => "geometry.netherite_chimes",
            "texture" => "wind_chimes:netherite_chimes",
        ],
        [
            "identifier" => "wind_chimes:bamboo_chimes",
            "name" => "Bamboo Wind Chime",
            "geometry" => "geometry.bamboo_chimes",
            "texture" => "wind_chimes:bamboo_chimes",
        ],
        [
            "identifier" => "wind_chimes:carved_bamboo_chimes",
            "name" => "Carved Bamboo Wind Chime",
            "geometry" => "geometry.carved_bamboo_chimes",
            "texture" => "wind_chimes:carved_bamboo_chimes",
        ],
        [
            "identifier" => "wind_chimes:copper_chimes",
            "name" => "Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes",
        ],
        [
            "identifier" => "wind_chimes:copper_chimes_exposed",
            "name" => "Exposed Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes_exposed",
        ],
        [
            "identifier" => "wind_chimes:copper_chimes_weathered",
            "name" => "Weathered Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes_weathered",
        ],
        [
            "identifier" => "wind_chimes:copper_chimes_oxidized",
            "name" => "Oxidized Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes_oxidized",
        ],
        [
            "identifier" => "wind_chimes:waxed_copper_chimes",
            "name" => "Waxed Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes",
        ],
        [
            "identifier" => "wind_chimes:waxed_copper_chimes_exposed",
            "name" => "Waxed Exposed Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes_exposed",
        ],
        [
            "identifier" => "wind_chimes:waxed_copper_chimes_weathered",
            "name" => "Waxed Weathered Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes_weathered",
        ],
        [
            "identifier" => "wind_chimes:waxed_copper_chimes_oxidized",
            "name" => "Waxed Oxidized Copper Chime",
            "geometry" => "geometry.copper_chimes",
            "texture" => "wind_chimes:copper_chimes_oxidized",
        ],
    ];

    /**
     * @return list<array{identifier: string, name: string, geometry: string, texture: string}>
     */
    public static function definitions(): array
    {
        return self::DEFINITIONS;
    }

    public static function register(BlockRegistry $blocks): void
    {
        foreach (self::DEFINITIONS as $definition) {
            $palette = BlockPalette::fullCube($definition["texture"])
                ->withCustomGeometry($definition["geometry"]);
            $blocks->register(new BlockDefinition(
                identifier: $definition["identifier"],
                factory: static fn(int $typeId): WindChimeBlock => new WindChimeBlock(
                    new BlockIdentifier($typeId),
                    $definition["name"],
                ),
                palette: $palette,
                creativeInfo: new CreativeInventoryInfo(category: CreativeCategory::NATURE),
            ));
        }
    }
}
