<?php

header('Content-Type: text/plain; charset=utf-8');

$base = dirname(__DIR__);
echo "=== SAFI LIVE PDF & ROUTE DIAGNOSTIC AUDIT ===\n\n";

// 1. Check ReportController.php
$rcFile = $base.'/app/Http/Controllers/ReportController.php';
if (file_exists($rcFile)) {
    $rcContent = file_get_contents($rcFile);
    echo "1. ReportController.php:\n";
    echo '   - Size: '.filesize($rcFile)." bytes\n";
    echo '   - Last Modified: '.date('Y-m-d H:i:s', filemtime($rcFile))."\n";
    echo '   - Returns PDF view directly (HTML print): '.(strpos($rcContent, "return response()->view('reports.pdf'") !== false ? 'YES' : 'NO')."\n";
    echo '   - Has DomPDF / Binary Download: '.(strpos($rcContent, '->download(') !== false ? 'YES' : 'NO')."\n";
} else {
    echo "1. ReportController.php: NOT FOUND!\n";
}

// 2. Check reports/pdf.blade.php
$pdfFile = $base.'/resources/views/reports/pdf.blade.php';
if (file_exists($pdfFile)) {
    $pdfContent = file_get_contents($pdfFile);
    echo "\n2. resources/views/reports/pdf.blade.php:\n";
    echo '   - Size: '.filesize($pdfFile)." bytes\n";
    echo '   - Last Modified: '.date('Y-m-d H:i:s', filemtime($pdfFile))."\n";
    echo '   - Has Auto-Print window.print(): '.(strpos($pdfContent, 'window.print()') !== false ? 'YES (Triggers browser print dialog)' : 'NO')."\n";
} else {
    echo "\n2. resources/views/reports/pdf.blade.php: NOT FOUND!\n";
}

// 3. Check reports/daily.blade.php
$dailyFile = $base.'/resources/views/reports/daily.blade.php';
if (file_exists($dailyFile)) {
    $dailyContent = file_get_contents($dailyFile);
    echo "\n3. resources/views/reports/daily.blade.php:\n";
    echo '   - Size: '.filesize($dailyFile)." bytes\n";
    echo '   - Last Modified: '.date('Y-m-d H:i:s', filemtime($dailyFile))."\n";
    echo "   - Link target='_blank': ".(strpos($dailyContent, 'target="_blank"') !== false ? 'YES' : 'NO')."\n";
    echo '   - Uses client-side download function: '.(strpos($dailyContent, 'onclick="downloadReportPdf') !== false ? 'YES' : 'NO')."\n";
}

// 4. Check Root Directory accidental pollution & Cleanup Action
echo "\n4. Accidental files in root directory:\n";
$rootFiles = ['ReportController.php', 'daily.blade.php', 'monthly.blade.php', 'yearly.blade.php', 'pdf.blade.php', 'faceattend.css'];
foreach ($rootFiles as $rf) {
    if (file_exists($base.'/'.$rf)) {
        if (isset($_GET['clear']) && $_GET['clear'] == '1') {
            @unlink($base.'/'.$rf);
            echo "   - DELETED ACCIDENTAL ROOT FILE: $rf\n";
        } else {
            echo "   - ACCIDENTAL ROOT FILE: $rf (Modified: ".date('Y-m-d H:i:s', filemtime($base.'/'.$rf)).")\n";
        }
    }
}

// 5. Check if DomPDF is installed in vendor
$dompdfPath = $base.'/vendor/barryvdh/laravel-dompdf';
echo "\n5. DomPDF Library Status:\n";
echo '   - Installed in vendor: '.(is_dir($dompdfPath) ? 'YES' : 'NO')."\n";

// 6. Check Blade View Cache
$viewsDir = $base.'/storage/framework/views';
$cachedViews = is_dir($viewsDir) ? glob($viewsDir.'/*.php') : [];
echo "\n6. Blade View Cache:\n";
echo '   - Cached compiled views count: '.count($cachedViews)."\n";

// 7. Clear caches if requested
if (isset($_GET['clear']) && $_GET['clear'] == '1') {
    echo "\n>>> CLEARING CACHES NOW <<<\n";
    $clearedViews = 0;
    foreach ($cachedViews as $f) {
        if (@unlink($f)) {
            $clearedViews++;
        }
    }
    echo "   - Cleared View Cache files: $clearedViews\n";

    $bootstrapDir = $base.'/bootstrap/cache';
    if (is_dir($bootstrapDir)) {
        foreach (glob($bootstrapDir.'/*.php') as $bf) {
            @unlink($bf);
            echo '   - Cleared bootstrap cache: '.basename($bf)."\n";
        }
    }

    if (function_exists('opcache_reset')) {
        $op = opcache_reset();
        echo '   - OPcache reset: '.($op ? 'SUCCESS' : 'FAILED')."\n";
    }
}

echo "\n=== END OF AUDIT ===\n";
