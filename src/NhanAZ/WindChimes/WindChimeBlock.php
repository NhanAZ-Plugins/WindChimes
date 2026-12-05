<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

use pocketmine\block\BlockBreakInfo;
use pocketmine\block\BlockIdentifier;
use pocketmine\block\BlockTypeInfo;
use pocketmine\block\Transparent;
use pocketmine\block\utils\SupportType;
use pocketmine\math\AxisAlignedBB;

final class WindChimeBlock extends Transparent
{
    public function __construct(BlockIdentifier $identifier, string $name)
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
}
