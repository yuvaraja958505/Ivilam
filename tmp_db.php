<?php
$_SERVER['HTTP_HOST'] = 'localhost';
include('config/config.inc.php');
$tables = ['incomeexpense', 'income', 'expense', 'chit_master'];
$res = "";
try {
    $db->query("ALTER TABLE incomeexpense ADD COLUMN chit_id INT(11) NULL DEFAULT NULL AFTER category_id");
    echo "Successfully added chit_id column to incomeexpense table.\n";
} catch (PDOException $e) {
    if ($e->getCode() == '42S21') {
        echo "Column chit_id already exists in incomeexpense table.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
?>
