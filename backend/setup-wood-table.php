<?php
// This script creates the wood_contributions table
// Run this once to set up the table

include 'config.php';

$sql = "CREATE TABLE IF NOT EXISTS wood_contributions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    volunteer_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL CHECK (amount > 0),
    year INT NOT NULL,
    payment_date DATE NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (volunteer_id) REFERENCES community_members(id) ON DELETE CASCADE,
    INDEX idx_volunteer_id (volunteer_id),
    INDEX idx_year (year),
    INDEX idx_payment_date (payment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

try {
    if ($conn->query($sql) === TRUE) {
        echo "<h2 style='color: green;'>✅ Success!</h2>";
        echo "<p>The <strong>wood_contributions</strong> table has been created successfully.</p>";
        echo "<p><strong>Next Steps:</strong></p>";
        echo "<ol>";
        echo "<li>Go to <strong>Donations → Wood Contribution</strong> tab</li>";
        echo "<li>You should see the wood contribution form and history</li>";
        echo "<li>Add your first wood contribution payment</li>";
        echo "</ol>";
        echo "<p><a href='../frontend/donations.php?tab=wood' style='padding: 10px 20px; background: #2196F3; color: white; text-decoration: none; border-radius: 4px; display: inline-block;'>Go to Wood Contributions →</a></p>";
    } else {
        echo "<h2 style='color: red;'>❌ Error</h2>";
        echo "<p>Error creating table: " . $conn->error . "</p>";
    }
} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ Error</h2>";
    echo "<p>Exception: " . $e->getMessage() . "</p>";
}

$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Wood Contributions Table Setup</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        h2 {
            margin-top: 0;
        }
        a {
            margin-top: 20px;
        }
    </style>
</head>
<body>
<div class="container">
    <!-- Content will be above -->
</div>
</body>
</html>
