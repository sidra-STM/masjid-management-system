<?php
// apply-migration.php - Apply database migrations

// Database connection
$host = "localhost";
$user = "root";
$password = "";
$database = "masjid_management";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "Connected to database successfully.\n";

// Migration 1: Add yearly_wood_fee to community_members table
echo "Applying Migration 1: Adding yearly_wood_fee to community_members...\n";

$checkColumn = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = '$database' AND TABLE_NAME = 'community_members' AND COLUMN_NAME = 'yearly_wood_fee'";

$result = $conn->query($checkColumn);

if ($result && $result->num_rows == 0) {
    // Column doesn't exist, add it
    $migration1 = "ALTER TABLE community_members ADD COLUMN yearly_wood_fee DECIMAL(10, 2) DEFAULT 0";
    
    if ($conn->query($migration1) === TRUE) {
        echo "✓ Successfully added yearly_wood_fee column to community_members table\n";
    } else {
        echo "✗ Error: " . $conn->error . "\n";
    }
} else {
    echo "✓ Column yearly_wood_fee already exists in community_members table\n";
}

$conn->close();
echo "\nMigration complete!\n";
?>
