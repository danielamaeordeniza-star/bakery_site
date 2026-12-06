<?php
// Open /check.php to see why the database won't connect. DELETE this file when everything works.
require __DIR__ . '/db_env.php';
header('Content-Type: text/plain; charset=utf-8');
$s = db_settings();
echo "PHP " . PHP_VERSION . "\nmysqli extension: " . (extension_loaded('mysqli') ? 'yes' : 'NO') . "\n\nRailway variables:\n";
foreach (['MYSQLHOST','MYSQLUSER','MYSQLPASSWORD','MYSQLDATABASE','MYSQLPORT','MYSQL_URL'] as $n)
    echo '  ' . str_pad($n, 15) . (getenv($n) !== false && getenv($n) !== '' ? 'set' : 'MISSING') . "\n";
echo "\nTrying host={$s['host']} port={$s['port']} db={$s['name']} user={$s['user']}\n";
mysqli_report(MYSQLI_REPORT_OFF);
$db = mysqli_init(); $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
if (!@$db->real_connect($s['host'], $s['user'], $s['pass'], $s['name'], $s['port'])) {
    echo "CONNECT FAILED: " . $db->connect_error . "\n";
    echo "Tip: host 'localhost' means the MYSQL variables are not linked to this service.\n"; exit;
}
echo "Connected OK\n\nTables:\n";
foreach (['users','categories','products','ingredients','orders','order_items','payments','vw_daily_sales','vw_monthly_sales'] as $t) {
    $ok = @$db->query("SELECT 1 FROM `$t` LIMIT 1");
    echo '  ' . str_pad($t, 18) . ($ok ? 'ok' : 'MISSING - run database_setup.sql') . "\n";
}
