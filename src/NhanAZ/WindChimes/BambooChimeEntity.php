<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

final class BambooChimeEntity extends WindChimeEntity
{
    public static function getNetworkTypeId(): string
    {
        return "wind_chimes:bamboo_chimes";
    }
}
