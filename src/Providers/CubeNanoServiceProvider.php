<?php
declare(strict_types=1);

namespace ProjectSaturnStudios\CubeNanoLib\Providers;

use ProjectSaturnStudios\CubeNanoLib\CubeNano;
use ProjectSaturnStudios\CubeNanoLib\OLED;
use ProjectSaturnStudios\LaravelDesignPatterns\Providers\BaseServiceProvider;

/**
 * Laravel Service Provider for CubeNanoLib
 */
class CubeNanoServiceProvider extends BaseServiceProvider
{
    protected array $config = [
        'cubenano' => __DIR__ . '/../../config/cubenano.php',
    ];

    protected array $publishable_config = [
        ['key' => 'cubenano', 'file_path' => 'cubenano.php', 'groups' => ['cubenano']],
    ];

    protected array $routes = [];
    protected array $commands = [];
    protected array $bootables = [
        CubeNano::class,
        OLED::class
    ];
}
