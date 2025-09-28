<?php

declare(strict_types=1);

namespace ProjectSaturnStudios\CubeNanoLib;

use RuntimeException;
use InvalidArgumentException;

// Include SSD1306 class directly
require_once __DIR__ . '/../../SSD1306-PHP/src/SSD1306.php';
use ProjectSaturnStudios\SSD1306\SSD1306;

/**
 * CubeNano PHP Library
 *
 * PHP port of the Yahboom CubeNano Python library for controlling
 * fan and RGB LED effects via I2C communication.
 *
 * @version 1.0.0
 * @author Project Saturn Studios, LLC
 */
class CubeNano
{
    // I2C Configuration
    private const I2C_ADDRESS = 0x0E;

    // Register addresses
    private const REG_FAN = 0x08;
    private const REG_RGB_EFFECT = 0x04;
    private const REG_RGB_SPEED = 0x05;
    private const REG_RGB_COLOR = 0x06;
    private const REG_LED_INDEX = 0x00;
    private const REG_LED_RED = 0x01;
    private const REG_LED_GREEN = 0x02;
    private const REG_LED_BLUE = 0x03;

    // RGB Effects
    public const EFFECT_OFF = 0;
    public const EFFECT_BREATHING = 1;
    public const EFFECT_MARQUEE = 2;
    public const EFFECT_RAINBOW = 3;
    public const EFFECT_DAZZLING = 4;
    public const EFFECT_WATER = 5;
    public const EFFECT_CYCLE_BREATHING = 6;

    // RGB Colors
    public const COLOR_RED = 0;
    public const COLOR_GREEN = 1;
    public const COLOR_BLUE = 2;
    public const COLOR_YELLOW = 3;
    public const COLOR_PURPLE = 4;
    public const COLOR_CYAN = 5;
    public const COLOR_WHITE = 6;

    // RGB Speeds
    public const SPEED_LOW = 1;
    public const SPEED_MEDIUM = 2;
    public const SPEED_HIGH = 3;

    private int $i2cBus;
    private float $delay;
    private bool $debug;

    /**
     * Initialize CubeNano controller
     *
     * @param int $i2cBus I2C bus number (default: 7 for Jetson Nano)
     * @param float $delay Delay between I2C operations in seconds (default: 0.002)
     * @param bool $debug Enable debug output (default: false)
     * @throws RuntimeException If I2C tools are not available
     */
    public function __construct(int $i2cBus = 7, float $delay = 0.002, bool $debug = false)
    {
        $this->i2cBus = $i2cBus;
        $this->delay = $delay;
        $this->debug = $debug;

        // Verify I2C tools are available
        if (!$this->isI2cToolsAvailable()) {
            throw new RuntimeException('i2c-tools not found. Please install with: sudo apt-get install i2c-tools');
        }

        if ($this->debug) {
            echo "CubeNano initialized on I2C bus {$this->i2cBus}\n";
        }
    }

    /**
     * Destructor
     */
    public function __destruct()
    {
        if ($this->debug) {
            echo "CubeNano End!\n";
        }
    }

    /**
     * Control fan state
     *
     * @param bool $state true to turn on fan, false to turn off
     * @return bool Success status
     */
    public function setFan(bool $state): bool
    {
        $value = $state ? 1 : 0;
        return $this->writeByteData(self::REG_FAN, $value, 'set_Fan');
    }

    /**
     * Set RGB light effect
     *
     * @param int $effect Effect type (0-6): 0=off, 1=breathing, 2=marquee, 3=rainbow, 4=dazzling, 5=water, 6=cycle_breathing
     * @return bool Success status
     * @throws InvalidArgumentException If effect is out of range
     */
    public function setRgbEffect(int $effect): bool
    {
        if ($effect < 0 || $effect > 6) {
            throw new InvalidArgumentException("RGB effect must be between 0 and 6, got: {$effect}");
        }

        return $this->writeByteData(self::REG_RGB_EFFECT, $effect, 'set_RGB_Effect');
    }

