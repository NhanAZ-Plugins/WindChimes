# WindChimes

![Wind Chimes preview](https://media.forgecdn.net/attachments/1453/787/mcpedl-png.png)

WindChimes is an Axolotl-PM plugin that brings the Wind Chimes add-on to
Axolotl-PM. It registers the decorative blocks through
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
decorative blocks with material-specific sounds. The chimes sway, play ambient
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

The plugin registers fourteen single-state decorative blocks:

- iron, gold, amethyst, and netherite chimes.
- copper, exposed, weathered, and oxidized copper chimes.
- waxed variants of all four copper stages.
- bamboo and carved bamboo chimes.

The source assets include the original Bedrock entity definitions and
animation controllers. Axolotl-PM registers one Customies actor for each
visual model, then creates the matching entity when a chime block is placed.
The entity stores its source block coordinates, removes itself when that block
is gone, and is saved with its chunk.

The original pack's ambient behavior is client-side. The idle animation
controllers play sounds while the entity is rendered in a player's view, and
their rain states use the Bedrock `q.is_raining` query. A right-click on the
block or entity sets the server entity's `SITTING` metadata flag for three
seconds. The matching `interact_0` animation then plays the original
interaction movement and sound. This preserves the add-on's visible and audio
behavior without executing the supplied DecoBlocksAPI Behavior Pack.

String interactions now drive the original tied and silenced state through the
plugin bridge. The first string interaction attaches the chime to the player,
sets the entity's `LEASHED` flag, sends the player's runtime ID through
`LEAD_HOLDER_EID`, and activates the existing leash animations. A second
string interaction detaches and unsilences the chime.

The runtime ID is only used for current network sessions. The entity stores the
holder UUID and tied state in NBT, clears the runtime holder when the player
leaves or changes world, and restores it when that player returns to the chime's
world. String is consumed in survival modes and is not consumed in creative.
This is implemented at plugin level because Customies provides registration,
not leash lifecycle behavior.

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

The project description and preview images were referenced from the
[Wind Chimes CurseForge page](https://www.curseforge.com/minecraft-bedrock/addons/wind-chimes).
Credit for the original add-on remains with RenKoMC.
