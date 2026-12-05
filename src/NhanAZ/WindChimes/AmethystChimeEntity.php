<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

final class AmethystChimeEntity extends WindChimeEntity
{
    public static function getNetworkTypeId(): string
    {
        return "wind_chimes:amethyst_chimes";
    }

    public function canTie(): bool
    {
        return false;
    }
}
