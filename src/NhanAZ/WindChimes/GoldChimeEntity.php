<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

final class GoldChimeEntity extends WindChimeEntity
{
    public static function getNetworkTypeId(): string
    {
        return "wind_chimes:gold_chimes";
    }
}
