<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

use AxolotlBucketLabs\Customies\Customies;
use AxolotlBucketLabs\ResourcePackManager\ResourcePackManager;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\event\Listener;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\item\Axe;
use pocketmine\item\Durable;
use pocketmine\item\Item;
use pocketmine\item\ItemTypeIds;
use pocketmine\item\Shears;
use pocketmine\item\VanillaItems;
use pocketmine\math\Facing;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\math\VoxelRayTrace;
use pocketmine\player\Player;
use pocketmine\plugin\DisablePluginException;
use pocketmine\plugin\PluginBase;
use pocketmine\plugin\PluginException;
use pocketmine\world\World;

final class WindChimes extends PluginBase implements Listener
{
    protected function onEnable(): void
    {
        $customies = $this->getServer()->getPluginManager()->getPlugin("Customies");
        if (!$customies instanceof Customies) {
            throw new PluginException("WindChimes requires the Customies plugin.");
        }

        $this->saveDefaultConfig();
        ChimeCatalog::registerEntities($customies->getEntities());
        ChimeCatalog::registerItems($customies->getItems());

        if (!ResourcePackManager::compileAndRegister(
            $this,
            forceRequired: $this->getServer()->getResourcePackManager()->resourcePacksRequired(),
        )) {
            throw new DisablePluginException();
        }

        $this->getServer()->getPluginManager()->registerEvents($this, $this);
    }

    public function onCommand(CommandSender $sender, Command $command, string $label, array $args): bool
    {
        if ($command->getName() !== "chimeoxidize" || $args !== []) {
            return false;
        }
        if (!$sender instanceof Player) {
            $sender->sendMessage("Run this command in game while looking at a copper chime.");
            return true;
        }

        $start = $sender->getEyePos();
        $end = $start->addVector($sender->getDirectionVector()->multiply(5.0));
        $entity = $this->findAimedChime($sender->getWorld(), $start, $end);
        $stage = $entity?->getCopperOxidation();
        if ($entity === null || $stage === null) {
            $sender->sendMessage("Look directly at a copper chime within five blocks.");
        } elseif ($entity->isWaxed()) {
            $sender->sendMessage("The waxed chime kept its current color.");
        } elseif (($next = $stage->getNext()) === null) {
            $sender->sendMessage("This chime is already fully oxidized.");
        } elseif ($entity->advanceOxidation()) {
            $sender->sendMessage("The copper chime advanced to " . strtolower($next->name) . ".");
        } else {
            $sender->sendMessage("The copper chime could not change oxidation stage.");
        }
        return true;
    }

    /**
     * @priority MONITOR
     */
    public function onBlockBreak(BlockBreakEvent $event): void
    {
        if ($event->isCancelled() || $event->getPlayer()->isSpectator()) {
            return;
        }

        $block = $event->getBlock();

        foreach ($block->getPosition()->getWorld()->getEntities() as $entity) {
            if ($entity instanceof WindChimeEntity && $entity->matchesSupport($block)) {
                $entity->harvest(dropItems: $event->getPlayer()->hasFiniteResources());
            }
        }
    }

    public function onPlayerInteract(PlayerInteractEvent $event): void
    {
        if ($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK || $event->getPlayer()->isSpectator()) {
            return;
        }

        $item = $event->getItem();
        if ($item instanceof WindChimeItem) {
            $event->cancel();
            if ($event->getFace() !== Facing::DOWN) {
                return;
            }

            $entity = ChimeCatalog::spawnEntityAtSupport(
                $item->getChimeIdentifier(),
                $event->getBlock(),
                $event->getPlayer()->getLocation()->yaw,
            );
            if ($entity !== null) {
                $this->consumeItem($event->getPlayer());
            }

            return;
        }

        if (!$this->canUseOnChime($item)) {
            return;
        }

        $player = $event->getPlayer();
        $block = $event->getBlock();
        $entity = $event->getFace() === Facing::DOWN ? WindChimeEntity::findAtSupport($block) : null;
        $entity ??= $this->findAimedChime($player->getWorld(), $player->getEyePos(), $block->getPosition()->addVector($event->getTouchVector()));
        if ($entity !== null && $this->useOnChime($player, $item, $entity)) {
            $event->cancel();
        }
    }

