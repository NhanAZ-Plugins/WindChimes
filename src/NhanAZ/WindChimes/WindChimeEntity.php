<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

use pocketmine\block\Block;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\utils\CopperOxidation;
use pocketmine\color\Color;
use pocketmine\entity\Entity;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\Location;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\NetworkBroadcastUtils;
use pocketmine\network\mcpe\protocol\StopSoundPacket;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataCollection;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataFlags;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use pocketmine\player\Player;
use pocketmine\world\World;
use pocketmine\world\particle\DustParticle;
use pocketmine\world\sound\CopperWaxApplySound;
use pocketmine\world\sound\CopperWaxRemoveSound;
use pocketmine\world\sound\ScrapeSound;
use pocketmine\world\sound\Sound;

/** @phpstan-consistent-constructor */
abstract class WindChimeEntity extends Entity
{
    // Every chime model extends eight model units above the actor origin.
    private const MODEL_TOP_OFFSET = 8.0 / 16.0;

    private const TAG_BLOCK_IDENTIFIER = "WindChimeBlockIdentifier";
    private const TAG_TIED = "WindChimeTied";
    private const TAG_HAS_STRING = "WindChimeHasString";
    private const TAG_SUPPORT_ANCHOR = "WindChimeSupportAnchor";
    private const TAG_SUPPORT_X = "WindChimeSupportX";
    private const TAG_SUPPORT_Y = "WindChimeSupportY";
    private const TAG_SUPPORT_Z = "WindChimeSupportZ";

    private string $blockIdentifier = "";
    private int $interactionTicks = 0;
    private bool $tied = false;
    private bool $hasString = false;
    private bool $supportAnchor = false;
    private int $supportX = 0;
    private int $supportY = 0;
    private int $supportZ = 0;
    private bool $harvested = false;

    public static function fromSupport(Block $support, string $chimeIdentifier, float $yaw = 0.0): static
    {
        $position = $support->getPosition();
        $entity = new static(
            Location::fromObject(
                $position->add(0.5, -self::MODEL_TOP_OFFSET, 0.5),
                $position->getWorld(),
                $yaw,
            ),
        );
        $entity->setSupportAnchor($support, $chimeIdentifier);

        return $entity;
    }

    public function saveNBT(): CompoundTag
    {
        return parent::saveNBT()
            ->setString(self::TAG_BLOCK_IDENTIFIER, $this->blockIdentifier)
            ->setByte(self::TAG_TIED, $this->tied ? 1 : 0)
            ->setByte(self::TAG_HAS_STRING, $this->hasString ? 1 : 0)
            ->setByte(self::TAG_SUPPORT_ANCHOR, $this->supportAnchor ? 1 : 0)
            ->setInt(self::TAG_SUPPORT_X, $this->supportX)
            ->setInt(self::TAG_SUPPORT_Y, $this->supportY)
            ->setInt(self::TAG_SUPPORT_Z, $this->supportZ);
    }

    public function canBeCollidedWith(): bool
    {
        return false;
    }

    public function canBeMovedByCurrents(): bool
    {
        return false;
    }

    public function setMotion(Vector3 $motion): bool
    {
        return false;
    }

    public function addMotion(float $x, float $y, float $z): void
    {
    }

    public function hasMovementUpdate(): bool
    {
        return false;
    }

    public function attack(EntityDamageEvent $source): void
    {
        $source->cancel();
    }

    public function isFireProof(): bool
    {
        return true;
    }

    public function setOnFire(int $seconds): void
    {
    }

    public function canTie(): bool
    {
        return true;
    }

    public function tie(bool $hasString): bool
    {
        if (!$this->canTie() || $this->tied || $this->harvested || $this->isClosed() || !$this->isAlive()) {
            return false;
        }

        $this->tied = true;
        $this->hasString = $hasString;
        $this->interactionTicks = 0;
        $this->markLeashStateDirty();
        $this->sendData(null);
        self::stopChimeSounds($this->getPosition(), $this->getViewers());

        return true;
    }

    public function isTied(): bool
    {
        return $this->tied;
    }

    public function getChimeIdentifier(): string
    {
        return $this->blockIdentifier;
    }

    public function getCopperOxidation(): ?CopperOxidation
    {
        return match (static::getNetworkTypeId()) {
            "wind_chimes:copper_chimes" => CopperOxidation::NONE,
            "wind_chimes:copper_chimes_exposed" => CopperOxidation::EXPOSED,
            "wind_chimes:copper_chimes_weathered" => CopperOxidation::WEATHERED,
            "wind_chimes:copper_chimes_oxidized" => CopperOxidation::OXIDIZED,
            default => null,
        };
    }

