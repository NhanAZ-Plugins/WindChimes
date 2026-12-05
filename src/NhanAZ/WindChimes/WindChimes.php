<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

use AxolotlBucketLabs\Customies\Customies;
use AxolotlBucketLabs\ResourcePackManager\ResourcePackManager;
use pocketmine\plugin\DisablePluginException;
use pocketmine\plugin\PluginBase;
use pocketmine\plugin\PluginException;

final class WindChimes extends PluginBase
{
    protected function onEnable(): void
    {
        $customies = $this->getServer()->getPluginManager()->getPlugin("Customies");
        if (!$customies instanceof Customies) {
            throw new PluginException("WindChimes requires the Customies plugin.");
        }

        if (!ResourcePackManager::compileAndRegister(
            $this,
            forceRequired: $this->getServer()->getResourcePackManager()->resourcePacksRequired(),
        )) {
            throw new DisablePluginException();
        }

        ChimeCatalog::register($customies->getBlocks());
    }

    protected function onDisable(): void
    {
        ResourcePackManager::unregister($this);
    }
}
