<?php
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // جلب جميع عناصر المنيو
    $category = isset($_GET['category']) ? $_GET['category'] : '';
    
    if ($category && $category !== 'all') {
        $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE category = ? AND available = TRUE ORDER BY id");
        $stmt->execute([$category]);
    } else {
        $stmt = $pdo->query("SELECT * FROM menu_items WHERE available = TRUE ORDER BY id");
    }
    
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'items' => $items]);
    
} elseif ($method === 'POST') {
    // إضافة عنصر جديد للمنيو (للأدمن)
    $data = json_decode(file_get_contents('php://input'), true);
    
    $name = $data['name'];
    $category = $data['category'];
    $price = $data['price'];
    $description = $data['description'];
    $image = isset($data['image']) ? $data['image'] : 'offer1.png';
    
    $stmt = $pdo->prepare("INSERT INTO menu_items (name, category, price, description, image) VALUES (?, ?, ?, ?, ?)");
    if ($stmt->execute([$name, $category, $price, $description, $image])) {
        echo json_encode(['success' => true, 'message' => 'Item added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add item']);
    }
    
} elseif ($method === 'PUT') {
    // تعديل عنصر في المنيو (للأدمن)
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = $data['id'];
    $name = $data['name'];
    $category = $data['category'];
    $price = $data['price'];
    $description = $data['description'];
    
    $stmt = $pdo->prepare("UPDATE menu_items SET name = ?, category = ?, price = ?, description = ? WHERE id = ?");
    if ($stmt->execute([$name, $category, $price, $description, $id])) {
        echo json_encode(['success' => true, 'message' => 'Item updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update item']);
    }
    
} elseif ($method === 'DELETE') {
    // حذف عنصر من المنيو (للأدمن)
    $id = isset($_GET['id']) ? $_GET['id'] : 0;
    
    $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
    if ($stmt->execute([$id])) {
        echo json_encode(['success' => true, 'message' => 'Item deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete item']);
    }
}
?>