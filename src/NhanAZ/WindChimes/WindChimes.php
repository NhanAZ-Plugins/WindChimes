<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

use AxolotlBucketLabs\Customies\Customies;
use AxolotlBucketLabs\ResourcePackManager\ResourcePackManager;
use pocketmine\event\Listener;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\player\PlayerEntityInteractEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\plugin\DisablePluginException;
use pocketmine\plugin\PluginBase;
use pocketmine\plugin\PluginException;

final class WindChimes extends PluginBase implements Listener
{
    protected function onEnable(): void
    {
        $customies = $this->getServer()->getPluginManager()->getPlugin("Customies");
        if (!$customies instanceof Customies) {
            throw new PluginException("WindChimes requires the Customies plugin.");
        }

        ChimeCatalog::registerEntities($customies->getEntities());
        ChimeCatalog::register($customies->getBlocks());

        if (!ResourcePackManager::compileAndRegister(
            $this,
            forceRequired: $this->getServer()->getResourcePackManager()->resourcePacksRequired(),
        )) {
            throw new DisablePluginException();
        }

        $this->getServer()->getPluginManager()->registerEvents($this, $this);
    }

    public function onBlockPlace(BlockPlaceEvent $event): void
    {
        foreach ($event->getTransaction()->getBlocks() as [, , , $block]) {
            if ($block instanceof WindChimeBlock) {
                ChimeCatalog::spawnEntityForBlock($block, $event->getPlayer()->getLocation()->yaw);
            }
        }
    }

    public function onBlockBreak(BlockBreakEvent $event): void
    {
        $block = $event->getBlock();
        if (!$block instanceof WindChimeBlock) {
            return;
        }

        foreach ($block->getPosition()->getWorld()->getEntities() as $entity) {
            if ($entity instanceof WindChimeEntity && $entity->matchesBlock($block)) {
                $entity->flagForDespawn();
            }
        }
    }

    public function onPlayerInteract(PlayerInteractEvent $event): void
    {
        if ($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK) {
            return;
        }

        $block = $event->getBlock();
        if (!$block instanceof WindChimeBlock || !$event->getItem()->equals(VanillaItems::STRING())) {
            return;
        }

        if (!WindChimeEntity::toggleStringAtBlock($block, $event->getPlayer())) {
            return;
        }

        $this->consumeString($event->getPlayer());
        $event->cancel();
    }

    public function onPlayerEntityInteract(PlayerEntityInteractEvent $event): void
    {
        $entity = $event->getEntity();
        if (!$entity instanceof WindChimeEntity) {
            return;
        }

        $player = $event->getPlayer();
        if (!$player->getInventory()->getItemInHand()->equals(VanillaItems::STRING())) {
            return;
        }

        if (!$entity->toggleStringState($player)) {
            return;
        }

        $this->consumeString($player);
        $event->cancel();
    }

    public function onPlayerQuit(PlayerQuitEvent $event): void
    {
        $player = $event->getPlayer();
        foreach ($player->getWorld()->getEntities() as $entity) {
            if ($entity instanceof WindChimeEntity) {
                $entity->handleHolderQuit($player);
            }
        }
    }

    protected function onDisable(): void
    {
        foreach ($this->getServer()->getWorldManager()->getWorlds() as $world) {
            foreach ($world->getEntities() as $entity) {
                if ($entity instanceof WindChimeEntity) {
                    $entity->clearLeashHolderRuntimeId();
                }
            }
        }

        ResourcePackManager::unregister($this);
    }

    private function consumeString(Player $player): void
    {
        if ($player->hasFiniteResources()) {
            $item = $player->getInventory()->getItemInHand();
            $player->getInventory()->setItemInHand($item->pop());
        }
    }
}
