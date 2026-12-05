<?php

declare(strict_types=1);

$root = dirname(__DIR__) . DIRECTORY_SEPARATOR . "resources" . DIRECTORY_SEPARATOR . "WindChimes";
$errors = [];

/** @return array<string, mixed> */
$readObject = static function (string $path) use (&$errors): array {
    if (!is_file($path)) {
        $errors[] = "The JSON file $path is missing.";
        return [];
    }

    $contents = file_get_contents($path);
    if ($contents === false) {
        $errors[] = "The JSON file $path could not be read.";
        return [];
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
        $errors[] = "The custom block geometry $geometryId is missing.";
    }
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Validated WindChimes manifest, texture atlases, required assets, and seven custom geometries for fourteen block definitions." . PHP_EOL);
