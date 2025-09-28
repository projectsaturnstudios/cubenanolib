<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/../../SSD1306-PHP/src/SSD1306.php';

use ProjectSaturnStudios\SSD1306\SSD1306;
use ProjectSaturnStudios\CubeNanoLib\CubeNano;

/**
 * PHP Starfield Demo
 * 
 * Port of the Python oled_starfield.py demo showing animated starfield
 * with planets and comets that sync RGB effects to celestial events.
 * 
 * @author Project Saturn Studios, LLC
 */
class StarfieldDemo
{
    private const WIDTH = 128;
    private const HEIGHT = 32; // Match Python exactly
    private const NUM_STARS = 30; // Reduced for smaller display
    private const MIN_SPEED = 1;
    private const MAX_SPEED = 3;
    
    // Body spawn settings
    private const BODY_SPAWN_CHANCE = 0.03;
    private const PLANET_MIN_R = 3;
    private const PLANET_MAX_R = 6;
    
    // Comet settings
    private const COMET_SPEED = 3;
    private const COMET_TAIL = 22;
    
    private SSD1306 $display;
    private ?CubeNano $cubeNano;
    private array $stars = [];
    private ?array $planet = null;
    private ?array $comet = null;
    private ?array $rocket = null;
    private bool $hadBody = false;
    private ?string $bodyKind = null;
    private int $consecutiveOledErrors = 0;
    
    public function __construct(bool $enableRgb = true, bool $debug = false)
    {
        // Kill any existing OLED processes
        $this->killExistingOledProcesses();
        $this->killI2cBusHolders(7);
        
        // Initialize SSD1306 display via intermediate package (extension-backed)
        $this->display = new SSD1306(width: self::WIDTH, height: self::HEIGHT, i2cBus: 7, i2cAddress: 0x3C, debug: $debug);
        if (!$this->display->begin()) {
            throw new RuntimeException("OLED not found on bus 7");
        }
        
        // Optional RGB controller
        $this->cubeNano = null;
        if ($enableRgb) {
            try {
                $this->cubeNano = new CubeNano(i2cBus: 7, debug: $debug);
            } catch (Exception $e) {
                echo "RGB controller not available: {$e->getMessage()}\n";
            }
        }
        
        $this->initializeStars();
        
        echo "Starfield demo initialized. Press Ctrl+C to exit.\n";

        // Write PID file for external control
        @file_put_contents('/tmp/cubenano_starfield.pid', (string)getmypid());
    }
    
    private function killExistingOledProcesses(): void
    {
        $currentPid = getmypid();
        
        // Kill processes containing OLED-related scripts (but not this process)
        $patterns = [
            'starfield_demo.php',
            'system_stats.php',
            'oled_persist.py',
            'oled_starfield.py',
            'oled.py'
        ];
        
        foreach ($patterns as $pattern) {
            // Get PIDs first, then kill only if not current process
            $output = shell_exec("pgrep -f '{$pattern}' 2>/dev/null || true");
            if ($output) {
                $pids = array_filter(explode("\n", trim($output)));
                foreach ($pids as $pid) {
                    $pid = (int)$pid;
                    if ($pid > 0 && $pid !== $currentPid) {
                        posix_kill($pid, SIGTERM);
                    }
                }
            }
        }

        // Also kill PID from our known pidfile if present
        $pidfile = '/tmp/cubenano_starfield.pid';
        if (file_exists($pidfile)) {
            $oldPid = (int)trim((string)@file_get_contents($pidfile));
            if ($oldPid > 0 && $oldPid !== $currentPid) {
                @posix_kill($oldPid, SIGTERM);
            }
        }
        
        // Clean up any PID files
        $pidFiles = [
            '/tmp/oled_starfield.pid',
            '/tmp/oled_persist.pid',
            '/tmp/oled_system_stats.pid',
            '/tmp/cubenano_starfield.pid'
        ];
        
        foreach ($pidFiles as $pidFile) {
            if (file_exists($pidFile)) {
                unlink($pidFile);
            }
        }
        
        // Give processes time to exit
        usleep(500000); // 500ms

        // Escalate to SIGKILL if any remain
        foreach ($patterns as $pattern) {
            $output = shell_exec("pgrep -f '{$pattern}' 2>/dev/null || true");
            if ($output) {
                $pids = array_filter(explode("\n", trim($output)));
                foreach ($pids as $pid) {
                    $pid = (int)$pid;
                    if ($pid > 0 && $pid !== $currentPid) {
                        @posix_kill($pid, SIGKILL);
                    }
                }
            }
        }
    }

