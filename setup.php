<?php
// One-time helper: open /setup.php?run=1 to create all tables from database_setup.sql. DELETE this file afterwards.
require_once __DIR__ . '/config.php';
header('Content-Type: text/plain; charset=utf-8');
if (($_GET['run'] ?? '') !== '1') { echo "Open /setup.php?run=1 to create the tables.\n"; exit; }
$sql = file_get_contents(__DIR__ . '/database_setup.sql');
if ($sql === false) { echo "database_setup.sql not found. Put it next to setup.php.\n"; exit; }
try {
    $db->multi_query($sql);
    do { if ($r = $db->store_result()) $r->free(); } while ($db->more_results() && $db->next_result());
    echo "Done! Tables created.\nNow delete setup.php and check.php from your project, then open the home page.\n";
} catch (Throwable $t) {
    echo "Failed: " . $t->getMessage() . "\n";
}
