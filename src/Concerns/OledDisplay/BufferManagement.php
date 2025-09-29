<?php

namespace ProjectSaturnStudios\CubeNanoLib\Concerns\OledDisplay;

trait BufferManagement
{
    /**
     * Refresh/update the display
     */
    public function refresh(): void
    {
        if ($this->debug) {
            echo "OLED display refreshed\n";
        }
        $this->display->display();
    }

    /**
     * Cleanup display resources
     */
    public function end(): void
    {
        if ($this->debug) {
            echo "OLED cleanup\n";
        }
        $this->display->end();
    }

    /**
     * Main program loop with hot-plug support
     * Equivalent to Python's main_program() method
     */
    public function mainProgram(): bool
    {
        try {
            // Try to initialize if not already done
            $state = $this->begin();

            if ($state) {
                if ($this->debug) {
                    echo "OLED main program loop active\n";
                }
                return true;
            }

            return false;
        } catch (\Exception $e) {
            if ($this->debug) {
                echo "OLED refresh error: " . $e->getMessage() . "\n";
            }
            return false;
        }
    }
}
