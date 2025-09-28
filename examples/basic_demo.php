<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../vendor/autoload.php';

use ProjectSaturnStudios\CubeNanoLib\CubeNano;

echo "CubeNano PHP Library Demo\n";
echo "========================\n\n";

try {
    // Initialize CubeNano with debug enabled
    echo "Initializing CubeNano...\n";
    $cube = new CubeNano(debug: true);
    
    // Check firmware version
    echo "Checking firmware version...\n";
    $version = $cube->getVersion();
    if ($version !== null) {
        echo "✓ Firmware version: {$version}\n";
    } else {
        echo "⚠ Could not read firmware version (device may not be connected)\n";
    }
    
    echo "\n--- Fan Control Demo ---\n";
    
    // Turn fan on
    echo "Turning fan ON...\n";
    if ($cube->setFan(true)) {
        echo "✓ Fan turned on\n";
    } else {
        echo "✗ Failed to turn fan on\n";
    }
    
    sleep(2);
    
    // Turn fan off
    echo "Turning fan OFF...\n";
    if ($cube->setFan(false)) {
        echo "✓ Fan turned off\n";
    } else {
        echo "✗ Failed to turn fan off\n";
    }
    
    echo "\n--- RGB Effects Demo ---\n";
    
    // Test rainbow effect
    echo "Setting rainbow effect...\n";
    if ($cube->setRgbEffect(CubeNano::EFFECT_RAINBOW)) {
        echo "✓ Rainbow effect set\n";
    } else {
        echo "✗ Failed to set rainbow effect\n";
    }
    
    sleep(3);
    
    // Test breathing effect with red color
    echo "Setting breathing red effect...\n";
    $cube->setRgbEffect(CubeNano::EFFECT_BREATHING);
    $cube->setRgbColor(CubeNano::COLOR_RED);
    $cube->setRgbSpeed(CubeNano::SPEED_MEDIUM);
    echo "✓ Breathing red effect set\n";
    
    sleep(3);
    
    echo "\n--- Individual LED Demo ---\n";
    
    // Set individual LEDs to different colors
    echo "Setting individual LED colors...\n";
    $colors = [
        [255, 0, 0],   // Red
        [0, 255, 0],   // Green
        [0, 0, 255],   // Blue
        [255, 255, 0], // Yellow
        [255, 0, 255], // Magenta
    ];
    
    for ($i = 0; $i < 5; $i++) {
        $color = $colors[$i];
        if ($cube->setSingleColor($i, $color[0], $color[1], $color[2])) {
            echo "✓ LED {$i} set to RGB({$color[0]}, {$color[1]}, {$color[2]})\n";
        } else {
            echo "✗ Failed to set LED {$i}\n";
        }
        usleep(200000); // 200ms delay
    }
    
    sleep(3);
    
    // Turn off all effects
    echo "\nTurning off all effects...\n";
    $cube->setRgbEffect(CubeNano::EFFECT_OFF);
    echo "✓ All effects turned off\n";
    
    echo "\nDemo completed successfully!\n";
    
} catch (InvalidArgumentException $e) {
    echo "✗ Invalid argument: " . $e->getMessage() . "\n";
} catch (RuntimeException $e) {
    echo "✗ Runtime error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "✗ Unexpected error: " . $e->getMessage() . "\n";
}
