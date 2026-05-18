<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = db();
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="water_management_backup_' . date('Ymd_His') . '.sql"');

echo "CREATE DATABASE IF NOT EXISTS water_management_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n";
echo "USE water_management_system;\n\nSET FOREIGN_KEY_CHECKS=0;\n";
foreach ($tables as $table) {
    echo "DROP TABLE IF EXISTS `{$table}`;\n";
}
echo "SET FOREIGN_KEY_CHECKS=1;\n\n";

foreach ($tables as $table) {
    $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch();
    echo $create['Create Table'] . ";\n\n";
    $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll();
    foreach ($rows as $row) {
        $columns = array_map(fn($col) => "`{$col}`", array_keys($row));
        $values = array_map(fn($value) => $value === null ? 'NULL' : $pdo->quote((string)$value), array_values($row));
        echo "INSERT INTO `{$table}` (" . implode(',', $columns) . ") VALUES (" . implode(',', $values) . ");\n";
    }
    echo "\n";
}

