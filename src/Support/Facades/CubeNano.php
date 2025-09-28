<?php

declare(strict_types=1);

namespace ProjectSaturnStudios\CubeNanoLib\Support\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * CubeNano Facade for Laravel
 *
 * @method static bool setFan(bool $state)
 * @method static bool setRgbEffect(int $effect)
 * @method static bool setRgbSpeed(int $speed)
 * @method static bool setRgbColor(int $color)
 * @method static bool setSingleColor(int $index, int $red, int $green, int $blue)
 * @method static int|null getVersion()
 *
 * @see \ProjectSaturnStudios\CubeNanoLib\CubeNano
 */
class CubeNano extends Facade
{
    /**
     * Get the registered name of the component
     */
    protected static function getFacadeAccessor(): string
    {
        return \ProjectSaturnStudios\CubeNanoLib\CubeNano::class;
    }
}
