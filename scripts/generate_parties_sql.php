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

$now = date('Y-m-d H:i:s');
$values = [];
foreach ($uniqueClients as $c) {
    $escaped = addslashes($c);
    $values[] = "('{$escaped}', '{$now}', '{$now}')";
}

$sql = "-- Import " . count($uniqueClients) . " clients into parties table\n";
$sql .= "INSERT INTO `parties` (`name`, `created_at`, `updated_at`)\nVALUES\n" . implode(",\n", $values) . "\nON DUPLICATE KEY UPDATE `updated_at` = VALUES(`updated_at`);\n";

file_put_contents(__DIR__ . '/../storage/import_parties.sql', $sql);
echo "SQL generated: storage/import_parties.sql with " . count($uniqueClients) . " parties.\n";

