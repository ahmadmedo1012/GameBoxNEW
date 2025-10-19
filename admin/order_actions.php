<?php
/**
 * API لإجراءات الطلبات (إلغاء، تكرار)
 */
require_once '../config/config.php';
require_once '../src/Utils/auth.php';
require_once '../src/Utils/db.php';

Auth::startSession();

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طريقة غير مسموحة']);
    exit;
}

$action = $_POST['action'] ?? '';
$orderId = (int)($_POST['order_id'] ?? 0);

if (!$orderId) {
    echo json_encode(['success' => false, 'message' => 'معرف الطلب مطلوب']);
    exit;
}

try {
    // جلب بيانات الطلب
    $order = Database::fetchOne(
        "SELECT * FROM orders WHERE id = ?",
        [$orderId]
    );
    
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'الطلب غير موجود']);
        exit;
    }
    
    if ($action === 'cancel') {
        // إلغاء الطلب
        Database::query(
            "UPDATE orders SET status = 'cancelled' WHERE id = ?",
            [$orderId]
        );
        
        // إرجاع المبلغ للمحفظة إذا كان الطلب معلق أو قيد المعالجة
        if (in_array($order['status'], ['pending', 'processing']) && $order['user_id']) {
            Database::query(
                "UPDATE wallets SET balance = balance + ? WHERE user_id = ?",
                [$order['price_lyd'], $order['user_id']]
            );
            
            // تسجيل المعاملة
            Database::query(
                "INSERT INTO wallet_transactions (user_id, type, amount, status) 
                 VALUES (?, 'refund', ?, 'approved')",
                [
                    $order['user_id'],
                    $order['price_lyd']
                ]
            );
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'تم إلغاء الطلب بنجاح'
        ]);
        
    } elseif ($action === 'duplicate') {
        // تكرار الطلب
        Database::query(
            "INSERT INTO orders (user_id, service_id, quantity, link, username, status, price_lyd, notes, provider)
             VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, ?)",
            [
                $order['user_id'],
                $order['service_id'],
                $order['quantity'],
                $order['link'],
                $order['username'],
                $order['price_lyd'],
                'نسخة من الطلب #' . $orderId,
                $order['provider']
            ]
        );
        
        $newOrderId = Database::lastInsertId();
        
        // خصم المبلغ من المحفظة
        if ($order['user_id']) {
            Database::query(
                "UPDATE wallets SET balance = balance - ? WHERE user_id = ?",
                [$order['price_lyd'], $order['user_id']]
            );
            
            // تسجيل المعاملة
            Database::query(
                "INSERT INTO wallet_transactions (user_id, type, amount, status) 
                 VALUES (?, 'deduct', ?, 'approved')",
                [
                    $order['user_id'],
                    $order['price_lyd']
                ]
            );
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'تم تكرار الطلب بنجاح',
            'new_order_id' => $newOrderId
        ]);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'إجراء غير معروف']);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'حدث خطأ: ' . $e->getMessage()
    ]);
}
