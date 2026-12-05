<?php

declare(strict_types=1);

namespace NhanAZ\WindChimes;

final class OxidizedCopperChimeEntity extends WindChimeEntity
{
    public static function getNetworkTypeId(): string
    {
        return "wind_chimes:copper_chimes_oxidized";
    }
}