    /**
     * Set RGB light effect speed
     *
     * @param int $speed Speed (1-3): 1=low, 2=medium, 3=high
     * @return bool Success status
     * @throws InvalidArgumentException If speed is out of range
     */
    public function setRgbSpeed(int $speed): bool
    {
        if ($speed < 1 || $speed > 3) {
            throw new InvalidArgumentException("RGB speed must be between 1 and 3, got: {$speed}");
        }

        return $this->writeByteData(self::REG_RGB_SPEED, $speed, 'set_RGB_Speed');
    }

    /**
     * Set RGB light effect color
     *
     * @param int $color Color (0-6): 0=red, 1=green, 2=blue, 3=yellow, 4=purple, 5=cyan, 6=white
     * @return bool Success status
     * @throws InvalidArgumentException If color is out of range
     */
    public function setRgbColor(int $color): bool
    {
        if ($color < 0 || $color > 6) {
            throw new InvalidArgumentException("RGB color must be between 0 and 6, got: {$color}");
        }

        return $this->writeByteData(self::REG_RGB_COLOR, $color, 'set_RGB_Color');
    }

    /**
     * Set individual RGB LED color
     *
     * @param int $index LED index (0-13), or 255 for all LEDs
     * @param int $red Red component (0-255)
     * @param int $green Green component (0-255)
     * @param int $blue Blue component (0-255)
     * @return bool Success status
     * @throws InvalidArgumentException If parameters are out of range
     */
    public function setSingleColor(int $index, int $red, int $green, int $blue): bool
    {
        // Validate parameters
        if ($index < 0 || ($index > 13 && $index !== 255)) {
            throw new InvalidArgumentException("LED index must be 0-13 or 255, got: {$index}");
        }

        if ($red < 0 || $red > 255) {
            throw new InvalidArgumentException("Red component must be 0-255, got: {$red}");
        }

        if ($green < 0 || $green > 255) {
            throw new InvalidArgumentException("Green component must be 0-255, got: {$green}");
        }

        if ($blue < 0 || $blue > 255) {
            throw new InvalidArgumentException("Blue component must be 0-255, got: {$blue}");
        }

        try {
            // Turn off RGB light effects first
            if (!$this->writeByteData(self::REG_RGB_EFFECT, 0, 'set_Single_Color (disable effects)')) {
                return false;
            }

            // Set LED index
            if (!$this->writeByteData(self::REG_LED_INDEX, $index & 0xFF, 'set_Single_Color (index)')) {
                return false;
            }

            // Set RGB values
            if (!$this->writeByteData(self::REG_LED_RED, $red & 0xFF, 'set_Single_Color (red)')) {
                return false;
            }

            if (!$this->writeByteData(self::REG_LED_GREEN, $green & 0xFF, 'set_Single_Color (green)')) {
                return false;
            }

            if (!$this->writeByteData(self::REG_LED_BLUE, $blue & 0xFF, 'set_Single_Color (blue)')) {
                return false;
            }

            return true;

        } catch (\Exception $e) {
            if ($this->debug) {
                echo "---set_Single_Color Error: {$e->getMessage()}---\n";
            }
            return false;
        }
    }

    /**
     * Set individual RGB LED color without disabling effects
     * This method allows setting individual LEDs while preserving any running effects
     *
     * @param int $index LED index (0-13), or 255 for all LEDs
     * @param int $red Red component (0-255)
     * @param int $green Green component (0-255)
     * @param int $blue Blue component (0-255)
     * @return bool Success status
     * @throws InvalidArgumentException If parameters are out of range
     */
    public function setLedColor(int $index, int $red, int $green, int $blue): bool
    {
        // Validate parameters
        if ($index < 0 || ($index > 13 && $index !== 255)) {
            throw new InvalidArgumentException("LED index must be 0-13 or 255, got: {$index}");
        }

        if ($red < 0 || $red > 255) {
            throw new InvalidArgumentException("Red component must be 0-255, got: {$red}");
        }

        if ($green < 0 || $green > 255) {
            throw new InvalidArgumentException("Green component must be 0-255, got: {$green}");
        }

        if ($blue < 0 || $blue > 255) {
            throw new InvalidArgumentException("Blue component must be 0-255, got: {$blue}");
        }

        try {
            // DON'T disable effects - just set the LED directly
            
            // Set LED index
            if (!$this->writeByteData(self::REG_LED_INDEX, $index & 0xFF, 'set_Led_Color (index)')) {
                return false;
            }

            // Set RGB values
            if (!$this->writeByteData(self::REG_LED_RED, $red & 0xFF, 'set_Led_Color (red)')) {
                return false;
            }

            if (!$this->writeByteData(self::REG_LED_GREEN, $green & 0xFF, 'set_Led_Color (green)')) {
                return false;
            }

            if (!$this->writeByteData(self::REG_LED_BLUE, $blue & 0xFF, 'set_Led_Color (blue)')) {
                return false;
            }

            return true;

        } catch (\Exception $e) {
            if ($this->debug) {
                echo "---set_Led_Color Error: {$e->getMessage()}---\n";
            }
            return false;
        }
    }

