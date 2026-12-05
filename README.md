# WindChimes

WindChimes is an Axolotl-PM plugin that registers the Wind Chimes decorative
blocks through [AxolotlBucketLabs/Customies](https://github.com/AxolotlBucketLabs/Customies)
and publishes the matching client resources through
[ResourcePackManager](https://github.com/AxolotlBucketLabs/ResourcePackManager).

The original input is the Bedrock add-on by RenKoMC. Its models, textures,
translations, and pack metadata are adapted into a standalone Axolotl-PM
resource pack. The supplied `DecoBlocksAPI` Behavior Pack is not a PHP runtime
dependency and is not executed by Axolotl-PM; block registration and lifecycle
are implemented natively in this project instead. The unrelated Beachside
Furniture pack remains in the supplied source directory and is not bundled.

## Compatibility

- Axolotl-PM API 5.x
- PHP 8.4
- Customies loaded before WindChimes
- DevTools 4.1.3 for PHAR packaging
- A server resource-pack stack enabled; `force_resources` is respected from the
  server's current setting

The plugin registers fourteen single-state decorative blocks:

- iron, gold, amethyst, and netherite chimes;
- copper, exposed, weathered, and oxidized copper chimes;
- waxed variants of all four copper stages;
- bamboo and carved bamboo chimes.

The source assets include Bedrock animation and entity definitions for the
original add-on. Axolotl-PM's Customies block palette uses the extracted block
geometry directly, while the server-side behavior remains the native custom
block lifecycle. The original Bedrock-only entity animation controllers are
retained in the source pack for attribution but are not required to register
the PHP blocks.

## Development

Install dependencies and point PHPStan at compatible source checkouts:

```powershell
composer install
$env:CUSTOMIES_ROOT = "C:\path\to\Customies"
$env:AXOLOTL_POCKETMINE_ROOT = "C:\path\to\Axolotl-PM"
composer run check
```

Build the PHAR with DevTools 4.1.3:

```powershell
php .dependencies/DevTools/bin/devtools.php prepare --project="$PWD" --virions="$PWD/.devtools-virions" --json
```

The repository workflow performs the complete dependency checkout, PHPStan
Level Max analysis, tests, pack validation, and DevTools build.

## Installation

1. Install `Customies.phar` on the server.
2. Install `WindChimes.phar` from a successful build.
3. Restart the server and accept the resource pack when the client prompts.
4. Find the chimes in the creative Nature category, or obtain them through
   the corresponding custom block identifier.

## Attribution and licensing

The original Bedrock asset license is preserved at
`resources/WindChimes/LICENSE.txt`:
`CC BY-NC-SA 4.0`, © RenKoMC. This fork changes the pack manifest, removes the
Bedrock behavior-pack dependency from the runtime pack, adds Customies block
geometry metadata, and supplies the PHP bridge. The adapted assets remain
under the same license. See `LICENSE` for the separation between bridge code
and adapted assets.
