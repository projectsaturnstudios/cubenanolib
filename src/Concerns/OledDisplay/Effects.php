<?php

namespace ProjectSaturnStudios\CubeNanoLib\Concerns\OledDisplay;

trait Effects
{
    /**
     * Invert display colors
     */
    public function invert_display(bool $invert, bool $refresh = false): void
    {
        if ($this->debug) {
            $state = $invert ? 'inverted' : 'normal';
            echo "Setting display to {$state}\n";
        }

        $this->display->invertDisplay($invert);

        if ($refresh) {
            $this->refresh();
        }
    }
}
