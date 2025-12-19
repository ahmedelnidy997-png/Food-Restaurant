<?php
require_once 'config.php';

$orderId = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

// جلب بيانات الطلب
$stmt = $pdo->prepare("
    SELECT o.*, u.name as customer_name, u.email, u.phone as customer_phone 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    die('Order not found');
}

// جلب عناصر الطلب
$stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Receipt #<?php echo $orderId; ?></title>
    <style>
        @media print {
            .no-print { display: none; }
        }
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .receipt {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            margin: 0;
            color: #333;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .order-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        .info-block h3 {
            margin: 0 0 10px 0;
            color: #333;
            font-size: 14px;
            text-transform: uppercase;
        }
        .info-block p {
            margin: 5px 0;
            color: #666;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            border-bottom: 2px solid #333;
        }
        table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        .total-row {
            font-weight: bold;
            font-size: 18px;
            background: #f8f9fa;
        }
        .payment-info {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .payment-info.pending {
            background: #fff3cd;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            color: #666;
            font-size: 14px;
        }
        .print-btn {
            background: #2ecc71;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            margin: 20px 0;
        }
        .print-btn:hover {
            background: #27ae60;
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: center;">
        <button class="print-btn" onclick="window.print()">
            <i class="fas fa-print"></i> Print Receipt
        </button>
    </div>

    <div class="receipt">
        <div class="header">
            <h1>🍽️ FOOD LOVER RESTAURANT</h1>
            <p>123 Main Street, City, Country</p>
            <p>Phone: (123) 456-7890 | Email: info@foodlover.com</p>
        </div>

        <div class="order-info">
            <div class="info-block">
                <h3>Order Information</h3>
                <p><strong>Order ID:</strong> #<?php echo $order['id']; ?></p>
                <p><strong>Date:</strong> <?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></p>
                <p><strong>Status:</strong> <?php echo ucfirst($order['status']); ?></p>
                <p><strong>Transaction ID:</strong> <?php echo $order['transaction_id']; ?></p>
            </div>

            <div class="info-block">
                <h3>Customer Information</h3>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
            </div>
        </div>

        <div class="info-block">
            <h3>Delivery Address</h3>
            <p><?php echo htmlspecialchars($order['address']); ?></p>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                    <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="3" style="text-align: right;">TOTAL:</td>
                    <td>$<?php echo number_format($order['total'], 2); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="payment-info <?php echo $order['payment_status'] === 'pending' ? 'pending' : ''; ?>">
            <h3 style="margin: 0 0 10px 0;">Payment Information</h3>
            <p><strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method']); ?></p>
            <p><strong>Payment Status:</strong> <?php echo ucfirst($order['payment_status']); ?></p>
            <p><strong>Amount Paid:</strong> $<?php echo number_format($order['paid_amount'], 2); ?></p>
            <?php if ($order['payment_status'] === 'pending'): ?>
                <p><strong>Amount Due:</strong> $<?php echo number_format($order['total'], 2); ?></p>
            <?php endif; ?>
        </div>

        <?php if ($order['notes']): ?>
        <div class="info-block">
            <h3>Order Notes</h3>
            <p><?php echo htmlspecialchars($order['notes']); ?></p>
        </div>
        <?php endif; ?>

        <div class="footer">
            <p>Thank you for your order!</p>
            <p>For any questions, please contact us at support@foodlover.com</p>
            <p style="margin-top: 20px; font-style: italic;">This is a computer-generated receipt and does not require a signature.</p>
        </div>
    </div>

    <div class="no-print" style="text-align: center; margin-top: 20px;">
        <button class="print-btn" onclick="window.close()" style="background: #e74c3c;">
            Close Window
        </button>
    </div>
</body>
</html>