    /**
     * Create an alternating pattern of two colors across all LEDs
     *
     * @param int $red1 Red component of first color (0-255)
     * @param int $green1 Green component of first color (0-255)
     * @param int $blue1 Blue component of first color (0-255)
     * @param int $red2 Red component of second color (0-255)
     * @param int $green2 Green component of second color (0-255)
     * @param int $blue2 Blue component of second color (0-255)
     * @param int $startOffset Starting LED offset (0-13, default: 0)
     * @return bool Success status
     */
    public function setAlternatingPattern(
        int $red1, int $green1, int $blue1,
        int $red2, int $green2, int $blue2,
        int $startOffset = 0
    ): bool {
        // Disable effects first for clean pattern
        if (!$this->writeByteData(self::REG_RGB_EFFECT, 0, 'alternating_pattern (disable effects)')) {
            return false;
        }

        // Apply pattern to all 14 LEDs
        for ($i = 0; $i < 14; $i++) {
            $ledIndex = ($i + $startOffset) % 14;
            $useFirstColor = ($i % 2) === 0;
            
            if ($useFirstColor) {
                if (!$this->setLedColor($ledIndex, $red1, $green1, $blue1)) {
                    return false;
                }
            } else {
                if (!$this->setLedColor($ledIndex, $red2, $green2, $blue2)) {
                    return false;
                }
            }
            
            // Small delay to prevent I2C bus overload
            usleep(10000); // 10ms
        }

        return true;
    }

    /**
     * Create a gradient pattern across all LEDs
     *
     * @param int $startRed Starting red component (0-255)
     * @param int $startGreen Starting green component (0-255)
     * @param int $startBlue Starting blue component (0-255)
     * @param int $endRed Ending red component (0-255)
     * @param int $endGreen Ending green component (0-255)
     * @param int $endBlue Ending blue component (0-255)
     * @return bool Success status
     */
    public function setGradientPattern(
        int $startRed, int $startGreen, int $startBlue,
        int $endRed, int $endGreen, int $endBlue
    ): bool {
        // Disable effects first for clean pattern
        if (!$this->writeByteData(self::REG_RGB_EFFECT, 0, 'gradient_pattern (disable effects)')) {
            return false;
        }

        // Calculate color steps
        $steps = 13; // 14 LEDs = 13 steps between them
        $redStep = ($endRed - $startRed) / $steps;
        $greenStep = ($endGreen - $startGreen) / $steps;
        $blueStep = ($endBlue - $startBlue) / $steps;

        // Apply gradient to all 14 LEDs
        for ($i = 0; $i < 14; $i++) {
            $red = (int)round($startRed + ($redStep * $i));
            $green = (int)round($startGreen + ($greenStep * $i));
            $blue = (int)round($startBlue + ($blueStep * $i));
            
            // Clamp values to valid range
            $red = max(0, min(255, $red));
            $green = max(0, min(255, $green));
            $blue = max(0, min(255, $blue));
            
            if (!$this->setLedColor($i, $red, $green, $blue)) {
                return false;
            }
            
            // Small delay to prevent I2C bus overload
            usleep(10000); // 10ms
        }

        return true;
    }