    public function applyWax(): bool
    {
        if ($this->getCopperOxidation() === null || $this->isWaxed() || !$this->canChangeCopper()) {
            return false;
        }

        $this->blockIdentifier = str_replace("wind_chimes:", "wind_chimes:waxed_", static::getNetworkTypeId());
        self::playCopperFeedback($this->getWorld(), $this->getPosition(), new CopperWaxApplySound(), new Color(255, 153, 32));

        return true;
    }

    public function scrapeCopper(): bool
    {
        $oxidation = $this->getCopperOxidation();
        if ($oxidation === null || !$this->canChangeCopper()) {
            return false;
        }

        $position = $this->getPosition();
        $world = $this->getWorld();
        if ($this->isWaxed()) {
            $this->blockIdentifier = static::getNetworkTypeId();
            $sound = new CopperWaxRemoveSound();
            $color = new Color(245, 245, 245);
        } else {
            $previous = $oxidation->getPrevious();
            if ($previous === null) {
                return false;
            }
            $this->changeCopperOxidation($previous);
            $sound = new ScrapeSound();
            $color = new Color(102, 166, 128);
        }

        self::playCopperFeedback($world, $position, $sound, $color);

        return true;
    }

    private static function playCopperFeedback(World $world, Vector3 $position, Sound $sound, Color $color): void
    {
        $world->addSound($position, $sound);
        $particle = new DustParticle($color);
        for ($i = 0; $i < 12; $i++) {
            $angle = $i * M_PI / 6;
            $world->addParticle($position->add(
                cos($angle) * 0.42,
                -0.45 + ($i % 2 === 0 ? 0.18 : -0.18),
                sin($angle) * 0.42,
            ), $particle);
        }
    }

    public function onRandomUpdate(): void
    {
        parent::onRandomUpdate();

        // Approximate the block's random tick rate and the pack's 50 percent chance per random tick.
        if (mt_rand(1, 8192) <= World::DEFAULT_TICKED_BLOCKS_PER_SUBCHUNK_PER_TICK) {
            $this->advanceOxidation();
        }
    }

    public function advanceOxidation(): bool
    {
        $next = $this->getCopperOxidation()?->getNext();
        if ($next === null || $this->isWaxed() || !$this->canChangeCopper()) {
            return false;
        }

        $this->changeCopperOxidation($next);
        return true;
    }

    public function isWaxed(): bool
    {
        return str_starts_with($this->blockIdentifier, "wind_chimes:waxed_");
    }

    private function canChangeCopper(): bool
    {
        return !$this->isClosed() && !$this->isFlaggedForDespawn() && !$this->harvested
            && $this->isAlive() && $this->isSupportStillPresent();
    }

    private function changeCopperOxidation(CopperOxidation $oxidation): void
    {
        $location = $this->getLocation();
        $nbt = $this->saveNBT();
        $replacement = match ($oxidation) {
            CopperOxidation::NONE => new CopperChimeEntity($location, $nbt),
            CopperOxidation::EXPOSED => new ExposedCopperChimeEntity($location, $nbt),
            CopperOxidation::WEATHERED => new WeatheredCopperChimeEntity($location, $nbt),
            CopperOxidation::OXIDIZED => new OxidizedCopperChimeEntity($location, $nbt),
        };
        $this->replaceCopperActor($replacement);
    }

    private function replaceCopperActor(self $replacement): void
    {
        $replacement->blockIdentifier = $replacement->getNetworkTypeId();
        $replacement->interactionTicks = $this->interactionTicks;
        // Transfer the saved tie and String without running harvest on the old actor.
        $this->harvested = true;
        $this->close();
        $replacement->spawnToAll();
    }

    public function detach(bool $dropString = true): bool
    {
        if (!$this->tied || $this->harvested || $this->isClosed() || !$this->isAlive()) {
            return false;
        }

        $this->tied = false;
        $this->releaseString($dropString);
        $this->markLeashStateDirty();

        return true;
    }

    public function harvest(bool $dropItems = true): bool
    {
        if ($this->harvested || $this->isClosed() || !$this->isAlive()) {
            return false;
        }

        $this->harvested = true;
        if ($dropItems) {
            $item = ChimeCatalog::itemForIdentifier($this->blockIdentifier);
            if ($item !== null) {
                $this->getWorld()->dropItem($this->getPosition(), $item);
            }
        }
        $this->releaseString($dropItems);

        $position = $this->getPosition();
        $viewers = $this->getViewers();
        $this->close();
        self::stopChimeSounds($position, $viewers);

        return true;
    }

