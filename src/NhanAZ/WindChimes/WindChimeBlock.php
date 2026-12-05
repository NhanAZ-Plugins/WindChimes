<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

use pocketmine\block\BlockBreakInfo;
use pocketmine\block\BlockIdentifier;
use pocketmine\block\BlockTypeInfo;
use pocketmine\block\Transparent;
use pocketmine\block\utils\SupportType;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\player\Player;

final class WindChimeBlock extends Transparent
{
    public function __construct(
        BlockIdentifier $identifier,
        private readonly string $customIdentifier,
        string $name,
    )
    {
        parent::__construct(
            $identifier,
            $name,
            new BlockTypeInfo(BlockBreakInfo::axe(0.3)),
        );
    }

    /** @return list<AxisAlignedBB> */
    protected function recalculateCollisionBoxes(): array
    {
        return [];
    }

    public function getSupportType(int $facing): SupportType
    {
        return SupportType::NONE;
    }

    public function getCustomIdentifier(): string
    {
        return $this->customIdentifier;
    }

    public function onInteract(
        Item $item,
        int $face,
        Vector3 $clickVector,
        ?Player $player = null,
        array &$returnedItems = [],
    ): bool {
        if ($player === null) {
            return false;
        }

        if ($item->equals(VanillaItems::STRING())) {
            return WindChimeEntity::toggleStringAtBlock($this, $player);
        }

        return WindChimeEntity::ringAtBlock($this);
    }
}
