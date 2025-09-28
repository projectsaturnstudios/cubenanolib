<?php
declare(strict_types=1);

namespace ProjectSaturnStudios\CubeNanoLib;

use ProjectSaturnStudios\SSD1306\SSD1306;
use RuntimeException;
use InvalidArgumentException;

/**
 * Simple OLED Display Controller - 6 core functions only
 *
 * @version 3.0.0
 * @author Project Saturn Studios, LLC
 */
class OLED
{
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
            echo "OLED constructor: I2C bus {$i2cBus}, address 0x" . dechex($i2cAddress) . "\n";
        }
    }

    /**
     * Initialize the display
     */
    public function begin(): bool
    {
        if ($this->debug) {
            echo "OLED: Initializing display\n";
        }

        $result = $this->display->begin();

        if ($result) {
            $this->clear();
            if ($this->debug) {
                echo "OLED initialized successfully\n";
            }
        } elseif (!$result && $this->debug) {
            echo "OLED initialization failed\n";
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

    /**
     * Add text at specific X,Y coordinates
     */
    public function add_text(int $x, int $y, string $text, bool $refresh = false): void
    {
        if ($this->debug) {
            echo "Adding text '{$text}' at ({$x}, {$y})\n";
        }

        $this->display->text($text, $x, $y);

        if ($refresh) {
            $this->refresh();
        }
    }

    /**
     * Add text at a specific line (1-4 for 32px display)
     */
    public function add_line(string $text, int $line, bool $refresh = false): void
    {
        if ($line < 1 || $line > 4) {
            throw new InvalidArgumentException("Line number must be between 1 and 4 for 32px display");
        }

        // Calculate Y position - 8px spacing for 32px display
        $y = ($line - 1) * 8;

        if ($this->debug) {
            echo "Adding line {$line}: '{$text}' at Y={$y}\n";
        }

        $this->display->text($text, 0, $y);

        if ($refresh) {
            $this->refresh();
        }
    }

    /**
     * Refresh/update the display
     */
    public function refresh(): void
    {
        if ($this->debug) {
            echo "OLED display refreshed\n";
        }
        $this->display->display();
    }

    /**
     * Main program loop with hot-plug support
     * Equivalent to Python's main_program() method
     */
    public function mainProgram(): bool
    {
        try {
            // Try to initialize if not already done
            $state = $this->begin();

            if ($state) {
                if ($this->debug) {
                    echo "OLED main program loop active\n";
                }
                return true;
            }

            return false;
        } catch (\Exception $e) {
            if ($this->debug) {
                echo "OLED refresh error: " . $e->getMessage() . "\n";
            }
            return false;
        }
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
