<?php

declare(strict_types=1);

namespace ProjectSaturnStudios\CubeNanoLib\Tests;

use PHPUnit\Framework\TestCase;
use ProjectSaturnStudios\CubeNanoLib\CubeNano;
use InvalidArgumentException;
use RuntimeException;

/**
 * Unit tests for CubeNano class
 */
class CubeNanoTest extends TestCase
{
    private CubeNano $cubeNano;
    
    protected function setUp(): void
    {
        // Skip tests if i2c-tools are not available (for CI/CD environments)
        if (!$this->isI2cToolsAvailable()) {
            $this->markTestSkipped('i2c-tools not available');
        }
        
        // Initialize with debug mode for testing
        $this->cubeNano = new CubeNano(i2cBus: 7, delay: 0.001, debug: true);
    }
    
    public function testConstructorWithDefaults(): void
    {
        if (!$this->isI2cToolsAvailable()) {
            $this->markTestSkipped('i2c-tools not available');
        }
        
        $cubeNano = new CubeNano();
        $this->assertInstanceOf(CubeNano::class, $cubeNano);
    }
    
    public function testConstructorWithCustomParameters(): void
    {
        if (!$this->isI2cToolsAvailable()) {
            $this->markTestSkipped('i2c-tools not available');
        }
        
        $cubeNano = new CubeNano(i2cBus: 1, delay: 0.005, debug: true);
        $this->assertInstanceOf(CubeNano::class, $cubeNano);
    }
    
    public function testConstructorThrowsExceptionWhenI2cToolsNotAvailable(): void
    {
        // This test would need to mock the shell_exec function to simulate missing i2c-tools
        // For now, we'll skip it as it's difficult to test without mocking
        $this->markTestSkipped('Requires mocking shell_exec to test properly');
    }
    
    public function testSetFanWithValidStates(): void
    {
        // Test turning fan on
        $result = $this->cubeNano->setFan(true);
        $this->assertIsBool($result);
        
        // Test turning fan off
        $result = $this->cubeNano->setFan(false);
        $this->assertIsBool($result);
    }
    
    public function testSetRgbEffectWithValidValues(): void
    {
        // Test all valid effect values
        for ($effect = 0; $effect <= 6; $effect++) {
            $result = $this->cubeNano->setRgbEffect($effect);
            $this->assertIsBool($result, "Effect {$effect} should return boolean");
        }
    }
    
    public function testSetRgbEffectWithInvalidValues(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cubeNano->setRgbEffect(-1);
    }
    
    public function testSetRgbEffectWithInvalidHighValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cubeNano->setRgbEffect(7);
    }
    
    public function testSetRgbSpeedWithValidValues(): void
    {
        // Test all valid speed values
        for ($speed = 1; $speed <= 3; $speed++) {
            $result = $this->cubeNano->setRgbSpeed($speed);
            $this->assertIsBool($result, "Speed {$speed} should return boolean");
        }
    }
    
    public function testSetRgbSpeedWithInvalidLowValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cubeNano->setRgbSpeed(0);
    }
    
    public function testSetRgbSpeedWithInvalidHighValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cubeNano->setRgbSpeed(4);
    }
    
    public function testSetRgbColorWithValidValues(): void
    {
        // Test all valid color values
        for ($color = 0; $color <= 6; $color++) {
            $result = $this->cubeNano->setRgbColor($color);
            $this->assertIsBool($result, "Color {$color} should return boolean");
        }
    }
    
    public function testSetRgbColorWithInvalidValues(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cubeNano->setRgbColor(-1);
    }
    
    public function testSetRgbColorWithInvalidHighValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cubeNano->setRgbColor(7);
    }
    
    public function testSetSingleColorWithValidValues(): void
    {
        // Test with valid LED index
        $result = $this->cubeNano->setSingleColor(0, 255, 128, 64);
        $this->assertIsBool($result);
        
        // Test with all LEDs (index 255)
        $result = $this->cubeNano->setSingleColor(255, 0, 255, 0);
        $this->assertIsBool($result);
        
        // Test with maximum LED index
        $result = $this->cubeNano->setSingleColor(13, 100, 200, 50);
        $this->assertIsBool($result);
    }
    
    public function testSetSingleColorWithInvalidIndex(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cubeNano->setSingleColor(14, 255, 255, 255);
    }
    
    public function testSetSingleColorWithInvalidNegativeIndex(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cubeNano->setSingleColor(-1, 255, 255, 255);
    }
    
    public function testSetSingleColorWithInvalidRedValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cubeNano->setSingleColor(0, 256, 255, 255);
    }
    
    public function testSetSingleColorWithInvalidGreenValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cubeNano->setSingleColor(0, 255, -1, 255);
    }
    
    public function testSetSingleColorWithInvalidBlueValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cubeNano->setSingleColor(0, 255, 255, 300);
    }
    
    public function testGetVersion(): void
    {
        $version = $this->cubeNano->getVersion();
        // Version should be either an integer or null (if hardware not connected)
        $this->assertTrue(is_int($version) || is_null($version));
        
        if (is_int($version)) {
            $this->assertGreaterThanOrEqual(0, $version);
            $this->assertLessThanOrEqual(255, $version);
        }
    }
    
    public function testConstants(): void
    {
        // Test RGB effect constants
        $this->assertEquals(0, CubeNano::EFFECT_OFF);
        $this->assertEquals(1, CubeNano::EFFECT_BREATHING);
        $this->assertEquals(2, CubeNano::EFFECT_MARQUEE);
        $this->assertEquals(3, CubeNano::EFFECT_RAINBOW);
        $this->assertEquals(4, CubeNano::EFFECT_DAZZLING);
        $this->assertEquals(5, CubeNano::EFFECT_WATER);
        $this->assertEquals(6, CubeNano::EFFECT_CYCLE_BREATHING);
        
        // Test RGB color constants
        $this->assertEquals(0, CubeNano::COLOR_RED);
        $this->assertEquals(1, CubeNano::COLOR_GREEN);
        $this->assertEquals(2, CubeNano::COLOR_BLUE);
        $this->assertEquals(3, CubeNano::COLOR_YELLOW);
        $this->assertEquals(4, CubeNano::COLOR_PURPLE);
        $this->assertEquals(5, CubeNano::COLOR_CYAN);
        $this->assertEquals(6, CubeNano::COLOR_WHITE);
        
        // Test RGB speed constants
        $this->assertEquals(1, CubeNano::SPEED_LOW);
        $this->assertEquals(2, CubeNano::SPEED_MEDIUM);
        $this->assertEquals(3, CubeNano::SPEED_HIGH);
    }
    
    public function testConstantsUsage(): void
    {
        // Test using constants with methods
        $result = $this->cubeNano->setRgbEffect(CubeNano::EFFECT_BREATHING);
        $this->assertIsBool($result);
        
        $result = $this->cubeNano->setRgbColor(CubeNano::COLOR_RED);
        $this->assertIsBool($result);
        
        $result = $this->cubeNano->setRgbSpeed(CubeNano::SPEED_HIGH);
        $this->assertIsBool($result);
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
