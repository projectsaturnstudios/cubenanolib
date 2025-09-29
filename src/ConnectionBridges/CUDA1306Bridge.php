<?php

declare(strict_types=1);

namespace ProjectSaturnStudios\CubeNanoLib\ConnectionBridges;

use ProjectSaturnStudios\RTX\RTX;
use RuntimeException;

/**
 * CUDA1306Bridge - GPU to OLED Display Bridge
 * 
 * Bridges RTX GPU-generated graphics to SSD1306 OLED displays using the proven
 * conversion pattern. Handles real-time frame rendering with optimized performance.
 * 
 * @author Project Saturn Studios, LLC
 * @version 1.0.0
 */
class CUDA1306Bridge
{
    private RTX $rtx;
    private bool $displayInitialized = false;
    private bool $debug;
    private int $width;
    private int $height;
    private int $i2cBus;
    private int $i2cAddress;
    private int $threshold;

    public function __construct(
        RTX $rtx,
        int $width = 128,
        int $height = 32,
        int $i2cBus = 7,
        int $i2cAddress = 0x3C,
        int $threshold = 64,
        bool $debug = false
    ) {
        if (!extension_loaded('ssd1306')) {
            throw new RuntimeException('SSD1306 extension not loaded');
        }

        $this->rtx = $rtx;
        $this->width = $width;
        $this->height = $height;
        $this->i2cBus = $i2cBus;
        $this->i2cAddress = $i2cAddress;
        $this->threshold = $threshold;
        $this->debug = $debug;
    }

    /**
     * Initialize the SSD1306 display for optimal GPU rendering
     */
    public function initializeDisplay(): bool
    {
        try {
            \ssd1306_begin($this->i2cBus, $this->i2cAddress, $this->width, $this->height, 2);
            
            // Optimize for maximum visibility
            if (function_exists('ssd1306_set_contrast')) {
                \ssd1306_set_contrast(255);
            }
            if (function_exists('ssd1306_invert_display')) {
                \ssd1306_invert_display(false);
            }
            if (function_exists('ssd1306_dim')) {
                \ssd1306_dim(false);
            }

            \ssd1306_clear_display();
            \ssd1306_display();

            $this->displayInitialized = true;

            if ($this->debug) {
                echo "CUDA1306Bridge: Display initialized on I2C bus {$this->i2cBus}, address 0x" . dechex($this->i2cAddress) . "\n";
            }

            return true;
        } catch (\Throwable $e) {
            if ($this->debug) {
                echo "CUDA1306Bridge: Failed to initialize display - " . $e->getMessage() . "\n";
            }
            return false;
        }
    }

    /**
     * Render RTX buffer to OLED display using proven bridge pattern
     */
    public function renderBuffer(int $bufferId, bool $clearFirst = true): bool
    {
        if (!$this->displayInitialized) {
            throw new RuntimeException('Display not initialized. Call initializeDisplay() first.');
        }

        try {
            // Convert GPU buffer to SSD1306 page/column bytes
            $bytes = $this->rtx->toSSD1306Format($bufferId, $this->threshold);

            if ($clearFirst) {
                \ssd1306_clear_display();
            }

            // Bridge: Convert RTX page bytes to SSD1306 pixels
            $pixelCount = 0;
            $pages = (int)ceil($this->height / 8);
            
            for ($page = 0; $page < $pages; $page++) {
                $base = $page * $this->width;
                for ($x = 0; $x < $this->width; $x++) {
                    $byte = $bytes[$base + $x] ?? 0;
                    if ($byte === 0) continue;
                    
                    for ($bit = 0; $bit < 8; $bit++) {
                        if ($byte & (1 << $bit)) {
                            $y = $page * 8 + $bit;
                            if ($y < $this->height) {
                                \ssd1306_draw_pixel($x, $y, 1);
                                $pixelCount++;
                            }
                        }
                    }
                }
            }

            \ssd1306_display();

            if ($this->debug) {
                echo "CUDA1306Bridge: Rendered {$pixelCount} pixels from GPU buffer #{$bufferId}\n";
            }

            return true;
        } catch (\Throwable $e) {
            if ($this->debug) {
                echo "CUDA1306Bridge: Render failed - " . $e->getMessage() . "\n";
            }
            return false;
        }
    }

    /**
     * Run animated loop with frame rate control
     */
    public function animateLoop(
        callable $frameGenerator,
        int $fps = 30,
        int $durationSeconds = 10,
        int $bufferId = null
    ): void {
        if (!$this->displayInitialized) {
            throw new RuntimeException('Display not initialized. Call initializeDisplay() first.');
        }

        $frameTime = 1.0 / $fps;
        $frames = (int)($fps * $durationSeconds);
        $useProvidedBuffer = $bufferId !== null;

        if (!$useProvidedBuffer) {
            $bufferId = $this->rtx->createBuffer($this->width, $this->height);
        }

        if ($this->debug) {
            echo "CUDA1306Bridge: Starting {$fps} FPS animation for {$durationSeconds} seconds...\n";
        }

        $last = microtime(true);
        for ($frame = 0; $frame < $frames; $frame++) {
            $now = microtime(true);
            $elapsed = $now - $last;
            if ($elapsed < $frameTime) {
                usleep((int)(($frameTime - $elapsed) * 1_000_000));
            }
            $last = microtime(true);

            // Generate frame content
            $frameGenerator($this->rtx, $bufferId, $frame, $frame / $frames);

            // Render to display
            $this->renderBuffer($bufferId, true);
        }

        if (!$useProvidedBuffer) {
            $this->rtx->destroyBuffer($bufferId);
        }

        if ($this->debug) {
            echo "CUDA1306Bridge: Animation complete!\n";
        }
    }

    /**
     * Cleanup display resources
     */
    public function cleanup(): void
    {
        if ($this->displayInitialized) {
            \ssd1306_end();
            $this->displayInitialized = false;

            if ($this->debug) {
                echo "CUDA1306Bridge: Display cleanup complete\n";
            }
        }
    }

    /**
     * Set rendering threshold for GPU-to-display conversion
     */
    public function setThreshold(int $threshold): void
    {
        $this->threshold = max(1, min(255, $threshold));
    }

    /**
     * Get current rendering threshold
     */
    public function getThreshold(): int
    {
        return $this->threshold;
    }

    public function __destruct()
    {
        $this->cleanup();
    }
}
