<?php

declare(strict_types=1);

namespace ProjectSaturnStudios\CubeNanoLib\Tests;

use PHPUnit\Framework\TestCase;
use ProjectSaturnStudios\CubeNanoLib\CubeNano;

/**
 * Integration tests for CubeNano class
 * 
 * These tests require actual hardware to be connected.
 * Run with: php vendor/bin/phpunit --group integration
 * 
 * @group integration
 */
class CubeNanoIntegrationTest extends TestCase
{
    private CubeNano $cubeNano;
    
    protected function setUp(): void
    {
        // Skip if not running integration tests
        if (!$this->isRunningIntegrationTests()) {
            $this->markTestSkipped('Integration tests skipped. Use --group integration to run.');
        }
        
        // Skip tests if i2c-tools are not available
        if (!$this->isI2cToolsAvailable()) {
            $this->markTestSkipped('i2c-tools not available');
        }
        
        // Initialize with I2C bus 7 (Jetson Nano default)
        $this->cubeNano = new CubeNano(i2cBus: 7, delay: 0.1, debug: true);
    }
    
    protected function tearDown(): void
    {
        if (isset($this->cubeNano)) {
            // Turn off all effects and fan when tests complete
            $this->cubeNano->setRgbEffect(CubeNano::EFFECT_OFF);
            $this->cubeNano->setFan(false);
        }
    }
    
    /**
     * Test hardware communication by checking firmware version
     */
    public function testHardwareCommunication(): void
    {
        $version = $this->cubeNano->getVersion();
        
        // If hardware is connected, version should be a valid integer
        $this->assertIsInt($version, 'Hardware should return a valid firmware version');
        $this->assertGreaterThanOrEqual(0, $version);
        $this->assertLessThanOrEqual(255, $version);
        
        echo "\nFirmware version: {$version}\n";
    }
    
    /**
     * Test fan control with visual verification
     */
    public function testFanControlIntegration(): void
    {
        echo "\n=== Testing Fan Control ===\n";
        
        // Turn fan on
        echo "Turning fan ON...\n";
        $result = $this->cubeNano->setFan(true);
        $this->assertTrue($result, 'Fan should turn on successfully');
        
        // Wait for user to verify
        sleep(2);
        
        // Turn fan off
        echo "Turning fan OFF...\n";
        $result = $this->cubeNano->setFan(false);
        $this->assertTrue($result, 'Fan should turn off successfully');
        
        sleep(1);
    }
    
    /**
     * Test RGB effects with visual verification
     */
    public function testRgbEffectsIntegration(): void
    {
        echo "\n=== Testing RGB Effects ===\n";
        
        $effects = [
            CubeNano::EFFECT_OFF => 'OFF',
            CubeNano::EFFECT_BREATHING => 'BREATHING',
            CubeNano::EFFECT_MARQUEE => 'MARQUEE',
            CubeNano::EFFECT_RAINBOW => 'RAINBOW',
            CubeNano::EFFECT_DAZZLING => 'DAZZLING',
            CubeNano::EFFECT_WATER => 'WATER',
            CubeNano::EFFECT_CYCLE_BREATHING => 'CYCLE_BREATHING'
        ];
        
        foreach ($effects as $effect => $name) {
            echo "Setting effect: {$name} ({$effect})...\n";
            $result = $this->cubeNano->setRgbEffect($effect);
            $this->assertTrue($result, "Effect {$name} should set successfully");
            sleep(2); // Allow time to see the effect
        }
        
        // Turn off effects
        $this->cubeNano->setRgbEffect(CubeNano::EFFECT_OFF);
    }
    
    /**
     * Test RGB colors with visual verification
     */
    public function testRgbColorsIntegration(): void
    {
        echo "\n=== Testing RGB Colors ===\n";
        
        // Set breathing effect first
        $this->cubeNano->setRgbEffect(CubeNano::EFFECT_BREATHING);
        sleep(1);
        
        $colors = [
            CubeNano::COLOR_RED => 'RED',
            CubeNano::COLOR_GREEN => 'GREEN',
            CubeNano::COLOR_BLUE => 'BLUE',
            CubeNano::COLOR_YELLOW => 'YELLOW',
            CubeNano::COLOR_PURPLE => 'PURPLE',
            CubeNano::COLOR_CYAN => 'CYAN',
            CubeNano::COLOR_WHITE => 'WHITE'
        ];
        
        foreach ($colors as $color => $name) {
            echo "Setting color: {$name} ({$color})...\n";
            $result = $this->cubeNano->setRgbColor($color);
            $this->assertTrue($result, "Color {$name} should set successfully");
            sleep(2); // Allow time to see the color
        }
        
        // Turn off effects
        $this->cubeNano->setRgbEffect(CubeNano::EFFECT_OFF);
    }
    
