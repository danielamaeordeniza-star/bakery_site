<?php
foreach (['MYSQLHOST','MYSQLPORT','MYSQLUSER','MYSQLDATABASE','MYSQL_URL'] as $k) {
    echo $k . ': ' . (getenv($k) ?: ($_ENV[$k] ?? $_SERVER[$k] ?? 'MISSING')) . "<br>";
}
