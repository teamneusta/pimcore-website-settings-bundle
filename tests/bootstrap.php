<?php declare(strict_types=1);

use Neusta\Pimcore\TestingFramework\BootstrapPimcore;

require_once dirname(__DIR__) . '/vendor/autoload.php';

BootstrapPimcore::bootstrap(
    PIMCORE_PROJECT_ROOT: __DIR__ . '/app',
    KERNEL_CLASS: TestKernel::class,
);