    /**
     * Test RGB speeds with visual verification
     */
    public function testRgbSpeedsIntegration(): void
    {
        echo "\n=== Testing RGB Speeds ===\n";
        
        // Set marquee effect first
        $this->cubeNano->setRgbEffect(CubeNano::EFFECT_MARQUEE);
        $this->cubeNano->setRgbColor(CubeNano::COLOR_BLUE);
        sleep(1);
        
        $speeds = [
            CubeNano::SPEED_LOW => 'LOW',
            CubeNano::SPEED_MEDIUM => 'MEDIUM',
            CubeNano::SPEED_HIGH => 'HIGH'
        ];
        
        foreach ($speeds as $speed => $name) {
            echo "Setting speed: {$name} ({$speed})...\n";
            $result = $this->cubeNano->setRgbSpeed($speed);
            $this->assertTrue($result, "Speed {$name} should set successfully");
            sleep(3); // Allow time to see the speed difference
        }
        
        // Turn off effects
        $this->cubeNano->setRgbEffect(CubeNano::EFFECT_OFF);
    }
    
    /**
     * Test individual LED control with visual verification
     */
    public function testSingleLedControlIntegration(): void
    {
        echo "\n=== Testing Individual LED Control ===\n";
        
        // Test setting individual LEDs to different colors
        $colors = [
            [255, 0, 0],   // Red
            [0, 255, 0],   // Green
            [0, 0, 255],   // Blue
            [255, 255, 0], // Yellow
            [255, 0, 255], // Magenta
            [0, 255, 255], // Cyan
        ];
        
        // Light up first 6 LEDs with different colors
        for ($i = 0; $i < 6; $i++) {
            $color = $colors[$i];
            echo "Setting LED {$i} to RGB({$color[0]}, {$color[1]}, {$color[2]})...\n";
            $result = $this->cubeNano->setSingleColor($i, $color[0], $color[1], $color[2]);
            $this->assertTrue($result, "LED {$i} should set successfully");
            sleep(0.5);
        }
        
        sleep(3); // Allow time to see the pattern
        
        // Test setting all LEDs to white
        echo "Setting ALL LEDs to white...\n";
        $result = $this->cubeNano->setSingleColor(255, 255, 255, 255);
        $this->assertTrue($result, 'All LEDs should set to white successfully');
        
        sleep(2);
        
        // Turn off all LEDs
        echo "Turning off all LEDs...\n";
        $result = $this->cubeNano->setSingleColor(255, 0, 0, 0);
        $this->assertTrue($result, 'All LEDs should turn off successfully');
    }
    
    /**
     * Test complete sequence demonstrating all features
     */
    public function testCompleteSequence(): void
    {
        echo "\n=== Complete Feature Demonstration ===\n";
        
        // 1. Check firmware version
        $version = $this->cubeNano->getVersion();
        echo "Firmware version: {$version}\n";
        
        // 2. Turn on fan
        echo "Fan ON\n";
        $this->cubeNano->setFan(true);
        sleep(1);
        
        // 3. Rainbow effect at high speed
        echo "Rainbow effect at high speed\n";
        $this->cubeNano->setRgbEffect(CubeNano::EFFECT_RAINBOW);
        $this->cubeNano->setRgbSpeed(CubeNano::SPEED_HIGH);
        sleep(3);
        
        // 4. Breathing red at medium speed
        echo "Breathing red at medium speed\n";
        $this->cubeNano->setRgbEffect(CubeNano::EFFECT_BREATHING);
        $this->cubeNano->setRgbColor(CubeNano::COLOR_RED);
        $this->cubeNano->setRgbSpeed(CubeNano::SPEED_MEDIUM);
        sleep(3);
        
        // 5. Custom LED pattern
        echo "Custom LED pattern\n";
        for ($i = 0; $i < 14; $i++) {
            $hue = ($i / 14.0) * 360;
            [$r, $g, $b] = $this->hsvToRgb($hue, 1.0, 1.0);
            $this->cubeNano->setSingleColor($i, (int)$r, (int)$g, (int)$b);
            usleep(100000); // 100ms delay
        }
        sleep(2);
        
        // 6. Turn everything off
        echo "Turning everything off\n";
        $this->cubeNano->setRgbEffect(CubeNano::EFFECT_OFF);
        $this->cubeNano->setFan(false);
        
        echo "Sequence complete!\n";
    }
    
    /**
     * Convert HSV to RGB
     */
    private function hsvToRgb(float $h, float $s, float $v): array
    {
        $h = $h / 60.0;
        $c = $v * $s;
        $x = $c * (1 - abs(fmod($h, 2) - 1));
        $m = $v - $c;
        
        if ($h < 1) {
            $r = $c; $g = $x; $b = 0;
        } elseif ($h < 2) {
            $r = $x; $g = $c; $b = 0;
        } elseif ($h < 3) {
            $r = 0; $g = $c; $b = $x;
        } elseif ($h < 4) {
            $r = 0; $g = $x; $b = $c;
        } elseif ($h < 5) {
            $r = $x; $g = 0; $b = $c;
        } else {
            $r = $c; $g = 0; $b = $x;
        }
        
        return [
            ($r + $m) * 255,
            ($g + $m) * 255,
            ($b + $m) * 255
        ];
    }
    
    /**
     * Check if running integration tests
     */
    private function isRunningIntegrationTests(): bool
    {
        // Check if --group integration is specified
        $args = $_SERVER['argv'] ?? [];
        return in_array('integration', $args) || 
               (in_array('--group', $args) && in_array('integration', $args));
    }
    
    /**
     * Check if i2c-tools are available
     */
    private function isI2cToolsAvailable(): bool
    {
        $result = shell_exec('which i2cget 2>/dev/null');
        return $result !== null && trim($result) !== '';
    }
}
