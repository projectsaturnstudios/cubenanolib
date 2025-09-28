<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/../../SSD1306-PHP/src/SSD1306.php';

use ProjectSaturnStudios\CubeNanoLib\OLED;

// Intermediate package hello using 6-method OLED interface
$oled = new OLED(i2cBus: 7, debug: true);
if (!$oled->begin()) {
    fwrite(STDERR, "OLED not found on bus 7\n");
    exit(1);
}

// Show message lines
$oled->clear();
$oled->add_text(0, 0, 'HELLO PHP', true);

sleep(8);


