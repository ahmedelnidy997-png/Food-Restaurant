<?php
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if ($action === 'login') {
        // تسجيل دخول
        $email = $data['email'];
        $password = $data['password'];
        
        // جرب أولاً بكلمة مرور مشفرة
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND password = MD5(?)");
        $stmt->execute([$email, $password]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // إذا لم يعمل، جرب بدون تشفير (للمستخدمين القدامى)
        if (!$user) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND password = ?");
            $stmt->execute([$email, $password]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        if ($user) {
            // تأكد من وجود رصيد المحفظة
            if (!isset($user['wallet_balance']) || $user['wallet_balance'] === null) {
                $stmt = $pdo->prepare("UPDATE users SET wallet_balance = 100.00 WHERE id = ?");
                $stmt->execute([$user['id']]);
                $user['wallet_balance'] = 100.00;
            }
            
            unset($user['password']); // لا ترسل كلمة المرور للعميل
            echo json_encode(['success' => true, 'user' => $user]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
        }
        
    } elseif ($action === 'register') {
        // تسجيل مستخدم جديد
        $name = $data['name'];
        $email = $data['email'];
        $password = $data['password'];
        $phone = $data['phone'];
        
        // التحقق من وجود البريد مسبقاً
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email already exists']);
        } else {
            // إضافة رصيد افتراضي 100 دولار للمستخدمين الجدد
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, wallet_balance) VALUES (?, ?, MD5(?), ?, 100.00)");
            if ($stmt->execute([$name, $email, $password, $phone])) {
                $userId = $pdo->lastInsertId();
                echo json_encode([
                    'success' => true, 
                    'user' => [
                        'id' => $userId,
                        'name' => $name,
                        'email' => $email,
                        'phone' => $phone,
                        'role' => 'customer',
                        'wallet_balance' => 100.00
                    ]
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Registration failed']);
            }
        }
    }
}
?>