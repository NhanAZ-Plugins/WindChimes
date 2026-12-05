<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

final class CarvedBambooChimeEntity extends WindChimeEntity
{
    public static function getNetworkTypeId(): string
    {
        return "wind_chimes:carved_bamboo_chimes";
    }
}