    /**
     * Create a moving dot pattern (optimized for I2C timing)
     *
     * @param int $red Red component (0-255)
     * @param int $green Green component (0-255)
     * @param int $blue Blue component (0-255)
     * @param int $position Current dot position (0-13)
     * @param int $tailLength Length of trailing tail (0-3, default: 1)
     * @return bool Success status
     */
    public function setMovingDot(int $red, int $green, int $blue, int $position, int $tailLength = 1): bool
    {
        static $lastEffectDisabled = false;
        
        // Only disable effects once to reduce I2C traffic
        if (!$lastEffectDisabled) {
            if (!$this->writeByteData(self::REG_RGB_EFFECT, 0, 'moving_dot (disable effects)')) {
                return false;
            }
            $lastEffectDisabled = true;
            usleep(20000); // 20ms delay after disabling effects
        }

        // Clear all LEDs first (using the faster setSingleColor method)
        if (!$this->setSingleColor(255, 0, 0, 0)) {
            return false;
        }
        
        usleep(10000); // 10ms delay

        // Set the main dot
        if (!$this->setLedColor($position, $red, $green, $blue)) {
            return false;
        }

        // Set a simple tail with reduced complexity
        if ($tailLength > 0) {
            $tailPos = ($position - 1 + 14) % 14; // Just one tail LED
            $tailRed = (int)($red * 0.3);
            $tailGreen = (int)($green * 0.3);
            $tailBlue = (int)($blue * 0.3);
            
            $this->setLedColor($tailPos, $tailRed, $tailGreen, $tailBlue);
        }

        return true;
    }

    /**
     * Create a custom rainbow pattern across all LEDs
     * This creates a proper rainbow effect unlike the built-in hardware rainbow
     *
     * @param float $hueOffset Starting hue offset (0.0-1.0, default: 0.0)
     * @param int $brightness Overall brightness (0-255, default: 255)
     * @return bool Success status
     */
    public function setCustomRainbow(float $hueOffset = 0.0, int $brightness = 255): bool
    {
        // Disable effects first for clean pattern
        if (!$this->writeByteData(self::REG_RGB_EFFECT, 0, 'custom_rainbow (disable effects)')) {
            return false;
        }

        // Create rainbow across all 14 LEDs
        for ($i = 0; $i < 14; $i++) {
            $hue = fmod($hueOffset + ($i / 14.0), 1.0); // 0.0 to 1.0
            
            // Convert HSV to RGB
            [$red, $green, $blue] = $this->hsvToRgb($hue, 1.0, $brightness / 255.0);
            
            if (!$this->setLedColor($i, $red, $green, $blue)) {
                return false;
            }
            
            // Small delay to prevent I2C overload
            usleep(8000); // 8ms
        }

        return true;
    }

    /**
     * Convert HSV color to RGB
     *
     * @param float $h Hue (0.0-1.0)
     * @param float $s Saturation (0.0-1.0)
     * @param float $v Value/Brightness (0.0-1.0)
     * @return array [red, green, blue] (0-255)
     */
    private function hsvToRgb(float $h, float $s, float $v): array
    {
        $h *= 6.0;
        $i = (int)floor($h);
        $f = $h - $i;
        $p = $v * (1.0 - $s);
        $q = $v * (1.0 - $s * $f);
        $t = $v * (1.0 - $s * (1.0 - $f));

        switch ($i % 6) {
            case 0: $r = $v; $g = $t; $b = $p; break;
            case 1: $r = $q; $g = $v; $b = $p; break;
            case 2: $r = $p; $g = $v; $b = $t; break;
            case 3: $r = $p; $g = $q; $b = $v; break;
            case 4: $r = $t; $g = $p; $b = $v; break;
            case 5: $r = $v; $g = $p; $b = $q; break;
            default: $r = $g = $b = 0;
        }

        return [
            (int)round($r * 255),
            (int)round($g * 255),
            (int)round($b * 255)
        ];
    }

