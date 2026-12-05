<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes\Tests;

use NhanAZ\WindChimes\ChimeCatalog;
use PHPUnit\Framework\TestCase;

final class ChimeCatalogTest extends TestCase
{
    public function testCatalogContainsFourteenUniqueDefinitions(): void
    {
        $definitions = ChimeCatalog::definitions();
        $identifiers = array_column($definitions, "identifier");

        self::assertCount(14, $definitions);
        self::assertCount(14, array_unique($identifiers));
        self::assertSame(
            14,
            count(array_filter(
                $definitions,
                static fn(array $definition): bool => str_starts_with($definition["identifier"], "wind_chimes:"),
            )),
        );
    }

    public function testEveryDefinitionHasAClientGeometryAndTexture(): void
    {
        foreach (ChimeCatalog::definitions() as $definition) {
            self::assertNotSame("", $definition["geometry"]);
            self::assertNotSame("", $definition["texture"]);
        }
    }

    public function testEveryDefinitionHasAnEntityBinding(): void
    {
        $definitions = ChimeCatalog::definitions();
        $entityIdentifiers = array_column($definitions, "entityIdentifier");

        self::assertCount(10, array_unique($entityIdentifiers));
        foreach ($definitions as $definition) {
            self::assertTrue(class_exists($definition["entity"]));
        }
    }
}
