<?php

namespace ProjectSaturnStudios\CubeNanoLib\Concerns\OledDisplay;

use ProjectSaturnStudios\SSD1306\SSD1306;

trait Graphics
{
    /**
     * Draw a pixel at specific coordinates
     */
    public function draw_pixel(int $x, int $y, bool $refresh = false): void
    {
        if ($this->debug) {
            echo "Drawing pixel at ({$x}, {$y})\n";
        }

        $this->display->pixel($x, $y);

        if ($refresh) {
            $this->refresh();
        }
    }

    /**
     * Draw a line between two points
     */
    public function draw_line(int $x0, int $y0, int $x1, int $y1, bool $refresh = false): void
    {
        if ($this->debug) {
            echo "Drawing line from ({$x0}, {$y0}) to ({$x1}, {$y1})\n";
        }

        $this->display->line($x0, $y0, $x1, $y1);

        if ($refresh) {
            $this->refresh();
        }
    }

    /**
     * Draw a rectangle
     */
    public function draw_rectangle(int $x, int $y, int $width, int $height, bool $filled = false, bool $refresh = false): void
    {
        if ($this->debug) {
            $type = $filled ? 'filled' : 'outline';
            echo "Drawing {$type} rectangle at ({$x}, {$y}) size {$width}x{$height}\n";
        }

        $this->display->rectangle($x, $y, $width, $height, SSD1306::WHITE, $filled);

        if ($refresh) {
            $this->refresh();
        }
    }

    /**
     * Draw a circle
     */
    public function draw_circle(int $x, int $y, int $radius, bool $filled = false, bool $refresh = false): void
    {
        if ($this->debug) {
            $type = $filled ? 'filled' : 'outline';
            echo "Drawing {$type} circle at ({$x}, {$y}) radius {$radius}\n";
        }

        $this->display->circle($x, $y, $radius, SSD1306::WHITE, $filled);

        if ($refresh) {
            $this->refresh();
        }
    }
}
