<?php
include '../backend/config.php';

try {
    // Check if column already exists
    $result = $conn->query("SHOW COLUMNS FROM donations LIKE 'yearly_wood_consumption'");
    
    if ($result->num_rows == 0) {
        // Column doesn't exist, add it
        $sql = "ALTER TABLE donations ADD COLUMN yearly_wood_consumption DECIMAL(10, 2) DEFAULT NULL AFTER amount";
        
        if ($conn->query($sql)) {
            echo "Success! Column 'yearly_wood_consumption' added to donations table";
        } else {
            echo "Error adding column: " . $conn->error;
        }
    } else {
        echo "Column 'yearly_wood_consumption' already exists";
    }
    
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage();
}

$conn->close();
?>
