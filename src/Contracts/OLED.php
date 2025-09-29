<?php

declare(strict_types=1);

namespace ProjectSaturnStudios\CubeNanoLib\Contracts;

/**
 * OLED Display Interface Contract
 * 
 * Defines the contract for OLED display controllers in the CubeNanoLib package.
 * This interface ensures consistent behavior across different OLED implementations
 * while providing comprehensive display functionality.
 * 
 * @author Project Saturn Studios, LLC
 * @version 4.0.0
 * @since 2025-09-28
 */
interface OLED
{
    /**
     * Initialize the OLED display.
     * 
     * Prepares the display for operation, including hardware initialization,
     * I2C communication setup, and initial state configuration.
     * 
     * @return bool True if initialization was successful, false otherwise
     */
    public function begin(): bool;

    /**
     * Clear the display buffer and screen.
     * 
     * Removes all content from both the internal buffer and the physical
     * display, setting all pixels to black/off state.
     * 
     * @return void
     */
    public function clear(): void;

    /**
     * Add text at specific X,Y coordinates.
     * 
     * Places text at the specified pixel coordinates with optional sizing
     * and automatic refresh capability.
     * 
     * @param int $x X coordinate (0-127 for 128px width)
     * @param int $y Y coordinate (0-31 for 32px height)
     * @param string $text Text content to display
     * @param int $size Text size multiplier (1=normal, 2=double, etc.)
     * @param bool $refresh Whether to immediately update the display
     * @return void
     */
    public function add_text(int $x, int $y, string $text, int $size = 1, bool $refresh = false): void;

    /**
     * Add text at a specific line position.
     * 
     * Places text at predefined line positions (1-4 for 32px displays)
     * with automatic Y coordinate calculation and spacing.
     * 
     * @param string $text Text content to display
     * @param int $line Line number (1-4 for 32px display)
     * @param int $size Text size multiplier (1=normal, 2=double, etc.)
     * @param bool $refresh Whether to immediately update the display
     * @return void
     * @throws \InvalidArgumentException If line number is out of range
     */
    public function add_line(string $text, int $line, int $size = 1, bool $refresh = false): void;

    /**
     * Refresh/update the display with current buffer contents.
     * 
     * Pushes the current buffer state to the physical display,
     * making all pending changes visible.
     * 
     * @return void
     */
    public function refresh(): void;

    /**
     * Draw a single pixel at specified coordinates.
     * 
     * Sets a single pixel to the specified state (on/off) at the
     * given coordinates with optional immediate refresh.
     * 
     * @param int $x X coordinate (0-127)
     * @param int $y Y coordinate (0-31)
     * @param bool $refresh Whether to immediately update the display
     * @return void
     */
    public function draw_pixel(int $x, int $y, bool $refresh = false): void;

    /**
     * Draw a line between two points.
     * 
     * Creates a straight line from the starting coordinates to the
     * ending coordinates using Bresenham's line algorithm.
     * 
     * @param int $x0 Starting X coordinate
     * @param int $y0 Starting Y coordinate
     * @param int $x1 Ending X coordinate
     * @param int $y1 Ending Y coordinate
     * @param bool $refresh Whether to immediately update the display
     * @return void
     */
    public function draw_line(int $x0, int $y0, int $x1, int $y1, bool $refresh = false): void;

    /**
     * Draw a rectangle.
     * 
     * Creates a rectangle with the specified dimensions, either as an
     * outline or filled shape based on the filled parameter.
     * 
     * @param int $x Top-left X coordinate
     * @param int $y Top-left Y coordinate
     * @param int $width Rectangle width in pixels
     * @param int $height Rectangle height in pixels
     * @param bool $filled Whether to fill the rectangle (true) or draw outline (false)
     * @param bool $refresh Whether to immediately update the display
     * @return void
     */
    public function draw_rectangle(int $x, int $y, int $width, int $height, bool $filled = false, bool $refresh = false): void;

    /**
     * Draw a circle.
     * 
     * Creates a circle with the specified center and radius, either as an
     * outline or filled shape based on the filled parameter.
     * 
     * @param int $x Center X coordinate
     * @param int $y Center Y coordinate
     * @param int $radius Circle radius in pixels
     * @param bool $filled Whether to fill the circle (true) or draw outline (false)
     * @param bool $refresh Whether to immediately update the display
     * @return void
     */
    public function draw_circle(int $x, int $y, int $radius, bool $filled = false, bool $refresh = false): void;

    /**
     * Invert display colors.
     * 
     * Toggles the display between normal and inverted color modes.
     * In inverted mode, white pixels become black and vice versa.
     * 
     * @param bool $invert True to invert colors, false for normal display
     * @param bool $refresh Whether to immediately update the display
     * @return void
     */
    public function invert_display(bool $invert, bool $refresh = false): void;

    /**
     * Set display contrast/brightness.
     * 
     * Adjusts the display contrast level from minimum (0) to maximum (255).
     * Higher values result in brighter, more contrasted display output.
     * 
     * @param int $contrast Contrast level (0-255)
     * @param bool $refresh Whether to immediately update the display
     * @return void
     * @throws \InvalidArgumentException If contrast is out of range
     */
    public function set_contrast(int $contrast, bool $refresh = false): void;

    /**
     * Start horizontal scrolling to the right.
     * 
     * Initiates automatic horizontal scrolling animation moving content
     * from left to right across the specified page range.
     * 
     * @param int $startPage Starting page number (0-7)
     * @param int $endPage Ending page number (0-7)
     * @return void
     * @throws \InvalidArgumentException If page numbers are out of range
     */
    public function scroll_right(int $startPage = 0, int $endPage = 3): void;

    /**
     * Start horizontal scrolling to the left.
     * 
     * Initiates automatic horizontal scrolling animation moving content
     * from right to left across the specified page range.
     * 
     * @param int $startPage Starting page number (0-7)
     * @param int $endPage Ending page number (0-7)
     * @return void
     * @throws \InvalidArgumentException If page numbers are out of range
     */
    public function scroll_left(int $startPage = 0, int $endPage = 3): void;

    /**
     * Stop all scrolling animations.
     * 
     * Immediately halts any active scrolling animations and returns
     * the display to static mode.
     * 
     * @return void
     */
    public function stop_scroll(): void;

    /**
     * Get display width in pixels.
     * 
     * Returns the horizontal resolution of the display in pixels.
     * 
     * @return int Display width (typically 128)
     */
    public function get_width(): int;

    /**
     * Get display height in pixels.
     * 
     * Returns the vertical resolution of the display in pixels.
     * 
     * @return int Display height (typically 32 or 64)
     */
    public function get_height(): int;

    /**
     * Cleanup display resources and end operations.
     * 
     * Properly releases hardware resources, closes I2C connections,
     * and prepares the display for shutdown. Should be called when
     * display operations are complete.
     * 
     * @return void
     */
    public function end(): void;

    /**
     * Main program loop with hot-plug support.
     * 
     * Provides automatic reconnection and error recovery for robust
     * operation in embedded environments. Equivalent to Python's
     * main_program() method for compatibility.
     * 
     * @return bool True if the main program loop is active and healthy
     */
    public function mainProgram(): bool;
}