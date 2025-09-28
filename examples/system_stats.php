<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/../../SSD1306-PHP/src/SSD1306.php';

use ProjectSaturnStudios\CubeNanoLib\OLED;

// PHP port of cubenano/oled_persist.py using the 6-method OLED interface

class SystemStatsPersist
{
    private OLED $oled;
    private string $pidFile = '/tmp/oled_system_stats.pid';
    private ?array $prevCpuTimes = null; // [total, idle_all]
    
    public function __construct(bool $debug = false)
    {
        $this->ensureSingleInstance();
        $this->oled = new OLED(i2cBus: 7, debug: $debug);
        if (!$this->oled->begin()) {
            throw new RuntimeException('OLED not found on bus 7');
        }

        // Splash frame for visual confirmation
        $this->oled->clear();
        $this->oled->add_line('CPU: --%', 1);
        $this->oled->add_line('Temp: --C', 2);
        $this->oled->add_line('RAM: --% -> --GB', 3);
        $this->oled->add_line('Disk: --% -> --GB', 4);
        $this->oled->refresh();
        sleep(2);
    }

    public function run(): void
    {
        $running = true;
        if (function_exists('pcntl_signal')) {
            pcntl_signal(SIGINT, function () use (&$running) {
                $running = false;
            });
        }

        while ($running) {
            $cpu = $this->getCpuUsagePercent();
            $temp = $this->getCpuTempC();
            [$ramPct, $ramTotalGb] = $this->getRamStats();
            [$diskPct, $diskTotalGb] = $this->getDiskStats();

            $this->oled->clear();
            $this->oled->add_line("CPU: {$cpu}%", 1);
            $this->oled->add_line('Temp: ' . ($temp !== null ? $temp . 'C' : 'NA'), 2);
            $this->oled->add_line("RAM: {$ramPct}% -> {$ramTotalGb}GB", 3);
            $this->oled->add_line("Disk: {$diskPct}% -> {$diskTotalGb}GB", 4);
            $this->oled->refresh();

            if (function_exists('pcntl_signal_dispatch')) {
                pcntl_signal_dispatch();
            }
            usleep(500000); // 2 Hz
        }
    }

    private function ensureSingleInstance(): void
    {
        if (file_exists($this->pidFile)) {
            $pid = (int)@file_get_contents($this->pidFile);
            if ($pid > 0 && @posix_kill($pid, 0)) {
                throw new RuntimeException('Another system stats instance is running. Exiting.');
            }
        }
        file_put_contents($this->pidFile, (string)getmypid());
        register_shutdown_function(function () {
            if (file_exists($this->pidFile)) {
                @unlink($this->pidFile);
            }
        });
    }

    private function readCpuTimes(): ?array
    {
        $line = @file_get_contents('/proc/stat');
        if ($line === false) return null;
        $first = strtok($line, "\n");
        if (!$first || strpos($first, 'cpu ') !== 0) return null;
        $parts = preg_split('/\s+/', trim($first));
        // user nice system idle iowait irq softirq steal guest guest_nice
        $vals = array_map('intval', array_slice($parts, 1, 10));
        $idleAll = ($vals[3] ?? 0) + ($vals[4] ?? 0);
        $total = array_sum($vals);
        return [$total, $idleAll];
    }

    private function getCpuUsagePercent(): int
    {
        $now = $this->readCpuTimes();
        if ($now === null) return 0;
        if ($this->prevCpuTimes === null) {
            $this->prevCpuTimes = $now;
            usleep(100000);
            $now = $this->readCpuTimes() ?? $now;
        }
        [$tNow, $iNow] = $now;
        [$tPrev, $iPrev] = $this->prevCpuTimes;
        $dt = $tNow - $tPrev;
        $di = $iNow - $iPrev;
        $this->prevCpuTimes = $now;
        if ($dt <= 0) return 0;
        $usage = (int)round((($dt - $di) * 100.0) / $dt);
        return max(0, min(100, $usage));
    }

    private function getCpuTempC(): ?int
    {
        // Scan thermal zones preferring CPU
        $base = '/sys/devices/virtual/thermal';
        $candidates = [];
        if (is_dir($base)) {
            foreach (@scandir($base) ?: [] as $name) {
                if (strpos($name, 'thermal_zone') !== 0) continue;
                $tpath = $base . '/' . $name . '/type';
                $type = @trim((string)@file_get_contents($tpath));
                if ($type !== '') $candidates[] = [$type, $base . '/' . $name];
            }
        }
        $preferred = ['cpu-therm', 'cpu_thermal', 'cpu', 'tboard_cpu', 't_cpu'];
        $zone = null;
        foreach ($preferred as $key) {
            foreach ($candidates as [$t, $z]) {
                if (stripos($t, $key) !== false) { $zone = $z; break 2; }
            }
        }
        if ($zone === null && !empty($candidates)) $zone = $candidates[0][1];
        if (!$zone) return null;
        $tempFile = $zone . '/temp';
        $raw = @file_get_contents($tempFile);
        if ($raw === false) return null;
        $milli = (int)trim($raw);
        return (int)round($milli / 1000.0);
    }

    private function getRamStats(): array
    {
        $meminfo = @file_get_contents('/proc/meminfo');
        if ($meminfo === false) return [0, 0.0];
        $lines = explode("\n", $meminfo);
        $map = [];
        foreach ($lines as $line) {
            if (preg_match('/^(\w+):\s*(\d+)\s*kB/', $line, $m)) {
                $map[$m[1]] = (int)$m[2];
            }
        }
        $totalKb = $map['MemTotal'] ?? 0;
        $availKb = $map['MemAvailable'] ?? ($map['MemFree'] ?? 0);
        $usedKb = max(0, $totalKb - $availKb);
        $pct = $totalKb > 0 ? round($usedKb * 100 / $totalKb) : 0;
        $gb = round($totalKb / 1024 / 1024, 1);
        return [(int)$pct, $gb];
    }

    private function getDiskStats(): array
    {
        $out = @shell_exec("df -h / | tail -1");
        if (!$out) return [0, 0.0];
        $parts = preg_split('/\s+/', trim($out));
        if (count($parts) < 5) return [0, 0.0];
        $usedPct = (int)str_replace('%', '', $parts[4]);
        $size = $parts[1];
        $gb = 0.0;
        if (preg_match('/^(\d+(?:\.\d+)?)([KMGT]?)/', $size, $m)) {
            $val = (float)$m[1];
            $unit = $m[2] ?? '';
            $gb = match ($unit) {
                'T' => $val * 1024,
                'G' => $val,
                'M' => $val / 1024,
                'K' => $val / 1024 / 1024,
                default => $val / 1024 / 1024 / 1024,
            };
        }
        return [$usedPct, round($gb, 1)];
    }
}

// Entry
if (basename(__FILE__) === basename((string)($_SERVER['SCRIPT_NAME'] ?? ''))) {
    try {
        $app = new SystemStatsPersist(debug: false);
        $app->run();
    } catch (Throwable $e) {
        fwrite(STDERR, "system_stats error: " . $e->getMessage() . "\n");
        exit(1);
    }
}
