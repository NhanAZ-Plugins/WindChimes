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
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use pocketmine\player\Player;
use pocketmine\Server;

/** @phpstan-consistent-constructor */
abstract class WindChimeEntity extends Entity
{
    private const TAG_BLOCK_IDENTIFIER = "WindChimeBlockIdentifier";
    private const TAG_ORIGIN_X = "WindChimeOriginX";
    private const TAG_ORIGIN_Y = "WindChimeOriginY";
    private const TAG_ORIGIN_Z = "WindChimeOriginZ";
    private const TAG_TIED = "WindChimeTied";
    private const TAG_LEASH_HOLDER_UUID = "WindChimeLeashHolderUuid";

    private string $blockIdentifier = "";
    private int $originX = 0;
    private int $originY = 0;
    private int $originZ = 0;
    private int $interactionTicks = 0;
    private bool $tied = false;
    private ?string $leashHolderUuid = null;
    private ?int $leashHolderRuntimeId = null;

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
            ->setInt(self::TAG_ORIGIN_Z, $this->originZ)
            ->setByte(self::TAG_TIED, $this->tied ? 1 : 0)
            ->setString(self::TAG_LEASH_HOLDER_UUID, $this->leashHolderUuid ?? "");
    }

    public function onInteract(Player $player, Vector3 $clickPos): bool
    {
        return $this->ring();
    }

    /**
     * Toggles the original string interaction. A tied chime is silent and
     * keeps a leash holder UUID so the client rope can be restored later.
     */
    public function toggleStringState(Player $player): bool
    {
        if ($this->isClosed() || !$this->isAlive()) {
            return false;
        }

        if ($this->tied) {
            $this->detach();

            return true;
        }

        return $this->attachToPlayer($player);
    }

    public static function toggleStringAtBlock(WindChimeBlock $block, Player $player): bool
    {
        $entity = self::findAtBlock($block) ?? ChimeCatalog::spawnEntityForBlock(
            $block,
            $player->getLocation()->yaw,
        );

        return $entity?->toggleStringState($player) ?? false;
    }

    public function isTied(): bool
    {
        return $this->tied;
    }

    public function detach(): void
    {
        if (!$this->tied && $this->leashHolderUuid === null && $this->leashHolderRuntimeId === null) {
            return;
        }

        $this->tied = false;
        $this->leashHolderUuid = null;
        $this->leashHolderRuntimeId = null;
        $this->markLeashStateDirty();
    }

    public function handleHolderQuit(Player $player): void
    {
        if ($this->leashHolderUuid !== $this->getPlayerUuid($player)) {
            return;
        }

        $this->clearLeashHolderRuntimeId();
    }

    public function clearLeashHolderRuntimeId(): void
    {
        if ($this->leashHolderRuntimeId === null) {
            return;
        }

        $this->leashHolderRuntimeId = null;
        $this->markLeashStateDirty();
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
        if ($this->tied || $this->isClosed() || !$this->isAlive()) {
            return false;
        }

        $this->interactionTicks = 60;
        $this->networkPropertiesDirty = true;
        $this->scheduleUpdate();

        return true;
    }

    public static function ringAtBlock(WindChimeBlock $block): bool
    {
        $entity = self::findAtBlock($block) ?? ChimeCatalog::spawnEntityForBlock($block);

        return $entity?->ring() ?? false;
    }

    protected function initEntity(CompoundTag $nbt): void
    {
        parent::initEntity($nbt);

        $this->blockIdentifier = $nbt->getString(self::TAG_BLOCK_IDENTIFIER, "");
        $this->originX = $nbt->getInt(self::TAG_ORIGIN_X, $this->getLocation()->getFloorX());
        $this->originY = $nbt->getInt(self::TAG_ORIGIN_Y, $this->getLocation()->getFloorY());
        $this->originZ = $nbt->getInt(self::TAG_ORIGIN_Z, $this->getLocation()->getFloorZ());
        $this->tied = $nbt->getByte(self::TAG_TIED, 0) !== 0;
        $leashHolderUuid = $nbt->getString(self::TAG_LEASH_HOLDER_UUID, "");
        $this->leashHolderUuid = $this->tied && $leashHolderUuid !== "" ? $leashHolderUuid : null;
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

        if ($this->ticksLived % 10 === 0) {
            $this->refreshLeashHolder();

            if (!$this->isOriginBlockStillPresent()) {
                $this->flagForDespawn();
            }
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
        $properties->setGenericFlag(EntityMetadataFlags::LEASHED, $this->tied);
        $properties->setLong(
            EntityMetadataProperties::LEAD_HOLDER_EID,
            $this->leashHolderRuntimeId ?? -1,
        );
        $properties->setGenericFlag(EntityMetadataFlags::HAS_COLLISION, false);
        $properties->setGenericFlag(EntityMetadataFlags::AFFECTED_BY_GRAVITY, false);
    }

    private function attachToPlayer(Player $player): bool
    {
        if ($player->getWorld() !== $this->getWorld()) {
            return false;
        }

        $this->tied = true;
        $this->leashHolderUuid = $this->getPlayerUuid($player);
        $this->leashHolderRuntimeId = $player->getId();
        $this->markLeashStateDirty();

        return true;
    }

    private function refreshLeashHolder(): void
    {
        if (!$this->tied || $this->leashHolderUuid === null) {
            if ($this->leashHolderRuntimeId !== null) {
                $this->clearLeashHolderRuntimeId();
            }

            return;
        }

        $runtimeId = null;
        foreach (Server::getInstance()->getOnlinePlayers() as $player) {
            if ($this->getPlayerUuid($player) !== $this->leashHolderUuid) {
                continue;
            }

            if ($player->getWorld() === $this->getWorld()) {
                $runtimeId = $player->getId();
            }
            break;
        }

        if ($runtimeId !== $this->leashHolderRuntimeId) {
            $this->leashHolderRuntimeId = $runtimeId;
            $this->markLeashStateDirty();
        }
    }

    private function markLeashStateDirty(): void
    {
        $this->networkPropertiesDirty = true;
        $this->scheduleUpdate();
    }

    private static function findAtBlock(WindChimeBlock $block): ?self
    {
        foreach ($block->getPosition()->getWorld()->getEntities() as $entity) {
            if ($entity instanceof self && $entity->matchesBlock($block)) {
                return $entity;
            }
        }

        return null;
    }

    private function getPlayerUuid(Player $player): string
    {
        return $player->getUniqueId()->toString();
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
