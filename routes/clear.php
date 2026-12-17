<?php
require __DIR__.'/../kahsei/vendor/autoload.php';
$app = require __DIR__.'/../kahsei/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

foreach (['config:clear', 'route:clear', 'view:clear', 'cache:clear'] as $cmd) {
    try {
        $kernel->call($cmd);
        echo $cmd . ' done<br>';
    } catch (Throwable $e) {
        echo $cmd . ' failed: ' . $e->getMessage() . '<br>';
    }
}