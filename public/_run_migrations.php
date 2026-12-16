<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

if (($_GET['key'] ?? '') !== 'SafiMigrate-71a9') {
    http_response_code(404);
    exit('Not found');
}

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

try {
    echo "SAFI - live migrations runner\n";
    echo "============================\n\n";

    if (! Schema::hasTable('migrations')) {
        $kernel->call('migrate:install');
    }

    $recorded = DB::table('migrations')->pluck('migration')->all();
    $pending = [];

    foreach (glob(base_path('database/migrations').'/*.php') ?: [] as $file) {
        $name = basename($file, '.php');

        if (! in_array($name, $recorded, true)) {
            $pending[] = $name;
        }
    }

    echo 'applied already : '.count($recorded)."\n";
    echo 'pending         : '.($pending === [] ? 'none' : implode(', ', $pending))."\n\n";

    if ($pending !== []) {
        $kernel->call('migrate', ['--force' => true]);
        echo $kernel->output()."\n";
    }

    $hasRepPurchases = Schema::hasColumn('purchases', 'representative');
    $hasRepInvoices = Schema::hasColumn('purchase_invoices', 'representative');

    echo "VERIFY COLUMNS:\n";
    echo '  purchases.representative         : '.($hasRepPurchases ? 'OK' : 'MISSING')."\n";
    echo '  purchase_invoices.representative : '.($hasRepInvoices ? 'OK' : 'MISSING')."\n";

    echo "\n";

    $kernel->call('optimize:clear');
    echo 'CACHE CLEAR      : '.trim((string) $kernel->output())."\n";

    if (@unlink(__FILE__)) {
        echo "\nSUCCESS - this runner file deleted itself.\n";
        echo "All live database migrations and caches updated successfully!\n";
    } else {
        echo "\nSUCCESS - please delete public/_run_migrations.php manually for security.\n";
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo "FAILED:\n\n".$e->getMessage()."\n";
}
