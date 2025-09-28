# CubeNanoLib for PHP

A comprehensive PHP library for controlling the Yahboom CubeNano device, including fan control, RGB LED effects, and OLED display management via I2C communication.

This is a PHP port of the original Python CubeNanoLib, providing the same functionality with proper PHP conventions, type safety, comprehensive testing, and integrated SSD1306 OLED display support.

## Features

### Hardware Control
- **Fan Control**: Turn the cooling fan on/off
- **RGB Effects**: 7 different lighting effects (off, breathing, marquee, rainbow, dazzling, water, cycle breathing)
- **RGB Colors**: 7 predefined colors (red, green, blue, yellow, purple, cyan, white)
- **RGB Speed Control**: 3 speed levels (low, medium, high)
- **Individual LED Control**: Control each of the 14 RGB LEDs individually with custom colors
- **Firmware Version**: Read the device firmware version

### OLED Display Support
- **SSD1306 Integration**: Full support for 128x32 OLED displays via PHP extension
- **Graphics Primitives**: Draw pixels, lines, rectangles, circles (filled and outlined)
- **Text Rendering**: Multi-line text display with size and color control
- **Display Management**: Initialize, clear, refresh, and cleanup operations
- **Hot-plug Support**: Automatic reconnection and error recovery
- **System Stats**: Built-in system monitoring display capabilities

### Development Features
- **Error Handling**: Comprehensive error handling and validation
- **Type Safety**: Full PHP 8.2+ type declarations
- **Laravel Integration**: Service providers, facades, and dependency injection
- **Examples**: Complete demo applications including starfield animation

## Requirements

### System Requirements
- PHP 8.2 or higher
- Linux system with I2C support (NVIDIA Jetson Orin/Nano recommended)
- `i2c-tools` package installed (`sudo apt-get install i2c-tools`)
- I2C device permissions (user must be in `i2c` group or run as root)

### OLED Display Requirements
- **SSD1306 PHP Extension**: Required for OLED functionality
- **Yahboom CUBE case** with built-in SSD1306 display (128x32), or
- **Compatible SSD1306 OLED display** connected via I2C

#### Installing SSD1306 PHP Extension

**Option 1: Precompiled Binary (Jetson Orin Nano + PHP 8.4)**
```bash
# Download the precompiled release
wget https://github.com/projectsaturnstudios/adafruit_ssd1306-php/releases/download/v1.0.0/ssd1306-php-v1.0.0-jetson-orin-nano-php8.4.tar.gz

# Extract and install
tar -xzf ssd1306-php-v1.0.0-jetson-orin-nano-php8.4.tar.gz
sudo cp ssd1306.so /usr/lib/php/20240924/
echo "extension=ssd1306.so" | sudo tee -a /etc/php/8.4/cli/php.ini

# Verify installation
php -m | grep ssd1306
```

**Option 2: Compile from Source**
```bash
git clone https://github.com/projectsaturnstudios/adafruit_ssd1306-php.git
cd adafruit_ssd1306-php
phpize
./configure --enable-ssd1306
make
sudo make install

# Add to php.ini
echo "extension=ssd1306.so" | sudo tee -a /etc/php/8.4/cli/php.ini
```

## Installation

### Via Composer (if published)

```bash
composer require projectsaturnstudios/cubenanolib
```

### Local Development

If you're using this as a local package in a Laravel project:

```bash
# The package should already be included in your composer.json repositories section
composer install
```

## Hardware Setup

1. Connect your CubeNano device to the I2C bus (default: bus 7 on Jetson Nano)
2. Ensure I2C is enabled on your system
3. Verify the device is detected:

```bash
# Scan for I2C devices
i2cdetect -y 7

# You should see device at address 0x0e
```

## Basic Usage

### Initialize the CubeNano

```php
use ProjectSaturnStudios\CubeNanoLib\CubeNano;

// Default initialization (I2C bus 7, 2ms delay, no debug)
$cube = new CubeNano();

// Custom initialization
$cube = new CubeNano(
    i2cBus: 7,      // I2C bus number
    delay: 0.002,   // Delay between I2C operations (seconds)
    debug: true     // Enable debug output
);
```

### Fan Control

```php
// Turn fan on
$cube->setFan(true);

// Turn fan off
$cube->setFan(false);
```

### RGB Effects

```php
// Using constants (recommended)
$cube->setRgbEffect(CubeNano::EFFECT_BREATHING);
$cube->setRgbEffect(CubeNano::EFFECT_RAINBOW);
$cube->setRgbEffect(CubeNano::EFFECT_OFF);

// Using numeric values
$cube->setRgbEffect(1); // Breathing
$cube->setRgbEffect(3); // Rainbow
$cube->setRgbEffect(0); // Off
```

