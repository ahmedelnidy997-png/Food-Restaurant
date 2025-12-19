<?php
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($method === 'POST') {
    // إضافة تقييم
    $data = json_decode(file_get_contents('php://input'), true);
    
    $orderId = $data['order_id'];
    $userId = $data['user_id'];
    $rating = $data['rating'];
    $comment = isset($data['comment']) ? $data['comment'] : '';
    
    // التحقق من عدم وجود تقييم سابق
    $stmt = $pdo->prepare("SELECT id FROM ratings WHERE order_id = ? AND user_id = ?");
    $stmt->execute([$orderId, $userId]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You have already rated this order']);
    } else {
        $stmt = $pdo->prepare("INSERT INTO ratings (order_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$orderId, $userId, $rating, $comment])) {
            echo json_encode(['success' => true, 'message' => 'Rating submitted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Rating failed']);
        }
    }
    
} elseif ($method === 'GET' && $action === 'order') {
    // جلب تقييم لطلب معين
    $orderId = $_GET['order_id'];
    
    $stmt = $pdo->prepare("SELECT r.*, u.name as user_name 
                           FROM ratings r 
                           JOIN users u ON r.user_id = u.id 
                           WHERE r.order_id = ?");
    $stmt->execute([$orderId]);
    $rating = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($rating) {
        echo json_encode(['success' => true, 'rating' => $rating]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No rating found']);
    }
    
} elseif ($method === 'GET' && $action === 'all') {
    // جلب جميع التقييمات (للأدمن)
    $stmt = $pdo->query("SELECT r.*, u.name as user_name, o.id as order_number 
                         FROM ratings r 
                         JOIN users u ON r.user_id = u.id 
                         JOIN orders o ON r.order_id = o.id 
                         ORDER BY r.created_at DESC");
    $ratings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'ratings' => $ratings]);
    
} elseif ($method === 'GET' && $action === 'check') {
    // التحقق من وجود تقييم
    $orderId = $_GET['order_id'];
    $userId = $_GET['user_id'];
    
    $stmt = $pdo->prepare("SELECT id FROM ratings WHERE order_id = ? AND user_id = ?");
    $stmt->execute([$orderId, $userId]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => true, 'rated' => true]);
    } else {
        echo json_encode(['success' => true, 'rated' => false]);
    }
}
?>
```
 