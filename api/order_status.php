<?php
/**
 * API: Get Order Status from Provider
 * جلب حالة الطلب من المزود
 */

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/src/Utils/db.php';
require_once BASE_PATH . '/src/Utils/auth.php';
require_once BASE_PATH . '/src/API/PeakerrClient.php';

header('Content-Type: application/json; charset=utf-8');

// Check authentication
Auth::startSession();
$user = Auth::currentUser();

if (!$user) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'غير مصرح'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Get order ID
$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if (!$orderId) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'معرف الطلب مطلوب'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Validate input
    if (!is_numeric($orderId) || $orderId <= 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'معرف الطلب غير صحيح'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Get order from database
    $order = Database::fetchOne(
        "SELECT * FROM orders WHERE id = ? AND user_id = ?",
        [$orderId, $user['id']]
    );

    if (!$order) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'الطلب غير موجود أو غير مصرح لك بالوصول إليه'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Check if external_order_id exists
    if (empty($order['external_order_id'])) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'رقم الطلب الخارجي غير موجود'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Get status from provider with error handling
    $peakerr = new PeakerrClient();
    $providerStatus = $peakerr->getOrderStatus($order['external_order_id']);

    if ($providerStatus === false) {
        // Provider returned false (likely network/API error)
        echo json_encode([
            'success' => true,
            'data' => [
                'order_id' => $orderId,
                'external_order_id' => $order['external_order_id'],
                'status' => $order['status'],
                'status_text' => $statusTranslations[$order['status']] ?? $order['status'],
                'quantity' => (int)$order['quantity'],
                'completed' => (int)($order['quantity'] - ($order['remains'] ?? $order['quantity'])),
                'remains' => (int)($order['remains'] ?? $order['quantity']),
                'percentage' => $order['quantity'] > 0 ? min(100, round(((int)$order['quantity'] - (int)($order['remains'] ?? $order['quantity'])) / (int)$order['quantity'] * 100, 2)) : 0,
                'start_count' => (int)($order['start_count'] ?? 0),
                'charge' => (float)($order['charge'] ?? 0),
                'currency' => 'USD',
                'link' => $order['link'],
                'provider_error' => 'فشل في الاتصال بالمزود - تم عرض البيانات المحفوظة'
            ],
            'provider_raw' => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!$providerStatus) {
        // Provider returned empty/null response
        echo json_encode([
            'success' => true,
            'data' => [
                'order_id' => $orderId,
                'external_order_id' => $order['external_order_id'],
                'status' => $order['status'],
                'status_text' => $statusTranslations[$order['status']] ?? $order['status'],
                'quantity' => (int)$order['quantity'],
                'completed' => (int)($order['quantity'] - ($order['remains'] ?? $order['quantity'])),
                'remains' => (int)($order['remains'] ?? $order['quantity']),
                'percentage' => $order['quantity'] > 0 ? min(100, round(((int)$order['quantity'] - (int)($order['remains'] ?? $order['quantity'])) / (int)$order['quantity'] * 100, 2)) : 0,
                'start_count' => (int)($order['start_count'] ?? 0),
                'charge' => (float)($order['charge'] ?? 0),
                'currency' => 'USD',
                'link' => $order['link'],
                'provider_error' => 'استجابة فارغة من المزود - تم عرض البيانات المحفوظة'
            ],
            'provider_raw' => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Extract provider metrics
    $newStatus = $providerStatus['status'] ?? $order['status'];
    $startCount = isset($providerStatus['start_count']) ? (int)$providerStatus['start_count'] : ($order['start_count'] ?? 0);
    $remains = isset($providerStatus['remains']) ? (int)$providerStatus['remains'] : ($order['remains'] ?? $order['quantity']);
    $charge = isset($providerStatus['charge']) ? (float)$providerStatus['charge'] : ($order['charge'] ?? 0);
    $currency = $providerStatus['currency'] ?? 'USD';
    
    // Additional metrics from provider
    $reach = isset($providerStatus['reach']) ? (int)$providerStatus['reach'] : null;
    $impressions = isset($providerStatus['impressions']) ? (int)$providerStatus['impressions'] : null;
    $link = $providerStatus['link'] ?? $order['link'];
    
    // Check if we need to add new columns to orders table
    $columnsQuery = Database::fetchAll("SHOW COLUMNS FROM orders LIKE 'charge'");
    $hasChargeColumn = count($columnsQuery) > 0;
    
    if ($hasChargeColumn) {
        Database::query(
            "UPDATE orders SET 
                status = ?,
                start_count = ?,
                remains = ?,
                charge = ?,
                updated_at = NOW()
            WHERE id = ?",
            [$newStatus, $startCount, $remains, $charge, $orderId]
        );
    } else {
        Database::query(
            "UPDATE orders SET 
                status = ?,
                start_count = ?,
                remains = ?,
                updated_at = NOW()
            WHERE id = ?",
            [$newStatus, $startCount, $remains, $orderId]
        );
    }
    
    // Calculate progress
    $quantity = (int)$order['quantity'];
    $completed = max(0, $quantity - $remains);
    $percentage = $quantity > 0 ? round(($completed / $quantity) * 100, 2) : 0;
    
    // Status translation for Arabic
    $statusTranslations = [
        'pending' => 'معلق',
        'processing' => 'قيد المعالجة',
        'completed' => 'مكتمل',
        'partial' => 'مكتمل جزئياً',
        'cancelled' => 'ملغي',
        'failed' => 'فشل'
    ];

    // Build enhanced response
    $responseData = [
        'order_id' => $orderId,
        'external_order_id' => $order['external_order_id'],
        'status' => $newStatus,
        'status_text' => $statusTranslations[$newStatus] ?? $newStatus,
        'quantity' => $quantity,
        'completed' => $completed,
        'remains' => $remains,
        'percentage' => $percentage,
        'start_count' => $startCount,
        'charge' => $charge,
        'currency' => $currency,
        'link' => $link
    ];
    
    // Add optional metrics if available
    if ($reach !== null) $responseData['reach'] = $reach;
    if ($impressions !== null) $responseData['impressions'] = $impressions;
    if (isset($providerStatus['created_at'])) $responseData['created_at'] = $providerStatus['created_at'];
    
    // Success response
    echo json_encode([
        'success' => true,
        'data' => $responseData,
        'provider_raw' => $providerStatus // For debugging
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Order status API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'حدث خطأ: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