    private function killI2cBusHolders(int $bus): void
    {
        // Kill any process holding /dev/i2c-{bus}
        $dev = "/dev/i2c-{$bus}";
        $output = shell_exec("lsof -t {$dev} 2>/dev/null");
        if ($output) {
            $pids = array_filter(explode("\n", trim($output)));
            foreach ($pids as $pid) {
                $pid = (int)$pid;
                if ($pid > 0 && $pid !== getmypid()) {
                    posix_kill($pid, SIGTERM);
                }
            }
            // brief grace period, then SIGKILL if still present
            usleep(200000);
            $output2 = shell_exec("lsof -t {$dev} 2>/dev/null");
            if ($output2) {
                $pids2 = array_filter(explode("\n", trim($output2)));
                foreach ($pids2 as $pid2) {
                    $pid2 = (int)$pid2;
                    if ($pid2 > 0 && $pid2 !== getmypid()) {
                        posix_kill($pid2, SIGKILL);
                    }
                }
            }
        }
    }
    
    private function initializeStars(): void
    {
        $this->stars = [];
        for ($i = 0; $i < self::NUM_STARS; $i++) {
            $this->stars[] = [
                'x' => rand(0, self::WIDTH - 1),
                'y' => rand(0, self::HEIGHT - 1),
                'z' => rand(self::MIN_SPEED, self::MAX_SPEED)
            ];
        }
    }
    
    private function rgbPlanetOn(int $colorIndex, int $speed = 1): void
    {
        if (!$this->cubeNano) {
            return;
        }
        
        try {
            $this->cubeNano->setRgbSpeed(max(1, min(3, $speed)));
            $this->cubeNano->setRgbColor($colorIndex);
            $this->cubeNano->setRgbEffect(CubeNano::EFFECT_BREATHING);
        } catch (Exception $e) {
            // Ignore RGB errors
        }
    }
    
    private function rgbCometOn(int $speed = 2): void
    {
        if (!$this->cubeNano) {
            return;
        }
        
        try {
            $this->cubeNano->setRgbSpeed(max(1, min(3, $speed)));
            $this->cubeNano->setRgbColor(CubeNano::COLOR_BLUE); // Blue for comets
            $this->cubeNano->setRgbEffect(CubeNano::EFFECT_WATER); // Running water
        } catch (Exception $e) {
            // Ignore RGB errors
        }
    }
    
    private function rgbOff(): void
    {
        if (!$this->cubeNano) {
            return;
        }
        
        try {
            $this->cubeNano->setRgbEffect(CubeNano::EFFECT_OFF);
        } catch (Exception $e) {
            // Ignore RGB errors
        }
    }
    
    private function updateStars(): void
    {
        foreach ($this->stars as &$star) {
            $star['x'] -= $star['z']; // Move left by speed
            
            if ($star['x'] < 0) {
                // Respawn on the right at random row and speed
                $star['x'] = self::WIDTH - 1;
                $star['y'] = rand(0, self::HEIGHT - 1);
                $star['z'] = rand(self::MIN_SPEED, self::MAX_SPEED);
            }
        }
    }
    
    private function drawStars(): void
    {
        foreach ($this->stars as $star) {
            // Draw star pixel
            $this->display->pixel($star['x'], $star['y'], SSD1306::WHITE);

            // Add trail for fast stars
            if ($star['z'] >= 3 && $star['x'] - 1 >= 0) {
                $this->display->pixel($star['x'] - 1, $star['y'], SSD1306::WHITE);
            }
        }
    }
    
