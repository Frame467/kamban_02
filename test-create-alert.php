<?php
// test-create-alert.php - Manually create a test alert
require_once './config/bootstrap.php';

// Check if user is logged in
if (!isLoggedIn()) {
    die('Please login first');
}

$database = new Database();
$db = $database->getConnection();

// Get first active material
$query = "SELECT material_id, part_code, material_name, current_stock, min_stock FROM materials WHERE status = 'active' ORDER BY material_id LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute();
$material = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$material) {
    die('No materials found in database');
}

echo "<h2>Test Low Stock Alert System</h2>";
echo "<p>Material Found: ID={$material['material_id']}, Code={$material['part_code']}, Name={$material['material_name']}</p>";
echo "<p>Current Stock: {$material['current_stock']}, Min Stock: {$material['min_stock']}</p>";

// Check if material is already low stock
if ($material['current_stock'] <= $material['min_stock']) {
    echo "<p style='color: red;'><strong>✓ This material IS already low stock!</strong></p>";
    
    // Check if alert exists
    $alertQuery = "SELECT * FROM low_stock_alerts WHERE material_id = ? AND status IN ('active', 'acknowledged')";
    $alertStmt = $db->prepare($alertQuery);
    $alertStmt->execute([$material['material_id']]);
    $alert = $alertStmt->fetch();
    
    if ($alert) {
        echo "<p style='color: green;'>✓ Alert already exists: Alert ID = {$alert['alert_id']}, Status = {$alert['status']}</p>";
    } else {
        echo "<p style='color: orange;'>⚠ No alert found. Creating one now...</p>";
        
        $createQuery = "INSERT INTO low_stock_alerts (material_id, current_stock, min_stock) VALUES (?, ?, ?)";
        $createStmt = $db->prepare($createQuery);
        $createStmt->execute([$material['material_id'], $material['current_stock'], $material['min_stock']]);
        
        echo "<p style='color: green;'>✓ Alert created successfully!</p>";
    }
} else {
    echo "<p style='color: blue;'>This material is NOT low stock. Let me adjust the stock...</p>";
    
    // Update stock to be below minimum
    $new_stock = intval($material['min_stock'] / 2);
    $updateQuery = "UPDATE materials SET current_stock = ? WHERE material_id = ?";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->execute([$new_stock, $material['material_id']]);
    
    echo "<p>Updated stock to: {$new_stock} (below minimum of {$material['min_stock']})</p>";
    
    // Now create the alert
    $createQuery = "INSERT INTO low_stock_alerts (material_id, current_stock, min_stock, status) VALUES (?, ?, ?, 'active')";
    $createStmt = $db->prepare($createQuery);
    $result = $createStmt->execute([$material['material_id'], $new_stock, $material['min_stock']]);
    
    if ($result) {
        echo "<p style='color: green;'><strong>✓ Alert created successfully!</strong></p>";
    } else {
        echo "<p style='color: red;'>✗ Failed to create alert</p>";
    }
}

echo "<hr>";
echo "<p><a href='./pages/store/low-stock-alerts.php'>View full alerts page</a> | <a href='./pages/store/dashboard.php'>Go to dashboard</a></p>";
?>
