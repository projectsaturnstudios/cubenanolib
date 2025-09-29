<?php

namespace ProjectSaturnStudios\CubeNanoLib\Concerns\OledDisplay;

trait Viewport
{
    /**
     * Get display dimensions
     */
    public function get_width(): int
    {
        return $this->display->getWidth();
    }

    public function get_height(): int
    {
        return $this->display->getHeight();
    }

    /**
     * Set display contrast (0-255)
     */
    public function set_contrast(int $contrast, bool $refresh = false): void
    {
        if ($this->debug) {
            echo "Setting contrast to {$contrast}\n";
        }

        $this->display->setContrast($contrast);

        if ($refresh) {
            $this->refresh();
        }
    }
}
