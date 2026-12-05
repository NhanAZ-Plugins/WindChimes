<?php

declare(strict_types=1);

$root = dirname(__DIR__) . DIRECTORY_SEPARATOR . "resources" . DIRECTORY_SEPARATOR . "WindChimes";
$errors = [];

/** @return array<string, mixed> */
$readObject = static function (string $path, bool $allowComments = false) use (&$errors): array {
    if (!is_file($path)) {
        $errors[] = "The JSON file $path is missing.";
        return [];
    }

    $contents = file_get_contents($path);
    if ($contents === false) {
        $errors[] = "The JSON file $path could not be read.";
        return [];
    }

    if ($allowComments) {
        // Treat comment-like text inside JSON strings as part of the string.
        $contents = preg_replace('~"(?:\\\\.|[^"\\\\])*"(*SKIP)(*F)|//[^\r\n]*|/\*.*?\*/~s', "", $contents);
        if ($contents === null) {
            $errors[] = "The comments in $path could not be stripped.";
            return [];
        }
    }

    try {
        $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        $errors[] = "The JSON file $path is invalid. The parser reported {$exception->getMessage()}.";
        return [];
    }

    if (!is_array($decoded) || array_is_list($decoded)) {
        $errors[] = "The JSON root in $path must be an object.";
        return [];
    }

    /** @var array<string, mixed> $decoded */
    return $decoded;
};

$requiredFiles = [
    "manifest.json",
    "LICENSE.txt",
    "texts/en_US.lang",
    "textures/terrain_texture.json",
    "textures/item_texture.json",
];
foreach ($requiredFiles as $relativePath) {
    if (!is_file($root . DIRECTORY_SEPARATOR . str_replace("/", DIRECTORY_SEPARATOR, $relativePath))) {
        $errors[] = "The required pack file $relativePath is missing.";
    }
}

$legacyBlockPalette = $root . DIRECTORY_SEPARATOR . "blocks.json";
if (is_file($legacyBlockPalette)) {
    $errors[] = "The runtime pack must not include blocks.json; WindChimes uses item-plus-entity placement.";
}

$packIterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
);
foreach ($packIterator as $entry) {
    if (!$entry instanceof SplFileInfo || !$entry->isFile() || !str_ends_with(strtolower($entry->getFilename()), ".json")) {
        continue;
    }

    if ($entry->getSize() === 0) {
        $relativePath = str_replace(DIRECTORY_SEPARATOR, "/", substr($entry->getPathname(), strlen($root) + 1));
        $errors[] = "The JSON file $relativePath must not be empty.";
    }
}

$manifest = $readObject($root . DIRECTORY_SEPARATOR . "manifest.json");
$header = $manifest["header"] ?? null;
if (!is_array($header) || !is_string($header["uuid"] ?? null) || preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $header["uuid"]) !== 1) {
    $errors[] = "The pack manifest must contain a valid header UUID.";
}
if (($manifest["dependencies"] ?? null) !== null) {
    $errors[] = "The runtime pack must not depend on the Bedrock DecoBlocks Behavior Pack.";
}

$terrain = $readObject($root . DIRECTORY_SEPARATOR . "textures" . DIRECTORY_SEPARATOR . "terrain_texture.json");
$itemTexture = $readObject($root . DIRECTORY_SEPARATOR . "textures" . DIRECTORY_SEPARATOR . "item_texture.json");
$expectedTextures = [
    "wind_chimes:iron_chimes",
    "wind_chimes:gold_chimes",
    "wind_chimes:amethyst_chimes",
    "wind_chimes:netherite_chimes",
    "wind_chimes:bamboo_chimes",
    "wind_chimes:carved_bamboo_chimes",
    "wind_chimes:copper_chimes",
    "wind_chimes:copper_chimes_exposed",
    "wind_chimes:copper_chimes_weathered",
    "wind_chimes:copper_chimes_oxidized",
    "wind_chimes:waxed_copper_chimes",
    "wind_chimes:waxed_copper_chimes_exposed",
    "wind_chimes:waxed_copper_chimes_weathered",
    "wind_chimes:waxed_copper_chimes_oxidized",
];
foreach (["terrain" => $terrain, "items" => $itemTexture] as $atlasName => $atlas) {
    $textureData = $atlas["texture_data"] ?? null;
    if (!is_array($textureData)) {
        $errors[] = ucfirst($atlasName) . " texture atlas has no texture_data object.";
        continue;
    }
    foreach ($expectedTextures as $textureKey) {
        if (!isset($textureData[$textureKey])) {
            $errors[] = "The $atlasName texture alias $textureKey is missing.";
        }
    }
}