    public function matchesSupport(Block $support): bool
    {
        $position = $support->getPosition();

        return $this->supportAnchor
            && $position->getWorld() === $this->getWorld()
            && $position->getFloorX() === $this->supportX
            && $position->getFloorY() === $this->supportY
            && $position->getFloorZ() === $this->supportZ;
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

    public static function findAtSupport(Block $support): ?self
    {
        foreach ($support->getPosition()->getWorld()->getEntities() as $entity) {
            if ($entity instanceof self && $entity->matchesSupport($support)) {
                return $entity;
            }
        }

        return null;
    }

    protected function initEntity(CompoundTag $nbt): void
    {
        parent::initEntity($nbt);
        $this->motion = Vector3::zero();
        $this->setFireTicks(0);
        // Include the selection box and tied state in the first AddActor packet.
        $this->networkPropertiesDirty = true;

        $this->blockIdentifier = $nbt->getString(self::TAG_BLOCK_IDENTIFIER, "");
        $this->tied = $nbt->getByte(self::TAG_TIED, 0) !== 0;
        $this->hasString = $this->tied && $nbt->getByte(self::TAG_HAS_STRING, 0) !== 0;
        $this->supportAnchor = $nbt->getByte(self::TAG_SUPPORT_ANCHOR, 0) !== 0;
        $this->supportX = $nbt->getInt(self::TAG_SUPPORT_X, $this->getLocation()->getFloorX());
        $this->supportY = $nbt->getInt(self::TAG_SUPPORT_Y, $this->getLocation()->getFloorY());
        $this->supportZ = $nbt->getInt(self::TAG_SUPPORT_Z, $this->getLocation()->getFloorZ());
        if ($this->supportAnchor) {
            $this->setPosition(new Vector3(
                $this->supportX + 0.5,
                $this->supportY - self::MODEL_TOP_OFFSET,
                $this->supportZ + 0.5,
            ));
        }
    }

    protected function entityBaseTick(int $tickDiff = 1): bool
    {
        // Refund stored String from saves created before this model stopped accepting ties.
        if ($this->tied && !$this->canTie()) {
            $this->detach();
        }
        parent::entityBaseTick($tickDiff);

        if ($this->interactionTicks > 0) {
            $this->interactionTicks = max(0, $this->interactionTicks - $tickDiff);
            if ($this->interactionTicks === 0) {
                $this->networkPropertiesDirty = true;
            }
        }

        if ($this->ticksLived % 10 === 0) {
            if (!$this->isSupportStillPresent()) {
                $this->harvest();
                return true;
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
        $properties->setInt(EntityMetadataProperties::VARIANT, $this->tied ? 1 : 0);
        $properties->setLong(EntityMetadataProperties::LEAD_HOLDER_EID, -1);
        // Hide the client selection box and its ground shadow.
        $properties->setFloat(EntityMetadataProperties::BOUNDING_BOX_WIDTH, 0.0);
        $properties->setFloat(EntityMetadataProperties::BOUNDING_BOX_HEIGHT, 0.0);
        $properties->setGenericFlag(EntityMetadataFlags::HAS_COLLISION, false);
        $properties->setGenericFlag(EntityMetadataFlags::AFFECTED_BY_GRAVITY, false);
    }

    private function markLeashStateDirty(): void
    {
        $this->networkPropertiesDirty = true;
        $this->scheduleUpdate();
    }

    private function releaseString(bool $drop): void
    {
        $hadString = $this->hasString;
        $this->hasString = false;
        if ($hadString && $drop) {
            $this->getWorld()->dropItem($this->getPosition(), VanillaItems::STRING());
        }
    }

    /** @param Player[] $viewers */
    private static function stopChimeSounds(Vector3 $position, array $viewers): void
    {
        [$prefix, $first, $last] = match (static::getNetworkTypeId()) {
            "wind_chimes:amethyst_chimes" => ["amethyst_chimes", 0, 3],
            "wind_chimes:bamboo_chimes", "wind_chimes:carved_bamboo_chimes" => ["bamboo_chimes", 0, 17],
            "wind_chimes:gold_chimes" => ["gold_chimes", 1, 5],
            "wind_chimes:iron_chimes" => ["iron_chimes", 1, 8],
            "wind_chimes:netherite_chimes" => ["netherite_chimes", 0, 4],
            default => ["copper_chimes", 0, 6],
        };
        $listeners = array_filter(
            $viewers,
            static fn(Player $player): bool => $player->getEyePos()->distanceSquared($position) <= 64.0,
        );
        if ($listeners === []) {
            return;
        }
        $packets = [];
        for ($index = $first; $index <= $last; $index++) {
            $packets[] = StopSoundPacket::create($prefix . "_" . $index, false, false);
        }
        NetworkBroadcastUtils::broadcastPackets($listeners, $packets);
    }

    private function isSupportStillPresent(): bool
    {
        return $this->supportAnchor
            && $this->getWorld()->getBlockAt($this->supportX, $this->supportY, $this->supportZ)->getTypeId() !== BlockTypeIds::AIR;
    }

    private function setSupportAnchor(Block $support, string $chimeIdentifier): void
    {
        $position = $support->getPosition();
        $this->blockIdentifier = $chimeIdentifier;
        $this->supportAnchor = true;
        $this->supportX = $position->getFloorX();
        $this->supportY = $position->getFloorY();
        $this->supportZ = $position->getFloorZ();
    }
}