    private function spawnBodies(): void
    {
        $bodyPresent = ($this->planet !== null) || ($this->comet !== null);
        
        if (!$bodyPresent && (rand() / getrandmax()) < self::BODY_SPAWN_CHANCE) {
            $roll = rand() / getrandmax();
            if ($roll < 0.5) {
                // Spawn planet
                $r = rand(self::PLANET_MIN_R, self::PLANET_MAX_R);
                $speed = ($r <= (self::PLANET_MIN_R + self::PLANET_MAX_R) / 2) ? 1 : 2;
                $y = rand($r, self::HEIGHT - 1 - $r);
                
                $this->planet = [
                    'x' => (float)(self::WIDTH + $r),
                    'y' => $y,
                    'r' => $r,
                    'speed' => (float)$speed,
                    // planets rendered clean (no rings)
                ];
                
                $this->bodyKind = 'planet';

                // RGB for planet
                $planetColor = ($r >= 5) ? CubeNano::COLOR_PURPLE : CubeNano::COLOR_YELLOW;
                $rgbSpeed = ($speed === 1) ? CubeNano::SPEED_LOW : CubeNano::SPEED_MEDIUM;
                $this->rgbPlanetOn($planetColor, $rgbSpeed);
            } elseif ($roll < 0.85) {
                // Spawn comet
                $y = rand(2, self::HEIGHT - 3);
                $dy = [-0.2, 0.0, 0.2][rand(0, 2)];
                
                $this->comet = [
                    'x' => (float)(self::WIDTH + 5),
                    'y' => (float)$y,
                    'dx' => (float)self::COMET_SPEED,
                    'dy' => $dy,
                    'trail' => []
                ];
                
                $this->bodyKind = 'comet';

                // RGB for comet
                $this->rgbCometOn(CubeNano::SPEED_HIGH);
            } else {
                // Rocket spawn
                $y = rand(5, self::HEIGHT - 6);
                $this->rocket = [
                    'x' => (float)(self::WIDTH + 4),
                    'y' => (float)$y,
                    'vx' => 2.0,
                    'vy' => (rand(0,1) ? -0.2 : 0.2),
                    'thrust' => 0,
                    'cooldown' => rand(5,15)
                ];
                $this->bodyKind = 'rocket';
            }
        }
    }
    
    private function updatePlanet(): void
    {
        if ($this->planet === null) {
            return;
        }
        
        $this->planet['x'] -= $this->planet['speed'];
        
        $planetX = intval($this->planet['x']);
        $planetY = intval($this->planet['y']);
        $planetR = $this->planet['r'];
        
        // No rings
        
        // Draw planet as filled circle
        $this->display->circle($planetX, $planetY, $planetR, SSD1306::WHITE, true);
        
        // Add subtle crescent edge for larger planets (avoid full trench)
        if ($planetR >= 4) {
            $edgeR = max(1, (int)round($planetR * 0.5));
            $edgeCx = $planetX + (int)round($planetR * 0.2);
            $edgeCy = $planetY - (int)round($planetR * 0.1);
            // outline arc approximation: plot sparse points on small arc
            for ($deg = -60; $deg <= 60; $deg += 12) {
                $theta = deg2rad((float)$deg);
                $px = $edgeCx + (int)round($edgeR * cos($theta));
                $py = $edgeCy + (int)round($edgeR * sin($theta));
                if ($px >= 0 && $px < self::WIDTH && $py >= 0 && $py < self::HEIGHT) {
                    $this->display->pixel($px, $py, SSD1306::BLACK);
                }
            }
        }
        
        // Start early RGB off as it nears the left edge
        if ($this->planet['x'] < 15 && $this->bodyKind === 'planet') {
            $this->rgbOff();
        }
        
        // Check if planet has exited
        if ($this->planet['x'] + $this->planet['r'] < 0) {
            $this->planet = null;
        }
    }
    
