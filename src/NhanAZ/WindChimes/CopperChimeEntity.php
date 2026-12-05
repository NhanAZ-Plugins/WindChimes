<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

final class CopperChimeEntity extends WindChimeEntity
{
    public static function getNetworkTypeId(): string
    {
        return "wind_chimes:copper_chimes";
    }
}