    public function onPlayerItemUse(PlayerItemUseEvent $event): void
    {
        if ($event->getPlayer()->isSpectator()) {
            return;
        }
        $item = $event->getItem();
        if (!$this->canUseOnChime($item)) {
            return;
        }

        $player = $event->getPlayer();
        $start = $player->getEyePos();
        $end = $start->addVector($event->getDirectionVector()->multiply(5.0));
        $entity = $this->findAimedChime($player->getWorld(), $start, $end);
        if ($entity !== null && $this->useOnChime($player, $item, $entity)) {
            $event->cancel();
        }
    }

    private function canUseOnChime(Item $item): bool
    {
        return $item->isNull() || $item instanceof Shears || $item instanceof Axe
            || $item->getTypeId() === ItemTypeIds::HONEYCOMB
            || $item->getTypeId() === VanillaItems::STRING()->getTypeId();
    }

    private function useOnChime(Player $player, Item $item, WindChimeEntity $entity): bool
    {
        $finiteResources = $player->hasFiniteResources();
        if ($item instanceof Axe || $item->getTypeId() === ItemTypeIds::HONEYCOMB) {
            if ($entity->getCopperOxidation() === null || $player->isSneaking()) {
                return false;
            }

            if ($item instanceof Axe) {
                if ($entity->scrapeCopper() && $finiteResources) {
                    $this->damageItem($player);
                }
            } elseif ($entity->applyWax()) {
                $this->consumeItem($player);
            }
            return true;
        }

        if ($item instanceof Shears) {
            if (!(bool) $this->getConfig()->get("allow-shears-harvest", true) || !$entity->harvest(dropItems: $finiteResources)) {
                return false;
            }

            if ($finiteResources) {
                $this->damageItem($player);
            }
            return true;
        }

        if ($item->getTypeId() === VanillaItems::STRING()->getTypeId()) {
            if (!$entity->canTie()) {
                return false;
            }
            if ($entity->tie($finiteResources)) {
                $this->consumeItem($player);
            }
            return true;
        }

        return $item->isNull() && ($entity->detach(dropString: $finiteResources) || $entity->ring());
    }

    private function findAimedChime(World $world, Vector3 $start, Vector3 $end): ?WindChimeEntity
    {
        $direction = $end->subtractVector($start);
        $length = $direction->length();
        if ($length <= 0.0) {
            return null;
        }
        if ($length > 5.0) {
            $end = $start->addVector($direction->multiply(5.0 / $length));
        }

        $search = new AxisAlignedBB(
            min($start->x, $end->x) - 0.5, min($start->y, $end->y) - 0.5, min($start->z, $end->z) - 0.5,
            max($start->x, $end->x) + 0.5, max($start->y, $end->y) + 1.5, max($start->z, $end->z) + 0.5,
        );
        $closest = null;
        $distanceSquared = $start->distanceSquared($end);
        $target = $end;
        foreach ($world->getNearbyEntities($search) as $entity) {
            if (!$entity instanceof WindChimeEntity || !$entity->isAlive() || $entity->isFlaggedForDespawn()) {
                continue;
            }
            $pos = $entity->getPosition();
            $body = new AxisAlignedBB($pos->x - 0.48, $pos->y - 1.45, $pos->z - 0.48, $pos->x + 0.48, $pos->y + 0.49, $pos->z + 0.48);
            $hit = $body->calculateIntercept($start, $end)?->getHitVector();
            if ($hit !== null && $start->distanceSquared($hit) < $distanceSquared) {
                $distanceSquared = $start->distanceSquared($hit);
                $target = $hit;
                $closest = $entity;
            }
        }
        if ($closest === null) {
            return null;
        }
        foreach (VoxelRayTrace::betweenPoints($start, $target) as $pos) {
            if ($world->getBlock($pos)->calculateIntercept($start, $target) !== null) {
                return null;
            }
        }
        return $closest;
    }

    protected function onDisable(): void
    {
        ResourcePackManager::unregister($this);
    }

    private function consumeItem(Player $player): void
    {
        if ($player->hasFiniteResources()) {
            $item = $player->getInventory()->getItemInHand();
            $player->getInventory()->setItemInHand($item->pop());
        }
    }

    private function damageItem(Player $player): void
    {
        $item = $player->getInventory()->getItemInHand();
        if ($item instanceof Durable) {
            $item->applyDamage(1);
            $player->getInventory()->setItemInHand($item);
        }
    }

}
