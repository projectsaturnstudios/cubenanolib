<?php
declare(strict_types=1);

namespace ProjectSaturnStudios\CubeNanoLib;

use ProjectSaturnStudios\SSD1306\SSD1306;
use ProjectSaturnStudios\CubeNanoLib\Concerns\OledDisplay\Effects;
use ProjectSaturnStudios\CubeNanoLib\Concerns\OledDisplay\Graphics;
use ProjectSaturnStudios\CubeNanoLib\Concerns\OledDisplay\Viewport;
use ProjectSaturnStudios\CubeNanoLib\Concerns\OledDisplay\Scrolling;
use ProjectSaturnStudios\CubeNanoLib\Contracts\OLED as OLEDContract;
use ProjectSaturnStudios\CubeNanoLib\Concerns\OledDisplay\TextRendering;
use ProjectSaturnStudios\CubeNanoLib\Concerns\OledDisplay\BufferManagement;

/**
 * Enhanced OLED Display Controller - Extended functionality
 *
 * @version 4.0.0
 * @author Project Saturn Studios, LLC
 */
class OLED implements OLEDContract
{
    use BufferManagement, Effects, Graphics, Scrolling, TextRendering, Viewport;

    private SSD1306 $display;
    private bool $debug;

    const DEFAULT_I2C_ADDRESS = 0x3C;

    public function __construct(
        int $i2cBus = 7,
        int $i2cAddress = 0x3C,
        bool $debug = false
    ) {
        $this->debug = $debug;

        // Create the intermediate SSD1306 display
        $this->display = new SSD1306(
            width: 128,
            height: 32,
            i2cBus: $i2cBus,
            i2cAddress: $i2cAddress,
            debug: $debug
        );

        if ($this->debug) {
            dump("OLED constructor: I2C bus {$i2cBus}, address 0x" . dechex($i2cAddress) . "\n");
        }
    }

    /**
     * Initialize the display
     */
    public function begin(): bool
    {
        if ($this->debug) {
            dump("OLED: Initializing display\n");
        }

        $result = $this->display->begin();

        if ($result) {
            $this->clear();
            if ($this->debug) {
                dump("OLED initialized successfully\n");
            }
        } elseif (!$result && $this->debug) {
            dump("OLED initialization failed\n");
        }

        return $result;
    }

    /**
     * Clear the display
     */
    public function clear(): void
    {
        if ($this->debug) {
            echo "OLED display cleared\n";
        }
        $this->display->clear();
    }


    public static function boot(): void
    {
        app()->singleton(OLED::class, function ($app) {
            $config = $app['config']['cubenano'];

            return new OLED(
                i2cBus: $config['i2c_bus'],
                i2cAddress: $config['oled_address'] ?? OLED::DEFAULT_I2C_ADDRESS,
                debug: $config['debug'],
            );
        });
    }
}
