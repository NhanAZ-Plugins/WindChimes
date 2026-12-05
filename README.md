# WindChimes

![Wind Chimes preview](https://media.forgecdn.net/attachments/1453/787/mcpedl-png.png)

WindChimes is an Axolotl-PM plugin that brings the Wind Chimes add-on to
Axolotl-PM. It registers decorative items and visual entities through
[AxolotlBucketLabs/Customies](https://github.com/AxolotlBucketLabs/Customies)
and publishes the matching client resources through
[ResourcePackManager](https://github.com/AxolotlBucketLabs/ResourcePackManager).

RenKoMC created the original add-on. Visit the author's
[CurseForge profile](https://www.curseforge.com/members/renkomc) or the
[original CurseForge project](https://www.curseforge.com/minecraft-bedrock/addons/wind-chimes)
for the original release, screenshots, and author notes.

This port adapts the Bedrock add-on's models, textures, translations,
animation controllers, and pack metadata into a standalone Axolotl-PM resource
pack. Axolotl-PM does not execute the supplied `DecoBlocksAPI` Behavior Pack.
The plugin reproduces its Wind Chimes behavior natively in PHP. The unrelated
Beachside Furniture pack remains in the supplied source directory and is not
bundled.

## Original add-on reference

The original CurseForge description presents Wind Chimes as interactive
decorations with material-specific sounds. The chimes sway, play ambient
sounds, move faster in rain, and can be silenced or tied in supported states.
This project uses those descriptions and the supplied resource pack as the
reference for the Axolotl-PM port.

### Original gallery

<table>
<tbody>
<tr>
<td colspan="2"><img src="https://media.forgecdn.net/attachments/description/null/description_6b8c8776-df95-4b9d-b46f-896aaf9a48ae.png" alt="Wind Chimes preview 01"></td>
</tr>
<tr>
<td><img src="https://media.forgecdn.net/attachments/description/null/description_4914a6f8-1f6f-449c-952a-46aebcf6ea9b.png" alt="Wind Chimes preview 03"></td>
<td><img src="https://media.forgecdn.net/attachments/description/null/description_8aa48dd2-4b1f-46f2-a260-089a38c8204e.png" alt="Wind Chimes preview 04"></td>
</tr>
<tr>
<td><img src="https://media.forgecdn.net/attachments/description/null/description_7d4f24c1-0286-409b-a6c2-1e5643a378a3.png" alt="Wind Chimes preview 05"></td>
<td><img src="https://media.forgecdn.net/attachments/description/null/description_5d536b96-fc7b-40e5-a9b3-5e565b9d9571.png" alt="Wind Chimes preview 06"></td>
</tr>
<tr>
<td><img src="https://media.forgecdn.net/attachments/description/null/description_d38e5359-85af-45c6-8ffb-adb88ba556fa.png" alt="Wind Chimes preview 07"></td>
<td><img src="https://media.forgecdn.net/attachments/description/null/description_42489945-77ee-411f-95a3-f739c5147748.png" alt="Wind Chimes preview 08"></td>
</tr>
<tr>
<td><img src="https://media.forgecdn.net/attachments/description/null/description_26b6c29a-2ff9-455c-90f9-4371c33f4b11.png" alt="Wind Chimes preview 09"></td>
<td><img src="https://media.forgecdn.net/attachments/description/null/description_baee0edb-3be8-4d17-8d31-e45a9c29ca3a.png" alt="Wind Chimes preview 10"></td>
</tr>
</tbody>
</table>

The images above are embedded from the original CurseForge description. They
remain hosted by CurseForge and are not redistributed in this repository.

## Compatibility

- Axolotl-PM API 5.x
- PHP 8.4
- Customies loaded before WindChimes
- DevTools 4.1.3 for PHAR packaging
- A server resource-pack stack is enabled.
- The server's `force_resources` setting is respected.

The plugin registers fourteen chime items and their matching visual entities.
The creative Items tab lists them in one "Wind Chimes" group with an
amethyst chime icon.

- iron, gold, amethyst, and netherite chimes.
- copper, exposed, weathered, and oxidized copper chimes.
- waxed variants of all four copper stages.
- bamboo and carved bamboo chimes.

The source assets include the original Bedrock entity definitions and
animation controllers. Axolotl-PM registers one Customies actor for each
visual model, then creates the matching entity when a chime item is placed.
The item-plus-entity implementation avoids custom block palettes, which are
not currently reliable for all retail Bedrock clients on Axolotl-PM. The
entity stores the supporting block coordinates, removes itself when that block
is gone, and is saved with its chunk.

Use a chime item on the bottom face of a block to hang it. Each block supports
one chime. The hook sits against the underside of the block. The visual
entity has no client selection box or placement collision.

The resource pack plays chime sounds during idle, rain, and interaction
animations. Its sound definitions set a fade between 2 and 7 blocks.
Aim at the chime or use the underside of its supporting block to interact.
Use an empty hand to ring an untied chime.

Use String to tie and mute copper and the other supported chimes. The
original add-on leaves amethyst chimes untied. Use an empty hand to untie a
chime.

Use a honeycomb on a copper chime to wax it at its current oxidation stage.
An axe removes wax on the first use and scrapes back one oxidation stage
per use on unwaxed copper. Unwaxed chimes can advance one stage at a time
while their chunk ticks. Changing wax or oxidation keeps a chime's tie.
Operators can look at a copper chime within five blocks and use
`/chimeoxidize` to try advancing it one stage immediately. Wax blocks
the command's oxidation attempt. Waxing, removing wax, and scraping play
distinct sounds and show orange, white, and green particles respectively.

The entity stays anchored during water flow and explosions and ignores
damage. Cutting the chime or breaking its support removes it and stops
its current sound.

In Survival and Adventure, waxing and tying use one item. A successful
scrape or cut costs tool durability. Untying returns the stored String,
and cutting the chime or breaking its support drops the chime item and
any stored String. Creative uses no items or tool durability. Removing
or untying a chime in Creative produces no drops, even if it held stored
String. Spectators cannot change chimes.

The `allow-shears-harvest` setting controls cutting. Breaking the support
removes the chime when the server allows the block break.

The default configuration is:

```yaml
allow-shears-harvest: true
```

Set `allow-shears-harvest` to `false` when a server wants only its normal
region-protection rules to control chime removal.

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
php -d phar.readonly=0 .dependencies/DevTools/bin/devtools.php build --project="$PWD" --virions="$PWD/.devtools-virions" --out="$PWD/build" --overwrite
```

The repository workflow performs the complete dependency checkout, PHPStan
Level Max analysis, tests, pack validation, and DevTools build.

## Installation

1. Install `Customies.phar` on the server.
2. Install `WindChimes.phar` from a successful build.
3. Restart the server and accept the resource pack when the client prompts.
4. Find the chimes in the creative Items category, or obtain them through
   the corresponding item identifier.

## Attribution and licensing

RenKoMC's original Bedrock assets and the adapted resource pack use
[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/).
The port adapts the manifest, entity data, animations, sound samples, and
copper binding model. The PHP bridge implements the behavior on Axolotl-PM
and uses GPL-3.0-only. See [LICENSE](LICENSE) and the
[original asset notice](resources/WindChimes/LICENSE.txt).

The project description and preview images were referenced from the
[Wind Chimes CurseForge page](https://www.curseforge.com/minecraft-bedrock/addons/wind-chimes).
Credit for the original add-on remains with RenKoMC.
