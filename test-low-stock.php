<?php
// test-low-stock.php - Test script to check low stock materials
require_once './config/bootstrap.php';

$database = new Database();
$db = $database->getConnection();

// Check materials with stock below minimum
$query = "
    SELECT 
        material_id, 
        part_code, 
        material_name, 
        current_stock, 
        min_stock, 
        max_stock 
    FROM materials 
    WHERE status = 'active' 
    ORDER BY current_stock/min_stock ASC
    LIMIT 20
";

$stmt = $db->prepare($query);
$stmt->execute();
$materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "=== Materials in Database ===\n";
echo "Total Materials: " . count($materials) . "\n\n";

foreach ($materials as $m) {
    $status = "OK";
    if ($m['current_stock'] <= $m['min_stock']) {
        $status = "⚠️ LOW STOCK";
    }
    
    echo "ID: {$m['material_id']} | Code: {$m['part_code']} | Name: {$m['material_name']}\n";
    echo "  Stock: {$m['current_stock']} (Min: {$m['min_stock']}, Max: {$m['max_stock']}) - {$status}\n";
    echo "---\n";
}

// Check existing alerts
echo "\n=== Existing Low Stock Alerts ===\n";
try {
    $alertQuery = "SELECT * FROM low_stock_alerts ORDER BY created_at DESC LIMIT 10";
    $alertStmt = $db->prepare($alertQuery);
    $alertStmt->execute();
    $alerts = $alertStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Total Alerts: " . count($alerts) . "\n";
    foreach ($alerts as $alert) {
        echo "Alert ID: {$alert['alert_id']} | Material ID: {$alert['material_id']} | Status: {$alert['status']}\n";
    }
} catch (Exception $e) {
    echo "Table not found or error: " . $e->getMessage() . "\n";
}
?>