    private function updateComet(): void
    {
        if ($this->comet === null) {
            return;
        }
        
        // Add current position to trail
        array_unshift($this->comet['trail'], [
            intval($this->comet['x']),
            intval($this->comet['y'])
        ]);
        
        // Limit trail length
        if (count($this->comet['trail']) > self::COMET_TAIL) {
            array_pop($this->comet['trail']);
        }
        
        // Draw comet tail first (background)
        foreach ($this->comet['trail'] as $i => $pos) {
            if ($i > 0) {
                // Fade the tail - every other pixel for older trail parts
                if ($i <= 3 || $i % 2 === 0) {
                    if ($pos[0] >= 0 && $pos[0] < self::WIDTH && 
                        $pos[1] >= 0 && $pos[1] < self::HEIGHT) {
                        $this->display->pixel($pos[0], $pos[1], SSD1306::WHITE);
                    }
                }
            }
        }
        
        // Draw comet head (larger head)
        $xh = intval($this->comet['x']);
        $yh = intval($this->comet['y']);
        
        // Brighter, larger head 5x3
        for ($dx = 0; $dx < 5; $dx++) {
            for ($dy = 0; $dy < 3; $dy++) {
                $px = $xh - $dx;
                $py = $yh - $dy;
                if ($px >= 0 && $px < self::WIDTH && $py >= 0 && $py < self::HEIGHT) {
                    $this->display->pixel($px, $py, SSD1306::WHITE);
                }
            }
        }
        
        // Move comet
        $this->comet['x'] -= $this->comet['dx'];
        $this->comet['y'] += $this->comet['dy'];
        
        // Early RGB off near exit
        if ($this->comet['x'] < 10 && $this->bodyKind === 'comet') {
            $this->rgbOff();
        }
        
        // Check if comet has exited
        if ($this->comet['x'] < -5 || 
            $this->comet['y'] < -2 || 
            $this->comet['y'] > self::HEIGHT + 2) {
            $this->comet = null;
        }
    }
    
    private function drawEllipse(int $cx, int $cy, int $rx, int $ry, int $color, bool $filled): void
    {
        // Simple ellipse drawing using rectangle approximation
        if ($filled) {
            $this->display->rectangle($cx - $rx, $cy - $ry, $rx * 2, $ry * 2, $color, true);
        } else {
            // Draw ellipse outline using multiple rectangles
            for ($i = 0; $i < $rx; $i++) {
                $y_offset = intval($ry * sqrt(1 - ($i * $i) / ($rx * $rx)));
                $this->display->pixel($cx + $i, $cy + $y_offset, $color);
                $this->display->pixel($cx + $i, $cy - $y_offset, $color);
                $this->display->pixel($cx - $i, $cy + $y_offset, $color);
                $this->display->pixel($cx - $i, $cy - $y_offset, $color);
            }
        }
    }

    private function updateRocket(): void
    {
        if ($this->rocket === null) return;

        // Move
        $this->rocket['x'] -= $this->rocket['vx'];
        $this->rocket['y'] += $this->rocket['vy'];

        // Thrust timing
        if ($this->rocket['thrust'] > 0) {
            $this->rocket['thrust']--;
        } else {
            $this->rocket['cooldown']--;
            if ($this->rocket['cooldown'] <= 0) {
                $this->rocket['thrust'] = rand(3, 8);
                $this->rocket['cooldown'] = rand(10, 20);
                if ($this->cubeNano) {
                    // Ignite: all LEDs orange to mimic flame, fan on
                    $this->cubeNano->setSingleColor(255, 255, 165, 0);
                    $this->cubeNano->setFan(true);
                }
            }
        }

        // Draw rocket body (3px column + nose)
        $x = (int)$this->rocket['x'];
        $y = (int)$this->rocket['y'];
        $body = [[$x,$y], [$x,$y-1], [$x,$y-2]];
        $nose = [$x+1, $y-2];
        foreach ($body as [$bx,$by]) {
            if ($bx>=0 && $bx<self::WIDTH && $by>=0 && $by<self::HEIGHT) $this->display->pixel($bx,$by, SSD1306::WHITE);
        }
        if ($nose[0]>=0 && $nose[0]<self::WIDTH && $nose[1]>=0 && $nose[1]<self::HEIGHT) $this->display->pixel($nose[0],$nose[1], SSD1306::WHITE);

        // Fins
        if ($x-1>=0 && $y-1>=0) $this->display->pixel($x-1, $y-1, SSD1306::WHITE);
        if ($x-1>=0 && $y>=0)   $this->display->pixel($x-1, $y, SSD1306::WHITE);

        // Flame if thrust
        if ($this->rocket['thrust'] > 0) {
            for ($fy=1; $fy<=2; $fy++) {
                $fx = $x-1; $fyPix = $y+$fy;
                if ($fx>=0 && $fx<self::WIDTH && $fyPix>=0 && $fyPix<self::HEIGHT) $this->display->pixel($fx, $fyPix, SSD1306::WHITE);
            }
        } else {
            // calming: blue breathing and fan off
            if ($this->cubeNano) {
                $this->cubeNano->setRgbColor(CubeNano::COLOR_BLUE);
                $this->cubeNano->setRgbEffect(CubeNano::EFFECT_BREATHING);
                $this->cubeNano->setFan(false);
            }
        }

        // Exit
        if ($this->rocket['x'] < -4 || $this->rocket['y'] < -3 || $this->rocket['y'] > self::HEIGHT+3) {
            if ($this->cubeNano) {
                $this->cubeNano->setRgbColor(CubeNano::COLOR_BLUE);
                $this->cubeNano->setRgbEffect(CubeNano::EFFECT_BREATHING);
                $this->cubeNano->setFan(false);
            }
            $this->rocket = null;
        }
    }
    
