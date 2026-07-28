<?php
require_once 'db_connect.php';

// Add picture column to products table
$alter_table_sql = "ALTER TABLE products ADD COLUMN picture VARCHAR(255) DEFAULT NULL AFTER status";

if ($conn->query($alter_table_sql)) {
    echo "Picture column added to products table successfully!<br>";
} else {
    echo "Error adding picture column: " . $conn->error . "<br>";
}

echo "<br><a href='dashboard_admin.php'>Go to Dashboard</a>";
?>
