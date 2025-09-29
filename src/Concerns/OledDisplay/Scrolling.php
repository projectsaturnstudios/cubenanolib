<?php

namespace ProjectSaturnStudios\CubeNanoLib\Concerns\OledDisplay;

trait Scrolling
{
    /**
     * Start horizontal scroll right
     */
    public function scroll_right(int $startPage = 0, int $endPage = 3): void
    {
        if ($this->debug) {
            echo "Starting scroll right from page {$startPage} to {$endPage}\n";
        }

        $this->display->startScrollRight($startPage, $endPage);
    }

    /**
     * Start horizontal scroll left
     */
    public function scroll_left(int $startPage = 0, int $endPage = 3): void
    {
        if ($this->debug) {
            echo "Starting scroll left from page {$startPage} to {$endPage}\n";
        }

        $this->display->startScrollLeft($startPage, $endPage);
    }

    /**
     * Stop scrolling
     */
    public function stop_scroll(): void
    {
        if ($this->debug) {
            echo "Stopping scroll\n";
        }

        $this->display->stopScroll();
    }
}