    private function updateRgbState(): void
    {
        $nowBodyPresent = ($this->planet !== null) || ($this->comet !== null) || ($this->rocket !== null);
        
        if (!$nowBodyPresent && $this->hadBody) {
            $this->rgbOff();
        }
        
        $this->hadBody = $nowBodyPresent;
    }
    
    private function refreshDisplay(): bool
    {
        try {
            $this->display->display();
            $this->consecutiveOledErrors = 0;
            return true;
        } catch (Exception $e) {
            try {
                usleep(50000); // 50ms delay
                // Re-init and display again
                $this->display->begin();
                $this->display->display();
                $this->consecutiveOledErrors = 0;
                return true;
            } catch (Exception $e2) {
                $this->consecutiveOledErrors++;
                if ($this->consecutiveOledErrors >= 3) {
                    usleep(500000); // 500ms delay
                    $this->consecutiveOledErrors = 0;
                }
                return false;
            }
        }
    }
    
    public function run(): void
    {
        $running = true;
        
        // Set up signal handlers for graceful exit
        if (function_exists('pcntl_signal')) {
            pcntl_signal(SIGINT, function() use (&$running) {
                $running = false;
                echo "\nExiting starfield; last frame persists\n";
            });
        }
        
        while ($running) {
            // Clear display
            $this->display->clear();
            
            // Update and draw stars (background layer)
            $this->updateStars();
            $this->drawStars();
            
            // Spawn celestial bodies
            $this->spawnBodies();
            
            // Update and draw planet (middle layer)
            $this->updatePlanet();
            
            // Update and draw comet (foreground layer)
            $this->updateComet();
            
            // Update and draw rocket (foreground)
            $this->updateRocket();

            // Manage RGB state
            $this->updateRgbState();
            
            // Front arc of ring (occluding over planet) after planet draw
            if (!empty($this->planet['ringed'])) {
                $tilt = $this->planet['tilt'] ?? 0.0;
                $rx = (int)($this->planet['ringRx'] ?? ($planetR + 4));
                $ry = (int)($this->planet['ringRy'] ?? max(2, (int)round($planetR * 0.5)));
                for ($deg = 0; $deg < 360; $deg += 6) {
                    $theta = deg2rad((float)$deg);
                    $ex = (int)round($rx * cos($theta));
                    $ey = (int)round($ry * sin($theta));
                    $rxp = (int)round($ex * cos($tilt) - $ey * sin($tilt));
                    $ryp = (int)round($ex * sin($tilt) + $ey * cos($tilt));
                    $px = $planetX + $rxp; $py = $planetY + $ryp;
                    if ($py >= $planetY && $px >= 0 && $px < self::WIDTH && $py >= 0 && $py < self::HEIGHT) {
                        $this->display->pixel($px, $py, SSD1306::WHITE);
                    }
                }
            }

            // Refresh display with error recovery
            $this->refreshDisplay();
            
            // Check for signals
            if (function_exists('pcntl_signal_dispatch')) {
                pcntl_signal_dispatch();
            }
            
            // ~25 FPS, lighter on I2C
            usleep(40000); // 40ms = 25 FPS
        }
    }
    
    public function __destruct()
    {
        // Clean shutdown
        if ($this->cubeNano) {
            $this->rgbOff();
        }
    }
}

// Main execution
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    try {
        $demo = new StarfieldDemo(enableRgb: true, debug: false);
        $demo->run();
    } catch (Exception $e) {
        echo "Error: {$e->getMessage()}\n";
        exit(1);
    }
}