    /**
     * Get firmware version
     *
     * @return int|null Firmware version number, or null on error
     */
    public function getVersion(): ?int
    {
        try {
            // Write register address
            $cmd = sprintf('i2cset -y %d 0x%02X 0x00', $this->i2cBus, self::I2C_ADDRESS);
            $result = shell_exec($cmd . ' 2>&1');

            if ($result !== null && trim($result) !== '') {
                if ($this->debug) {
                    echo "---get_Version write error: {$result}---\n";
                }
                return null;
            }

            // Read byte
            $cmd = sprintf('i2cget -y %d 0x%02X', $this->i2cBus, self::I2C_ADDRESS);
            $result = shell_exec($cmd . ' 2>&1');

            if ($result === null) {
                if ($this->debug) {
                    echo "---get_Version read error: no output---\n";
                }
                return null;
            }

            $result = trim($result);

            // Check for error messages
            if (strpos($result, 'Error') !== false || strpos($result, 'error') !== false) {
                if ($this->debug) {
                    echo "---get_Version read error: {$result}---\n";
                }
                return null;
            }

            // Parse hex result
            if (preg_match('/0x([0-9a-fA-F]+)/', $result, $matches)) {
                return hexdec($matches[1]);
            }

            if ($this->debug) {
                echo "---get_Version parse error: {$result}---\n";
            }
            return null;

        } catch (\Exception $e) {
            if ($this->debug) {
                echo "---get_Version Error: {$e->getMessage()}---\n";
            }
            return null;
        }
    }

    /**
     * Write byte data to I2C register
     *
     * @param int $register Register address
     * @param int $value Value to write
     * @param string $operation Operation name for debugging
     * @return bool Success status
     */
    private function writeByteData(int $register, int $value, string $operation): bool
    {
        try {
            $cmd = sprintf(
                'i2cset -y %d 0x%02X 0x%02X 0x%02X',
                $this->i2cBus,
                self::I2C_ADDRESS,
                $register,
                $value
            );

            // Cross-process lock to prevent concurrent I2C writes from multiple PHP processes
            $lockPath = sprintf('/tmp/cubenano_i2c-%d.lock', $this->i2cBus);
            $lockHandle = @fopen($lockPath, 'c');
            if ($lockHandle === false) {
                if ($this->debug) {
                    echo "---{$operation} Error: Failed to open lock file {$lockPath}---\n";
                }
                return false;
            }

            // Acquire exclusive lock and ensure release with a finally block
            if (!@flock($lockHandle, LOCK_EX)) {
                if ($this->debug) {
                    echo "---{$operation} Error: Failed to acquire I2C lock---\n";
                }
                @fclose($lockHandle);
                return false;
            }

            try {
                // Retry logic with exponential backoff to smooth transient I2C errors
                $attempts = 0;
                $maxAttempts = 3;
                $backoffUs = 5000; // 5ms initial backoff
                $lastError = null;

                while ($attempts < $maxAttempts) {
                    $result = shell_exec($cmd . ' 2>&1');

                    // Optional configured delay after each write
                    if ($this->delay > 0) {
                        usleep((int)($this->delay * 1000000));
                    }

                    // Success path: empty result from i2cset
                    if ($result === null || trim($result) === '') {
                        return true;
                    }

                    // Record error and backoff before retry
                    $lastError = trim($result);
                    $attempts++;
                    if ($attempts < $maxAttempts) {
                        usleep($backoffUs);
                        // Exponential backoff (cap ~40ms)
                        $backoffUs = min($backoffUs * 2, 40000);
                    }
                }

                if ($this->debug && $lastError !== null) {
                    echo "---{$operation} Error after {$maxAttempts} attempts: {$lastError}---\n";
                }
                return false;
            } finally {
                @flock($lockHandle, LOCK_UN);
                @fclose($lockHandle);
            }

        } catch (\Exception $e) {
            if ($this->debug) {
                echo "---{$operation} Error: {$e->getMessage()}---\n";
            }
            return false;
        }
    }

