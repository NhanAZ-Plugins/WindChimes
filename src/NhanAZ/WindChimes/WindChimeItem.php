<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

use pocketmine\item\Item;
use pocketmine\item\ItemIdentifier;

final class WindChimeItem extends Item
{
    public function __construct(
        ItemIdentifier $identifier,
        string $name,
        private readonly string $chimeIdentifier,
    ) {
        parent::__construct($identifier, $name);
    }

    public function getChimeIdentifier(): string
    {
        return $this->chimeIdentifier;
    }
}
