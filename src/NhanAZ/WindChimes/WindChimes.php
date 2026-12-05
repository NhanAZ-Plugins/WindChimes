<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

use AxolotlBucketLabs\Customies\Customies;
use AxolotlBucketLabs\ResourcePackManager\ResourcePackManager;
use pocketmine\event\Listener;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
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

    protected function onDisable(): void
    {
        ResourcePackManager::unregister($this);
    }
}
