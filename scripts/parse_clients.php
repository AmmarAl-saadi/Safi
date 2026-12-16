<?php

$lines = file(__DIR__ . '/../storage/clients_input.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$clients = [];
foreach ($lines as $line) {
    $line = trim($line);
    if (preg_match('/^\d+,(.+)$/u', $line, $m)) {
        $name = trim($m[1]);
        if ($name !== '' && $name !== 'الاسم') {
            $clients[] = $name;
        }
    }
}
$uniqueClients = array_values(array_unique($clients));
echo "Total parsed: " . count($clients) . "\n";
echo "Unique clients: " . count($uniqueClients) . "\n";
echo "First 5: " . implode(" | ", array_slice($uniqueClients, 0, 5)) . "\n";
echo "Last 5: " . implode(" | ", array_slice($uniqueClients, -5)) . "\n";

