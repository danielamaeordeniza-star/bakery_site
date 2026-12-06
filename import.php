<?php
// ONE-TIME database import page. DELETE this file and the two .sql files from GitHub when done.
$KEY = 'bakery-import-2026';   // you may change this; use the same text in the link

if (!hash_equals($KEY, (string)($_GET['key'] ?? ''))) {
    http_response_code(403);
    die('Forbidden. Open import.php?key=YOUR_KEY');
}

$title = 'Import';
require_once 'header.php';   // creates $db using your connection settings

function run_script(mysqli $db, string $sql): array {
    $errors = [];
    if (trim($sql) === '') return $errors;
    if (!$db->multi_query($sql)) {
        $errors[] = $db->error;
        return $errors;
    }
    do {
        if ($res = $db->store_result()) $res->free();
    } while ($db->more_results() && $db->next_result());
    if ($db->errno) $errors[] = $db->error;
    return $errors;
}

echo '<h1>Database import</h1>';
$all = [];

// Part 1: tables, data, view
$f1 = __DIR__ . '/railway_1_tables_and_data.sql';
if (!is_file($f1)) { die('<p>Missing file: railway_1_tables_and_data.sql (upload it next to import.php)</p>'); }
$e = run_script($db, file_get_contents($f1));
echo '<h2>Part 1: tables and data</h2>';
echo $e ? '<p style="color:red">Error: ' . e(implode(' | ', $e)) . '</p>' : '<p>Done.</p>';
$all = array_merge($all, $e);

// Part 2: procedures, functions, triggers
$f2 = __DIR__ . '/railway_2_procedures_and_triggers.sql';
if (!is_file($f2)) { die('<p>Missing file: railway_2_procedures_and_triggers.sql (upload it next to import.php)</p>'); }
$sql = file_get_contents($f2);
$start = strpos($sql, 'DELIMITER $$');
$errs = [];
if ($start === false) {
    $errs[] = 'DELIMITER marker not found in part 2 file';
} else {
    $pre  = substr($sql, 0, $start);
    $body = substr($sql, $start + strlen('DELIMITER $$'));
    $end  = strrpos($body, 'DELIMITER ;');
    if ($end !== false) $body = substr($body, 0, $end);

    $errs = run_script($db, $pre);              // the DROP ... IF EXISTS lines
    foreach (explode('$$', $body) as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '') continue;
        if (!$db->query($stmt)) $errs[] = $db->error;
    }
}
echo '<h2>Part 2: procedures, functions, triggers</h2>';
echo $errs ? '<p style="color:red">Error: ' . e(implode(' | ', $errs)) . '</p>' : '<p>Done.</p>';
$all = array_merge($all, $errs);

// Summary
echo '<h2>Result</h2><ul>';
foreach (['users','categories','products','ingredients','orders','order_items','payments'] as $t) {
    $r = $db->query("SELECT COUNT(*) c FROM `$t`");
    echo '<li>' . e($t) . ': ' . ($r ? (int)$r->fetch_assoc()['c'] . ' rows' : 'MISSING') . '</li>';
}
echo '</ul>';
echo $all
    ? '<p style="color:red"><b>Some steps failed. Copy the red message and send it to get help.</b></p>'
    : '<p><b>Import finished. Now DELETE import.php and both .sql files from GitHub, then open the home page.</b></p>';
echo '</main></body></html>';
