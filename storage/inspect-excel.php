<?php
require __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../vendor/shuchkin/simplexlsx/src/SimpleXLSX.php';
$xlsx = \Shuchkin\SimpleXLSX::parseFile($argv[1]);
if (!$xlsx) { throw new RuntimeException(\Shuchkin\SimpleXLSX::parseError()); }
foreach ($xlsx->sheetNames() as $i => $name) {
    $seen = []; $duplicates = []; $missing = []; $count = 0;
    foreach ($xlsx->rows($i) as $r => $row) {
        if (!$r || !array_filter([$row[1] ?? '', $row[2] ?? '', $row[5] ?? ''])) continue;
        $count++;
        $item = [trim($row[1]), trim($row[2]), trim($row[5])];
        if (in_array('', $item, true)) $missing[] = ['row' => $r + 1, 'values' => $item];
        if (isset($seen[$item[0]])) $duplicates[] = ['row' => $r + 1, 'values' => $item, 'previous' => $seen[$item[0]]];
        $seen[$item[0]] = $item;
    }
    echo json_encode(compact('name', 'count', 'duplicates', 'missing'), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT).PHP_EOL;
}
