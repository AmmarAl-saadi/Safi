<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require_once dirname(__DIR__).'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

use App\Models\Party;
use Illuminate\Contracts\Console\Kernel;

echo 'Current local Party count: '.Party::count()."\n";
echo 'Sample existing: '.Party::take(5)->pluck('name')->implode(' | ')."\n";
