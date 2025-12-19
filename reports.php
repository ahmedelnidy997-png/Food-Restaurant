<?php
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($method === 'GET' && $action === 'payment_stats') {
    // إحصائيات وسائل الدفع
    $stmt = $pdo->query("
        SELECT 
            payment_method,
            COUNT(*) as total_orders,
            SUM(total) as total_revenue,
            AVG(total) as avg_order_value
        FROM orders 
        GROUP BY payment_method
    ");
    $paymentStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $paymentStats]);
    
} elseif ($method === 'GET' && $action === 'sales_report') {
    // تقرير المبيعات حسب الفترة
    $period = isset($_GET['period']) ? $_GET['period'] : 'daily';
    $startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
    $endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
    
    if ($period === 'daily') {
        $startDate = date('Y-m-d');
        $endDate = date('Y-m-d');
    } elseif ($period === 'weekly') {
        $startDate = date('Y-m-d', strtotime('-7 days'));
        $endDate = date('Y-m-d');
    } elseif ($period === 'monthly') {
        $startDate = date('Y-m-d', strtotime('-30 days'));
        $endDate = date('Y-m-d');
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as total_orders,
            SUM(total) as total_sales,
            AVG(total) as avg_order_value
        FROM orders 
        WHERE DATE(created_at) BETWEEN ? AND ?
        GROUP BY DATE(created_at)
        ORDER BY date DESC
    ");
    $stmt->execute([$startDate, $endDate]);
    $salesData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // إجمالي الإحصائيات
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_orders,
            SUM(total) as total_revenue,
            AVG(total) as avg_order_value,
            MIN(total) as min_order,
            MAX(total) as max_order
        FROM orders 
        WHERE DATE(created_at) BETWEEN ? AND ?
    ");
    $stmt->execute([$startDate, $endDate]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true, 
        'period' => $period,
        'start_date' => $startDate,
        'end_date' => $endDate,
        'daily_data' => $salesData,
        'summary' => $summary
    ]);
    
} elseif ($method === 'GET' && $action === 'top_items') {
    // أكثر المنتجات مبيعاً
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
    
    $stmt = $pdo->prepare("
        SELECT 
            item_name,
            SUM(quantity) as total_quantity,
            SUM(price * quantity) as total_revenue,
            COUNT(DISTINCT order_id) as order_count
        FROM order_items
        GROUP BY item_name
        ORDER BY total_quantity DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    $topItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $topItems]);
    
} elseif ($method === 'GET' && $action === 'customer_stats') {
    // إحصائيات العملاء
    $stmt = $pdo->query("
        SELECT 
            u.id,
            u.name,
            u.email,
            COUNT(o.id) as total_orders,
            SUM(o.total) as total_spent,
            MAX(o.created_at) as last_order_date
        FROM users u
        LEFT JOIN orders o ON u.id = o.user_id
        WHERE u.role = 'customer'
        GROUP BY u.id, u.name, u.email
        ORDER BY total_spent DESC
        LIMIT 20
    ");
    $customerStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $customerStats]);
    
} elseif ($method === 'GET' && $action === 'order_status_report') {
    // تقرير حالات الطلبات
    $stmt = $pdo->query("
        SELECT 
            status,
            COUNT(*) as count,
            SUM(total) as total_value,
            AVG(total) as avg_value
        FROM orders
        GROUP BY status
    ");
    $statusReport = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $statusReport]);
    
} elseif ($method === 'GET' && $action === 'hourly_sales') {
    // مبيعات حسب الساعة (لمعرفة أوقات الذروة)
    $date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
    
    $stmt = $pdo->prepare("
        SELECT 
            HOUR(created_at) as hour,
            COUNT(*) as order_count,
            SUM(total) as sales
        FROM orders
        WHERE DATE(created_at) = ?
        GROUP BY HOUR(created_at)
        ORDER BY hour
    ");
    $stmt->execute([$date]);
    $hourlyData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'date' => $date, 'data' => $hourlyData]);
    
} elseif ($method === 'GET' && $action === 'category_report') {
    // تقرير حسب الفئات
    $stmt = $pdo->query("
        SELECT 
            mi.category,
            COUNT(DISTINCT oi.order_id) as order_count,
            SUM(oi.quantity) as items_sold,
            SUM(oi.price * oi.quantity) as revenue
        FROM order_items oi
        JOIN menu_items mi ON oi.item_name = mi.name
        GROUP BY mi.category
        ORDER BY revenue DESC
    ");
    $categoryReport = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $categoryReport]);
    
} elseif ($method === 'GET' && $action === 'revenue_comparison') {
    // مقارنة الإيرادات (هذا الشهر vs الشهر الماضي)
    $currentMonth = date('Y-m');
    $lastMonth = date('Y-m', strtotime('-1 month'));
    
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            COUNT(*) as orders,
            SUM(total) as revenue
        FROM orders
        WHERE DATE_FORMAT(created_at, '%Y-%m') IN (?, ?)
        GROUP BY month
    ");
    $stmt->execute([$currentMonth, $lastMonth]);
    $comparison = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $comparison]);
    
} elseif ($method === 'GET' && $action === 'export_csv') {
    // تصدير التقرير كـ CSV
    $startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
    $endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
    
    $stmt = $pdo->prepare("
        SELECT 
            o.id,
            o.created_at as date,
            u.name as customer,
            o.total,
            o.payment_method,
            o.status
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE DATE(o.created_at) BETWEEN ? AND ?
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$startDate, $endDate]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=sales_report_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // CSV Headers
    fputcsv($output, ['Order ID', 'Date', 'Customer', 'Total', 'Payment Method', 'Status']);
    
    // CSV Data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
    
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>