    /**
     * Write a block of bytes starting at a register using a single i2c transaction
     *
     * @param int $startRegister Starting register address
     * @param array<int,int> $bytes Bytes to write sequentially
     * @param string $operation Operation name for debugging
     * @return bool Success status
     */
    private function writeBlockData(int $startRegister, array $bytes, string $operation): bool
    {
        try {
            if (empty($bytes)) {
                return true;
            }

            // Build an i2ctransfer command that sends: addr w len reg b0 b1 ...
            // Example: i2ctransfer -y 7 w5@0x0E 0x00 0xFF 0x00 0x00 0x00
            $len = count($bytes) + 1; // include starting register
            $hexBytes = array_map(fn(int $b) => sprintf('0x%02X', $b & 0xFF), $bytes);
            $cmd = sprintf(
                'i2ctransfer -y %d w%d@0x%02X 0x%02X %s',
                $this->i2cBus,
                $len,
                self::I2C_ADDRESS,
                ($startRegister & 0xFF),
                implode(' ', $hexBytes)
            );

            // Cross-process lock (reuse same mechanism)
            $lockPath = sprintf('/tmp/cubenano_i2c-%d.lock', $this->i2cBus);
            $lockHandle = @fopen($lockPath, 'c');
            if ($lockHandle === false) {
                if ($this->debug) {
                    echo "---{$operation} Error: Failed to open lock file {$lockPath}---\n";
                }
                return false;
            }

            if (!@flock($lockHandle, LOCK_EX)) {
                if ($this->debug) {
                    echo "---{$operation} Error: Failed to acquire I2C lock---\n";
                }
                @fclose($lockHandle);
                return false;
            }

            try {
                // Retry with exponential backoff similar to writeByteData
                $attempts = 0;
                $maxAttempts = 3;
                $backoffUs = 5000;
                $lastError = null;

                while ($attempts < $maxAttempts) {
                    $result = shell_exec($cmd . ' 2>&1');
                    if ($this->delay > 0) {
                        usleep((int)($this->delay * 1000000));
                    }

                    if ($result === null || trim($result) === '') {
                        return true;
                    }

                    $lastError = trim($result);
                    $attempts++;
                    if ($attempts < $maxAttempts) {
                        usleep($backoffUs);
                        $backoffUs = min($backoffUs * 2, 40000);
                    }
                }

                if ($this->debug && $lastError !== null) {
                    echo "---{$operation} Error after {$maxAttempts} attempts: {$lastError}---\n";
                }
                return false;
            } finally {
                @flock($lockHandle, LOCK_UN);
                @fclose($lockHandle);
            }
        } catch (\Exception $e) {
            if ($this->debug) {
                echo "---{$operation} Error: {$e->getMessage()}---\n";
            }
            return false;
        }
    }

    /**
     * Check if i2c-tools are available
     *
     * @return bool True if i2c-tools are available
     */
    private function isI2cToolsAvailable(): bool
    {
        $result = shell_exec('which i2cget 2>/dev/null');
        return $result !== null && trim($result) !== '';
    }

    // OLED Display Methods

    private ?SSD1306 $display = null;

    /**
     * Initialize the OLED display
     *
     * @param int $i2cBus I2C bus number (default: 7 for Yahboom CUBE)
     * @param int $i2cAddr I2C address (default: 0x3C)
     * @param int $width Display width (default: 128)
     * @param int $height Display height (default: 32 for Yahboom CUBE)
     * @return bool True if initialization successful
     * @throws RuntimeException If SSD1306 extension not loaded or initialization fails
     */
    public function initializeDisplay(int $i2cBus = 7, int $i2cAddr = 0x3C, int $width = 128, int $height = 32): bool
    {
        if ($this->display !== null) {
            return true;
        }

        try {
            $this->display = new SSD1306(
                width: $width,
                height: $height,
                i2cBus: $i2cBus,
                i2cAddress: $i2cAddr,
                debug: $this->debug
            );

            if (!$this->display->begin()) {
                throw new RuntimeException("Failed to initialize SSD1306 display on I2C bus {$i2cBus}");
            }

            if ($this->debug) {
                echo "OLED display initialized on I2C bus {$i2cBus}, address 0x" . dechex($i2cAddr) . "\n";
            }

            return true;
        } catch (\Exception $e) {
            throw new RuntimeException("Failed to initialize OLED display: " . $e->getMessage());
        }
    }

