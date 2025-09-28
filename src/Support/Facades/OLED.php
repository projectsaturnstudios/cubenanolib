<?php

declare(strict_types=1);

namespace ProjectSaturnStudios\CubeNanoLib\Support\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * OLED Facade for Laravel
 *
 * @method static bool begin()
 * @method static void end()
 * @method static void clear()
 * @method static bool display()
 * @method static bool refresh()
 * @method static void addLine(string $text, int $line, int $size = 1, int $color = 1)
 * @method static void drawPixel(int $x, int $y, int $color = 1)
 * @method static void drawLine(int $x0, int $y0, int $x1, int $y1, int $color = 1)
 * @method static void drawRect(int $x, int $y, int $w, int $h, int $color = 1, bool $filled = false)
 * @method static void drawCircle(int $x0, int $y0, int $r, int $color = 1, bool $filled = false)
 * @method static int getWidth()
 * @method static int getHeight()
 * @method static bool isInitialized()
 * @method static array getTextLines()
 * @method static bool setContrast(int $contrast)
 * @method static bool invertDisplay(bool $invert)
 * @method static bool dim(bool $dim)
 * @method static bool mainProgram()
 *
 * @see \ProjectSaturnStudios\CubeNanoLib\OLED
 */
class OLED extends Facade
{
    /**
     * Get the registered name of the component
     */
    protected static function getFacadeAccessor(): string
    {
        return \ProjectSaturnStudios\CubeNanoLib\OLED::class;
    }
}




