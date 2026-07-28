<?php
// Database configuration
$db_host = "localhost";     // Database host (usually localhost)
$db_user = "root";         // Database username (default: root for XAMPP)
$db_pass = "Ywh@0823";             // Database password (default: blank for XAMPP)
$db_name = "warehouse_system";      // Database name (ensure exact match)

// Create database connection with auto-create fallback
try {
	$conn = @new mysqli($db_host, $db_user, $db_pass, $db_name);

	if ($conn->connect_error) {
		// If the database doesn't exist, create it and reconnect
		if (stripos($conn->connect_error, 'Unknown database') !== false) {
			$tmp = new mysqli($db_host, $db_user, $db_pass);
			if ($tmp->connect_error) {
				throw new Exception("Connection failed: " . $tmp->connect_error);
			}
			$tmp->query("CREATE DATABASE IF NOT EXISTS `" . $db_name . "`");
			$tmp->close();
			// Reconnect to the newly created database
			$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
			if ($conn->connect_error) {
				throw new Exception("Connection failed: " . $conn->connect_error);
			}
		} else {
			throw new Exception("Connection failed: " . $conn->connect_error);
		}
	}

	// Set charset to utf8mb4
	$conn->set_charset("utf8mb4");

	// Ensure recovery-related columns exist for account recovery by email/SMS.
	// Using SHOW COLUMNS keeps compatibility with older MySQL/MariaDB versions.
	$hasEmail = $conn->query("SHOW COLUMNS FROM users LIKE 'email'");
	if ($hasEmail && $hasEmail->num_rows === 0) {
		$conn->query("ALTER TABLE users ADD COLUMN email VARCHAR(120) NULL");
	}

	$hasPhone = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
	if ($hasPhone && $hasPhone->num_rows === 0) {
		$conn->query("ALTER TABLE users ADD COLUMN phone VARCHAR(30) NULL");
	}

	$hasAuthSecret = $conn->query("SHOW COLUMNS FROM users LIKE 'authenticator_secret'");
	if ($hasAuthSecret && $hasAuthSecret->num_rows === 0) {
		$conn->query("ALTER TABLE users ADD COLUMN authenticator_secret VARCHAR(64) NULL");
	}

	$hasProductStatus = $conn->query("SHOW COLUMNS FROM products LIKE 'status'");
	if ($hasProductStatus && $hasProductStatus->num_rows === 0) {
		$conn->query("ALTER TABLE products ADD COLUMN status ENUM('active','rejected') NOT NULL DEFAULT 'active'");
	}
} catch (Exception $e) {
	// Log the error (in a production environment, you'd want to log this more securely)
	error_log("Database connection error: " . $e->getMessage());
	
	// Show user-friendly error message
	die("Sorry, there was a problem connecting to the database. Please try again later.");
}

// Function to clean input data
function clean_input($data) {
	global $conn;
	$data = trim($data);
	$data = stripslashes($data);
	$data = htmlspecialchars($data);
	return $conn->real_escape_string($data);
}

// Function to close database connection
function close_connection() {
	global $conn;
	if (isset($conn) && $conn instanceof mysqli) {
		$conn->close();
	}
}

// Register shutdown function to ensure connection is closed
register_shutdown_function('close_connection');
?> 