    /**
     * Clear the OLED display
     *
     * @return bool True if successful
     * @throws RuntimeException If display not initialized
     */
    public function clearDisplay(): bool
    {
        if ($this->display === null) {
            throw new RuntimeException('OLED display not initialized. Call initializeDisplay() first.');
        }

        $this->display->clear();
        $this->display->display();

        if ($this->debug) {
            echo "OLED display cleared\n";
        }

        return true;
    }

    /**
     * Display text with typing animation
     *
     * @param string $text Text to display
     * @param int $textSize Text size (1-4)
     * @param int $typingSpeedMs Typing speed in milliseconds
     * @param int $x Starting X position (default: 0)
     * @param int $y Starting Y position (default: 0)
     * @return bool True if successful
     * @throws RuntimeException If display not initialized
     * @throws InvalidArgumentException If text size is invalid
     */
    public function displayTextWithTyping(string $text, int $textSize = 1, int $typingSpeedMs = 100, int $x = 0, int $y = 0): bool
    {
        if ($this->display === null) {
            throw new RuntimeException('OLED display not initialized. Call initializeDisplay() first.');
        }

        if ($textSize < 1 || $textSize > 4) {
            throw new InvalidArgumentException('Text size must be between 1 and 4');
        }

        // Clear display first
        $this->display->clear();
        $this->display->display();

        if ($this->debug) {
            echo "Typing text: '{$text}' (size: {$textSize}, speed: {$typingSpeedMs}ms)\n";
        }

        // Type each character with animation, building up the text
        for ($i = 0; $i < strlen($text); $i++) {
            // Clear display and redraw all characters up to current position
            $this->display->clear();

            // Draw the accumulated text (all characters up to current position)
            $currentText = substr($text, 0, $i + 1);
            $this->display->text($currentText, $x, $y, $textSize, SSD1306::WHITE);
            $this->display->display();

            // Wait for typing speed (convert ms to microseconds)
            usleep($typingSpeedMs * 1000);
        }

        // Text now persists on screen until next clear or new text

        return true;
    }

    /**
     * Display text immediately (no animation)
     *
     * @param string $text Text to display
     * @param int $textSize Text size (1-4)
     * @param int $x Starting X position (default: 0)
     * @param int $y Starting Y position (default: 0)
     * @param bool $clearFirst Whether to clear display first (default: true)
     * @return bool True if successful
     * @throws RuntimeException If display not initialized
     * @throws InvalidArgumentException If text size is invalid
     */
    public function displayText(string $text, int $textSize = 1, int $x = 0, int $y = 0, bool $clearFirst = true): bool
    {
        if ($this->display === null) {
            throw new RuntimeException('OLED display not initialized. Call initializeDisplay() first.');
        }

        if ($textSize < 1 || $textSize > 4) {
            throw new InvalidArgumentException('Text size must be between 1 and 4');
        }

        if ($clearFirst) {
            $this->display->clear();
        }

        $this->display->text($text, $x, $y, $textSize, SSD1306::WHITE);
        $this->display->display();

        if ($this->debug) {
            echo "Displayed text: '{$text}' at ({$x}, {$y})\n";
        }

        return true;
    }

    /**
     * Cleanup and close the OLED display
     *
     * @return bool True if successful
     */
    public function cleanupDisplay(): bool
    {
        if ($this->display !== null) {
            try {
                $this->display->end();
                $this->display = null;

                if ($this->debug) {
                    echo "OLED display cleaned up\n";
                }
            } catch (\Exception $e) {
                // Ignore cleanup errors
            }
        }

        return true;
    }

    /**
     * Check if OLED display is initialized
     *
     * @return bool True if initialized
     */
    public function isDisplayInitialized(): bool
    {
        return $this->display !== null;
    }

    public static function boot(): void
    {
        app()->singleton(CubeNano::class, function ($app) {
            $config = $app['config']['cubenano'];

            return new CubeNano(
                i2cBus: $config['i2c_bus'],
                delay: $config['delay'],
                debug: $config['debug']
            );
        });
    }
}
