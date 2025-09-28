<?php

return [
    /*
    |--------------------------------------------------------------------------
    | I2C Bus Configuration
    |--------------------------------------------------------------------------
    |
    | The I2C bus number where the CubeNano device is connected.
    | Default is 7 for Jetson Nano, but may vary on other systems.
    |
    */
    'i2c_bus' => env('CUBENANO_I2C_BUS', 7),

    /*
    |--------------------------------------------------------------------------
    | I2C Operation Delay
    |--------------------------------------------------------------------------
    |
    | Delay in seconds between I2C operations. This helps ensure reliable
    | communication with the device. Reduce for faster operations, increase
    | if experiencing communication issues.
    |
    */
    'delay' => env('CUBENANO_DELAY', 0.002),

    /*
    |--------------------------------------------------------------------------
    | Debug Mode
    |--------------------------------------------------------------------------
    |
    | Enable debug output for I2C operations. Useful for troubleshooting
    | communication issues. Should be disabled in production.
    |
    */
    'debug' => env('CUBENANO_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | OLED Display Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the SSD1306 OLED display integrated with CubeNano.
    | The display uses the same I2C bus but a different address.
    |
    */
    'oled_address' => env('CUBENANO_OLED_ADDRESS', 0x3C),
    'oled_auto_clear' => env('CUBENANO_OLED_AUTO_CLEAR', true),
];