Available effects:
- `EFFECT_OFF` (0): Turn off effects
- `EFFECT_BREATHING` (1): Breathing light
- `EFFECT_MARQUEE` (2): Marquee light
- `EFFECT_RAINBOW` (3): Rainbow light
- `EFFECT_DAZZLING` (4): Dazzling lights
- `EFFECT_WATER` (5): Running water lights
- `EFFECT_CYCLE_BREATHING` (6): Circulation breathing lights

### RGB Colors

```php
// Set effect color using constants
$cube->setRgbColor(CubeNano::COLOR_RED);
$cube->setRgbColor(CubeNano::COLOR_BLUE);

// Using numeric values
$cube->setRgbColor(0); // Red
$cube->setRgbColor(2); // Blue
```

Available colors:
- `COLOR_RED` (0): Red
- `COLOR_GREEN` (1): Green
- `COLOR_BLUE` (2): Blue
- `COLOR_YELLOW` (3): Yellow
- `COLOR_PURPLE` (4): Purple
- `COLOR_CYAN` (5): Cyan
- `COLOR_WHITE` (6): White

### RGB Speed Control

```php
// Set effect speed using constants
$cube->setRgbSpeed(CubeNano::SPEED_HIGH);
$cube->setRgbSpeed(CubeNano::SPEED_LOW);

// Using numeric values
$cube->setRgbSpeed(3); // High speed
$cube->setRgbSpeed(1); // Low speed
```

Available speeds:
- `SPEED_LOW` (1): Low speed
- `SPEED_MEDIUM` (2): Medium speed
- `SPEED_HIGH` (3): High speed

### Individual LED Control

```php
// Set individual LED colors (LED index 0-13)
$cube->setSingleColor(0, 255, 0, 0);    // LED 0: Red
$cube->setSingleColor(1, 0, 255, 0);    // LED 1: Green
$cube->setSingleColor(2, 0, 0, 255);    // LED 2: Blue

// Set all LEDs to the same color (index 255)
$cube->setSingleColor(255, 255, 255, 255); // All LEDs: White
$cube->setSingleColor(255, 0, 0, 0);       // All LEDs: Off
```

### Get Firmware Version

```php
$version = $cube->getVersion();
if ($version !== null) {
    echo "Firmware version: {$version}\n";
} else {
    echo "Could not read firmware version\n";
}
```

## OLED Display Usage

### Initialize the OLED Display

```php
use ProjectSaturnStudios\CubeNanoLib\OLED;

// Default initialization (I2C bus 7, address 0x3C, auto-clear)
$oled = new OLED();

// Custom initialization
$oled = new OLED(
    i2cBus: 7,          // I2C bus number
    i2cAddress: 0x3C,   // I2C address
    debug: true,        // Enable debug output
    clear: true         // Auto-clear on init
);
```

### Text Display

```php
// Add lines of text (1-4 lines for 128x32 display)
$oled->addLine("Hello World!", 1);
$oled->addLine("Line 2 text", 2, 1, OLED::WHITE);
$oled->addLine("Big Text", 3, 2); // Size 2x

// Refresh the display
$oled->refresh();
```

### Graphics Drawing

```php
// Draw pixels
$oled->drawPixel(64, 16, OLED::WHITE);

// Draw shapes
$oled->drawLine(0, 0, 127, 31, OLED::WHITE);
$oled->drawRect(10, 5, 30, 20, OLED::WHITE);
$oled->drawCircle(64, 16, 10, OLED::WHITE, true); // Filled circle

// Update display
$oled->display();
```

### System Stats Display

```php
// Simple system monitoring
$oled->clear();
$oled->addLine("CPU: 45%", 1);
$oled->addLine("Temp: 42C", 2);
$oled->addLine("RAM: 60% -> 4GB", 3);
$oled->addLine("Disk: 75% -> 32GB", 4);
$oled->refresh();
```

### Advanced Display Control

```php
// Display properties
$width = $oled->getWidth();   // 128
$height = $oled->getHeight(); // 32

// Display effects
$oled->setContrast(200);      // 0-255
$oled->invertDisplay(true);   // Invert colors
$oled->dim(false);           // Brightness control

// Hot-plug support with error recovery
while (true) {
    if ($oled->mainProgram()) {
        // Update display content
        $oled->clear();
        $oled->addLine("Status: OK", 1);
        $oled->refresh();
    }
    sleep(1);
}
```

## Complete Example

