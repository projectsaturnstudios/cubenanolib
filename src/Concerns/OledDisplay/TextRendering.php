<?php

namespace ProjectSaturnStudios\CubeNanoLib\Concerns\OledDisplay;

use InvalidArgumentException;

trait TextRendering
{
    /**
     * Add text at specific X,Y coordinates
     */
    public function add_text(int $x, int $y, string $text, int $size = 1, bool $refresh = false): void
    {
        if ($this->debug) {
            echo "Adding text '{$text}' at ({$x}, {$y}) size {$size}\n";
        }

        $this->display->text($text, $x, $y, $size);

        if ($refresh) {
            $this->refresh();
        }
    }

    /**
     * Add text at a specific line (1-4 for 32px display)
     */
    public function add_line(string $text, int $line, int $size = 1, bool $refresh = false): void
    {
        if ($line < 1 || $line > 4) {
            throw new InvalidArgumentException("Line number must be between 1 and 4 for 32px display");
        }

        // Calculate Y position - 8px spacing for size 1, 16px for size 2
        $spacing = $size === 1 ? 8 : 16;
        $y = ($line - 1) * $spacing;

        if ($this->debug) {
            echo "Adding line {$line}: '{$text}' at Y={$y} size {$size}\n";
        }

        $this->display->text($text, 0, $y, $size);

        if ($refresh) {
            $this->refresh();
        }
    }
}
