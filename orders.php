<?php
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($method === 'POST' && $action === 'create') {
    // إنشاء طلب جديد
    $data = json_decode(file_get_contents('php://input'), true);
    
    $userId = $data['user_id'];
    $total = $data['total'];
    $address = $data['address'];
    $phone = $data['phone'];
    $paymentMethod = $data['payment_method'];
    $notes = isset($data['notes']) ? $data['notes'] : '';
    $items = $data['items'];
    
    try {
        $pdo->beginTransaction();
        
        // إضافة الطلب
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total, address, phone, payment_method, notes) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $total, $address, $phone, $paymentMethod, $notes]);
        $orderId = $pdo->lastInsertId();
        
        // إضافة عناصر الطلب
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, item_name, quantity, price) VALUES (?, ?, ?, ?)");
        foreach ($items as $item) {
            $stmt->execute([$orderId, $item['name'], $item['quantity'], $item['price']]);
        }
        
        $pdo->commit();
        echo json_encode(['success' => true, 'order_id' => $orderId, 'message' => 'Order placed successfully']);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Order failed: ' . $e->getMessage()]);
    }
    
} elseif ($method === 'GET' && $action === 'user') {
    // جلب طلبات مستخدم معين
    $userId = $_GET['user_id'];
    
    $stmt = $pdo->prepare("SELECT o.*, 
                           (SELECT GROUP_CONCAT(CONCAT(oi.item_name, ' x', oi.quantity) SEPARATOR ', ') 
                            FROM order_items oi WHERE oi.order_id = o.id) as items_list
                           FROM orders o 
                           WHERE o.user_id = ? 
                           ORDER BY o.created_at DESC");
    $stmt->execute([$userId]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // جلب تفاصيل كل طلب
    foreach ($orders as &$order) {
        $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt->execute([$order['id']]);
        $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo json_encode(['success' => true, 'orders' => $orders]);
    
} elseif ($method === 'GET' && $action === 'all') {
    // جلب جميع الطلبات (للأدمن)
    $stmt = $pdo->query("SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone 
                         FROM orders o 
                         JOIN users u ON o.user_id = u.id 
                         ORDER BY o.created_at DESC");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // جلب تفاصيل كل طلب
    foreach ($orders as &$order) {
        $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt->execute([$order['id']]);
        $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo json_encode(['success' => true, 'orders' => $orders]);
    
} elseif ($method === 'PUT' && $action === 'status') {
    // تحديث حالة الطلب
    $data = json_decode(file_get_contents('php://input'), true);
    $orderId = $data['order_id'];
    $status = $data['status'];
    
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $orderId])) {
        echo json_encode(['success' => true, 'message' => 'Order status updated']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed']);
    }
    
} elseif ($method === 'GET' && $action === 'single') {
    // جلب طلب واحد بالتفاصيل
    $orderId = $_GET['order_id'];
    
    $stmt = $pdo->prepare("SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone 
                           FROM orders o 
                           JOIN users u ON o.user_id = u.id 
                           WHERE o.id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($order) {
        $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt->execute([$orderId]);
        $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'order' => $order]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
    }
}
?>