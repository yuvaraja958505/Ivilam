<?php
include('../../config/config.inc.php');

header('Content-Type: application/json');

// Get the phone number from query parameter
$phone = $_GET['phone'] ?? '';

if (empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Phone number is required']);
    exit;
}

try {
    // Prepare and execute query to find the most recent customer with this phone number
    $stmt = $db->prepare("SELECT customer_name FROM incomeexpense 
                         WHERE customer_phone = ? 
                         ORDER BY id DESC 
                         LIMIT 1");
    $stmt->execute([$phone]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result && !empty($result['customer_name'])) {
        // Return success with customer name
        echo json_encode([
            'success' => true, 
            'customer_name' => $result['customer_name']
        ]);
    } else {
        // No customer found with this phone
        echo json_encode([
            'success' => false, 
            'message' => 'No customer found with this phone number'
        ]);
    }
} catch (PDOException $e) {
    // Database error
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}