$expectedGeometries = [
    "geometry.iron_chimes",
    "geometry.gold_chimes",
    "geometry.amethyst_chimes",
    "geometry.netherite_chimes",
    "geometry.bamboo_chimes",
    "geometry.carved_bamboo_chimes",
    "geometry.copper_chimes",
];
$geometryIds = [];
$geometryRoot = $root . DIRECTORY_SEPARATOR . "models" . DIRECTORY_SEPARATOR . "blocks" . DIRECTORY_SEPARATOR . "wind_chimes";
$geometryPaths = [];
if (is_dir($geometryRoot)) {
    $iterator = new DirectoryIterator($geometryRoot);
    foreach ($iterator as $entry) {
        if (!$entry->isDot() && $entry->isFile() && str_ends_with($entry->getFilename(), ".geo.json")) {
            $geometryPaths[] = $entry->getPathname();
        }
    }
}
foreach ($geometryPaths as $geometryPath) {
    $geometryFile = $readObject($geometryPath);
    $geometries = $geometryFile["minecraft:geometry"] ?? null;
    if (!is_array($geometries)) {
        $errors[] = "The geometry file $geometryPath has no minecraft:geometry list.";
        continue;
    }
    foreach ($geometries as $geometry) {
        if (!is_array($geometry) || !is_array($geometry["description"] ?? null) || !is_string($geometry["description"]["identifier"] ?? null)) {
            $errors[] = "The geometry file $geometryPath has an invalid description.";
            continue;
        }
        $geometryIds[] = $geometry["description"]["identifier"];
    }
}
foreach ($expectedGeometries as $geometryId) {
    if (!in_array($geometryId, $geometryIds, true)) {
        $errors[] = "The client geometry $geometryId is missing.";
    }
}

$soundFile = $readObject("$root/sounds/sound_definitions.json", allowComments: true);
$sounds = $soundFile["sound_definitions"] ?? null;
if (!is_array($sounds) || $sounds === []) {
    $errors[] = "The pack has no chime sound definitions.";
} else {
    foreach ($sounds as $soundName => $sound) {
        if (!is_array($sound) || ($sound["min_distance"] ?? null) !== 2 || ($sound["max_distance"] ?? null) !== 7) {
            $errors[] = "The sound $soundName must attenuate between 2 and 7 blocks.";
            continue;
        }

        $samples = $sound["sounds"] ?? null;
        if (!is_array($samples) || $samples === []) {
            $errors[] = "The sound $soundName has no samples.";
            continue;
        }

        foreach ($samples as $sample) {
            $samplePath = is_string($sample) ? "$root/$sample.ogg" : "";
            $identification = is_file($samplePath) ? file_get_contents($samplePath, length: 64) : false;
            $vorbisHeader = is_string($identification) ? strpos($identification, "\x01vorbis") : false;
            if ($vorbisHeader === false || ($identification[$vorbisHeader + 11] ?? null) !== "\x01") {
                $errors[] = "The sound $soundName must refer to an existing mono Vorbis sample.";
            }
        }
    }
}

/** @param array<string, mixed> $object */
$readPath = static function (array $object, string ...$keys): mixed {
    $value = $object;
    foreach ($keys as $key) {
        if (!is_array($value)) {
            return null;
        }
        $value = $value[$key] ?? null;
    }
    return $value;
};

foreach (["amethyst", "bamboo", "carved_bamboo", "copper", "gold", "iron", "netherite"] as $chimeName) {
    $family = $chimeName . "_chimes";
    $controller = $readObject("$root/animation_controllers/$family.animation_controllers.json", allowComments: true);
    $animation = $readObject("$root/animations/$family.animation.json", allowComments: true);
    $controllerId = "controller.animation.$family" . "_movement";
    $interaction = $readPath($controller, "animation_controllers", $controllerId, "states", "interaction", "animations");
    $animationDefinitions = $animation["animations"] ?? null;
    if (!is_array($interaction) || $interaction === [] || !is_array($animationDefinitions)) {
        $errors[] = "The $family controller must bind an interaction animation.";
        continue;
    }

    foreach (["move_sounds", "move_rain_sounds"] as $track) {
        $effects = $readPath($animationDefinitions, "animation.{$family}_$track", "sound_effects");
        if (!is_array($effects) || $effects === []) {
            $errors[] = "The $family $track animation must play chime sounds.";
        }
    }

    $variants = $chimeName === "copper" ? ['', '_exposed', '_weathered', '_oxidized'] : [''];
    foreach ($variants as $suffix) {
        $entityName = $family . $suffix;
        $entity = $readObject("$root/entity/$entityName.entity.json", allowComments: true);
        $aliases = $readPath($entity, "minecraft:client_entity", "description", "animations");
        if (!is_array($aliases)) {
            $errors[] = "The $entityName client entity has no animation bindings.";
            continue;
        }
        foreach ($interaction as $alias) {
            $definition = is_string($alias) ? ($aliases[$alias] ?? null) : null;
            if (!is_string($definition) || !isset($animationDefinitions[$definition])) {
                $errors[] = "The $entityName client entity has an unresolved interaction animation.";
                continue;
            }
            $effects = $readPath($animationDefinitions, $definition, "sound_effects");
            if (!is_array($effects) || $effects === []) {
                $errors[] = "The $entityName interaction animation must play a chime sound.";
            }
        }
    }
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Validated the WindChimes manifest, atlases, geometries, sound ranges, and client interaction animations." . PHP_EOL);