```php
<?php

use ProjectSaturnStudios\CubeNanoLib\CubeNano;
use ProjectSaturnStudios\CubeNanoLib\OLED;

// Initialize CubeNano and OLED
$cube = new CubeNano(debug: true);
$oled = new OLED(debug: true);

// Check firmware version
$version = $cube->getVersion();
echo "Firmware version: " . ($version ?? 'Unknown') . "\n";

// Display startup message
$oled->clear();
$oled->addLine("CubeNano Demo", 1);
$oled->addLine("Starting...", 2);
$oled->refresh();

// Turn on fan
$cube->setFan(true);
$oled->addLine("Fan: ON", 3);
$oled->refresh();

// Set rainbow effect at high speed
$cube->setRgbEffect(CubeNano::EFFECT_RAINBOW);
$cube->setRgbSpeed(CubeNano::SPEED_HIGH);
$oled->addLine("RGB: Rainbow", 4);
$oled->refresh();

// Wait 5 seconds
sleep(5);

// Switch to breathing red at medium speed
$cube->setRgbEffect(CubeNano::EFFECT_BREATHING);
$cube->setRgbColor(CubeNano::COLOR_RED);
$cube->setRgbSpeed(CubeNano::SPEED_MEDIUM);

$oled->clear();
$oled->addLine("RGB: Breathing", 1);
$oled->addLine("Color: Red", 2);
$oled->refresh();

// Wait 3 seconds
sleep(3);

// Create custom LED pattern
$oled->clear();
$oled->addLine("Custom Pattern", 1);
$oled->refresh();

for ($i = 0; $i < 14; $i++) {
    $red = ($i % 3 === 0) ? 255 : 0;
    $green = ($i % 3 === 1) ? 255 : 0;
    $blue = ($i % 3 === 2) ? 255 : 0;
    $cube->setSingleColor($i, $red, $green, $blue);
    
    // Update progress on OLED
    $progress = round(($i + 1) / 14 * 100);
    $oled->addLine("Progress: {$progress}%", 2);
    $oled->refresh();
    
    usleep(100000); // 100ms delay
}

// Wait 3 seconds
sleep(3);

// Turn everything off
$cube->setRgbEffect(CubeNano::EFFECT_OFF);
$cube->setFan(false);

$oled->clear();
$oled->addLine("Demo Complete!", 1);
$oled->addLine("All systems off", 2);
$oled->refresh();

echo "Demo complete!\n";
```

## Error Handling

The library includes comprehensive error handling:

```php
try {
    $cube = new CubeNano();
    
    // This will throw InvalidArgumentException
    $cube->setRgbEffect(10); // Invalid effect value
    
} catch (InvalidArgumentException $e) {
    echo "Invalid parameter: " . $e->getMessage() . "\n";
} catch (RuntimeException $e) {
    echo "Runtime error: " . $e->getMessage() . "\n";
}
```

## Testing

### Unit Tests

Run the unit tests (don't require hardware):

```bash
# From the package directory
composer test

# Or using PHPUnit directly
vendor/bin/phpunit
```

### Integration Tests

Run integration tests (require actual hardware):

```bash
# Run integration tests that communicate with hardware
vendor/bin/phpunit --group integration
```

The integration tests will:
- Verify hardware communication
- Test all fan and RGB functions
- Provide visual confirmation of effects
- Run a complete demonstration sequence

### Test Coverage

Generate test coverage report:

```bash
# Requires Xdebug
vendor/bin/phpunit --coverage-html coverage-html
```

## Troubleshooting

### I2C Tools Not Found

```bash
# Install i2c-tools
sudo apt-get update
sudo apt-get install i2c-tools
```

### Permission Denied

```bash
# Add user to i2c group
sudo usermod -a -G i2c $USER

# Or run with sudo (not recommended for production)
sudo php your-script.php
```

### Device Not Found

```bash
# Check if device is connected and detected
i2cdetect -y 7

# Try different I2C bus numbers
i2cdetect -l
```

### Debug Mode

Enable debug mode to see detailed I2C communication:

```php
$cube = new CubeNano(debug: true);
```

## Laravel Integration

If using in a Laravel project, you can create a service provider:

```php
// In your AppServiceProvider or custom provider
public function register()
{
    $this->app->singleton(CubeNano::class, function ($app) {
        return new CubeNano(
            i2cBus: config('cubenano.i2c_bus', 7),
            delay: config('cubenano.delay', 0.002),
            debug: config('cubenano.debug', false)
        );
    });
}
```

## Contributing

1. Fork the repository
2. Create a feature branch
3. Add tests for new functionality
4. Ensure all tests pass
5. Submit a pull request

## License

MIT License - see LICENSE file for details.

## Credits

- Original Python library by Yahboom Team
- PHP port by Project Saturn Studios, LLC
- Based on the CubeNano hardware by Yahboom Technology
