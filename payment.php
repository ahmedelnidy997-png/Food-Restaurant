<?php
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($method === 'POST' && $action === 'process') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $userId = $data['user_id'];
    $total = floatval($data['total']);
    $address = $data['address'];
    $phone = $data['phone'];
    $notes = isset($data['notes']) ? $data['notes'] : '';
    $paymentMethod = $data['payment_method'];
    $items = $data['items'];
    
    try {
        $pdo->beginTransaction();
        
        $balance = 0;
        $newBalance = 0;
        
        // التحقق من رصيد المحفظة إذا كان الدفع بالمحفظة
        if ($paymentMethod === 'wallet') {
            $stmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (!$user) {
                throw new Exception('User not found');
            }
            
            $balance = floatval($user['wallet_balance']);
            
            // إذا كان الرصيد غير كافٍ
            if ($balance < $total) {
                $pdo->rollBack();
                echo json_encode([
                    'success' => false, 
                    'message' => 'Insufficient wallet balance. Your balance: $' . number_format($balance, 2) . ', Order total: $' . number_format($total, 2)
                ]);
                exit();
            }
            
            // خصم المبلغ من المحفظة
            $newBalance = $balance - $total;
            $stmt = $pdo->prepare("UPDATE users SET wallet_balance = ? WHERE id = ?");
            $stmt->execute([$newBalance, $userId]);
        }
        
        // إنشاء رقم معاملة فريد
        $transactionId = 'TXN_' . time() . '_' . rand(1000, 9999);
        
        // تحديد حالة الدفع حسب طريقة الدفع
        if ($paymentMethod === 'cash') {
            $paymentStatus = 'pending'; // الدفع عند الاستلام
            $paidAmount = 0;
        } else {
            $paymentStatus = 'paid'; // مدفوع (محفظة أو بطاقة)
            $paidAmount = $total;
        }
        
        // إنشاء الطلب
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, total, address, phone, payment_method, payment_status, transaction_id, paid_amount, notes, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Preparing')
        ");
        $stmt->execute([
            $userId, 
            $total, 
            $address, 
            $phone, 
            $paymentMethod, 
            $paymentStatus, 
            $transactionId,
            $paidAmount,
            $notes
        ]);
        
        $orderId = $pdo->lastInsertId();
        
        // إضافة عناصر الطلب
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, item_name, quantity, price) VALUES (?, ?, ?, ?)");
        foreach ($items as $item) {
            $stmt->execute([$orderId, $item['name'], $item['quantity'], $item['price']]);
        }
        
        // تسجيل المعاملة في المحفظة إذا كان الدفع بالمحفظة
        if ($paymentMethod === 'wallet') {
            $stmt = $pdo->prepare("
                INSERT INTO wallet_transactions (user_id, order_id, amount, type, description, balance_before, balance_after) 
                VALUES (?, ?, ?, 'debit', ?, ?, ?)
            ");
            $stmt->execute([
                $userId, 
                $orderId, 
                $total, 
                'Payment for Order #' . $orderId,
                $balance,
                $newBalance
            ]);
        }
        
        $pdo->commit();
        
        // تجهيز الاستجابة
        $response = [
            'success' => true,
            'order_id' => $orderId,
            'transaction' => [
                'id' => $transactionId,
                'amount' => number_format($total, 2),
                'payment_method' => $paymentMethod,
                'status' => $paymentStatus
            ],
            'message' => 'Order placed successfully! Order #' . $orderId
        ];
        
        // إضافة الرصيد الجديد إذا كان الدفع بالمحفظة
        if ($paymentMethod === 'wallet') {
            $response['new_balance'] = number_format($newBalance, 2);
            $response['transaction']['balance_before'] = number_format($balance, 2);
            $response['transaction']['balance_after'] = number_format($newBalance, 2);
        }
        
        // رسالة خاصة للدفع عند الاستلام
        if ($paymentMethod === 'cash') {
            $response['message'] = 'Order placed successfully! Pay $' . number_format($total, 2) . ' on delivery.';
        }
        
        echo json_encode($response);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false, 
            'message' => 'Payment failed: ' . $e->getMessage()
        ]);
    }
    
} elseif ($method === 'GET' && $action === 'balance') {
    // الحصول على رصيد المحفظة
    $userId = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
    
    if ($userId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        exit();
    }
    
    $stmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if ($user) {
        $balance = isset($user['wallet_balance']) ? floatval($user['wallet_balance']) : 0;
        
        // إذا كان الرصيد NULL، حدثه إلى 100
        if ($user['wallet_balance'] === null) {
            $stmt = $pdo->prepare("UPDATE users SET wallet_balance = 100.00 WHERE id = ?");
            $stmt->execute([$userId]);
            $balance = 100.00;
        }
        
        echo json_encode([
            'success' => true,
            'balance' => $balance
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'User not found'
        ]);
    }
    
} elseif ($method === 'GET' && $action === 'transactions') {
    // الحصول على سجل المعاملات
    $userId = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
    
    $stmt = $pdo->prepare("
        SELECT * FROM wallet_transactions 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 50
    ");
    $stmt->execute([$userId]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'transactions' => $transactions
    ]);
    
} elseif ($method === 'POST' && $action === 'add_balance') {
    // إضافة رصيد للمحفظة (للاختبار)
    $data = json_decode(file_get_contents('php://input'), true);
    $userId = $data['user_id'];
    $amount = floatval($data['amount']);
    
    try {
        $pdo->beginTransaction();
        
        // الحصول على الرصيد الحالي
        $stmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('User not found');
        }
        
        $oldBalance = floatval($user['wallet_balance']);
        $newBalance = $oldBalance + $amount;
        
        // تحديث الرصيد
        $stmt = $pdo->prepare("UPDATE users SET wallet_balance = ? WHERE id = ?");
        $stmt->execute([$newBalance, $userId]);
        
        // تسجيل المعاملة
        $stmt = $pdo->prepare("
            INSERT INTO wallet_transactions (user_id, amount, type, description, balance_before, balance_after) 
            VALUES (?, ?, 'credit', 'Balance Added', ?, ?)
        ");
        $stmt->execute([$userId, $amount, $oldBalance, $newBalance]);
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'new_balance' => $newBalance,
            'message' => 'Balance added successfully'
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request'
    ]);
}
?>