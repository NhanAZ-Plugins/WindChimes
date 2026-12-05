<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

use pocketmine\entity\Entity;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\Location;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataCollection;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataFlags;
use pocketmine\player\Player;

/** @phpstan-consistent-constructor */
abstract class WindChimeEntity extends Entity
{
    private const TAG_BLOCK_IDENTIFIER = "WindChimeBlockIdentifier";
    private const TAG_ORIGIN_X = "WindChimeOriginX";
    private const TAG_ORIGIN_Y = "WindChimeOriginY";
    private const TAG_ORIGIN_Z = "WindChimeOriginZ";

    private string $blockIdentifier = "";
    private int $originX = 0;
    private int $originY = 0;
    private int $originZ = 0;
    private int $interactionTicks = 0;

    public static function fromBlock(WindChimeBlock $block, float $yaw = 0.0): static
    {
        $position = $block->getPosition();
        $entity = new static(
            Location::fromObject(
                $position->add(0.5, 0.0, 0.5),
                $position->getWorld(),
                $yaw,
            ),
        );
        $entity->setOrigin($block);

        return $entity;
    }

    public function saveNBT(): CompoundTag
    {
        return parent::saveNBT()
            ->setString(self::TAG_BLOCK_IDENTIFIER, $this->blockIdentifier)
            ->setInt(self::TAG_ORIGIN_X, $this->originX)
            ->setInt(self::TAG_ORIGIN_Y, $this->originY)
            ->setInt(self::TAG_ORIGIN_Z, $this->originZ);
    }

    public function onInteract(Player $player, Vector3 $clickPos): bool
    {
        return $this->ring();
    }

    public function matchesBlock(WindChimeBlock $block): bool
    {
        $position = $block->getPosition();

        return $position->getWorld() === $this->getWorld()
            && $position->getFloorX() === $this->originX
            && $position->getFloorY() === $this->originY
            && $position->getFloorZ() === $this->originZ
            && $block->getCustomIdentifier() === $this->blockIdentifier;
    }

    public function ring(): bool
    {
        if ($this->isClosed() || !$this->isAlive()) {
            return false;
        }

        $this->interactionTicks = 60;
        $this->networkPropertiesDirty = true;
        $this->scheduleUpdate();

        return true;
    }

    public static function ringAtBlock(WindChimeBlock $block): bool
    {
        foreach ($block->getPosition()->getWorld()->getEntities() as $entity) {
            if ($entity instanceof self && $entity->matchesBlock($block)) {
                return $entity->ring();
            }
        }

        return ChimeCatalog::spawnEntityForBlock($block)?->ring() ?? false;
    }

    protected function initEntity(CompoundTag $nbt): void
    {
        parent::initEntity($nbt);

        $this->blockIdentifier = $nbt->getString(self::TAG_BLOCK_IDENTIFIER, "");
        $this->originX = $nbt->getInt(self::TAG_ORIGIN_X, $this->getLocation()->getFloorX());
        $this->originY = $nbt->getInt(self::TAG_ORIGIN_Y, $this->getLocation()->getFloorY());
        $this->originZ = $nbt->getInt(self::TAG_ORIGIN_Z, $this->getLocation()->getFloorZ());
    }

    protected function entityBaseTick(int $tickDiff = 1): bool
    {
        parent::entityBaseTick($tickDiff);

        if ($this->interactionTicks > 0) {
            $this->interactionTicks = max(0, $this->interactionTicks - $tickDiff);
            if ($this->interactionTicks === 0) {
                $this->networkPropertiesDirty = true;
            }
        }

        if ($this->ticksLived % 10 === 0 && !$this->isOriginBlockStillPresent()) {
            $this->flagForDespawn();
        }

        return true;
    }

    protected function getInitialSizeInfo(): EntitySizeInfo
    {
        return new EntitySizeInfo(1.0, 0.8);
    }

    protected function getInitialDragMultiplier(): float
    {
        return 0.0;
    }

    protected function getInitialGravity(): float
    {
        return 0.0;
    }

    protected function syncNetworkData(EntityMetadataCollection $properties): void
    {
        parent::syncNetworkData($properties);
        $properties->setGenericFlag(EntityMetadataFlags::SITTING, $this->interactionTicks > 0);
        $properties->setGenericFlag(EntityMetadataFlags::HAS_COLLISION, false);
        $properties->setGenericFlag(EntityMetadataFlags::AFFECTED_BY_GRAVITY, false);
    }

    private function setOrigin(WindChimeBlock $block): void
    {
        $position = $block->getPosition();
        $this->blockIdentifier = $block->getCustomIdentifier();
        $this->originX = $position->getFloorX();
        $this->originY = $position->getFloorY();
        $this->originZ = $position->getFloorZ();
    }

    private function isOriginBlockStillPresent(): bool
    {
        $block = $this->getWorld()->getBlockAt($this->originX, $this->originY, $this->originZ);

        return $block instanceof WindChimeBlock
            && $block->getCustomIdentifier() === $this->blockIdentifier;
    }
}
