<?php
/**
 * CLI: verifies ar.php and en.php have exactly the same keys, and that no value is empty.
 * Usage: php tools/check_lang_parity.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$dir = __DIR__ . '/../includes/lang';
$ar = require $dir . '/ar.php';
$en = require $dir . '/en.php';

$problems = [];
foreach (array_diff_key($ar, $en) as $k => $_) { $problems[] = "missing in en.php: {$k}"; }
foreach (array_diff_key($en, $ar) as $k => $_) { $problems[] = "missing in ar.php: {$k}"; }
foreach (['ar' => $ar, 'en' => $en] as $name => $arr) {
    foreach ($arr as $k => $v) { if (trim((string) $v) === '') { $problems[] = "empty value in {$name}.php: {$k}"; } }
}

if ($problems) { echo implode(PHP_EOL, $problems), PHP_EOL; exit(1); }
echo 'OK: ', count($ar), ' keys in both languages', PHP_EOL;
