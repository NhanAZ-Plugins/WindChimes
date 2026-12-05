<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

final class IronChimeEntity extends WindChimeEntity
{
    public static function getNetworkTypeId(): string
    {
        return "wind_chimes:iron_chimes";
    }
}
