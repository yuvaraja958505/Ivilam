<?php
include '../config/config.inc.php';

if (isset($_GET['username'])) {
    $username = $_GET['username'];
    try {
        $stmt = $db->prepare("SELECT terms_accepted FROM users WHERE val1 = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            echo json_encode(['success' => true, 'accepted' => (int)$user['terms_accepted']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'User not found']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No username provided']);
}
?>
