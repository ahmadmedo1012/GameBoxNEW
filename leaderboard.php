<?php
require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/src/Utils/auth.php';
require_once BASE_PATH . '/src/Utils/db.php';

Auth::startSession();

$pageTitle = '🏆 لوحة المتصدرين - مسابقة شهرية';
$pageDescription = 'شاهد أفضل المستخدمين إنفاقاً على منصة GameBox | مسابقة شهرية مع جوائز قيمة للمتصدرين - اشترك الآن واربح';
$pageKeywords = 'لوحة متصدرين, مسابقة شهرية, جوائز, GameBox, متصدرين الشهر, أفضل المستخدمين';
$pageCanonical = APP_URL . '/leaderboard.php';
$ogType = 'website';
$ogImage = APP_URL . '/assets/images/og-leaderboard.jpg';

// Breadcrumb Schema
$breadcrumbSchema = [
    [
        "@type" => "ListItem",
        "position" => 1,
        "name" => "الرئيسية",
        "item" => APP_URL . "/"
    ],
    [
        "@type" => "ListItem",
        "position" => 2,
        "name" => "لوحة المتصدرين",
        "item" => APP_URL . "/leaderboard.php"
    ]
];

// Structured Data for Leaderboard
$structuredData = [
    "@type" => "WebPage",
    "@id" => APP_URL . "/leaderboard.php#webpage",
    "url" => APP_URL . "/leaderboard.php",
    "name" => "لوحة المتصدرين - مسابقة GameBox الشهرية",
    "description" => $pageDescription,
    "inLanguage" => "ar-LY",
    "isPartOf" => [
        "@id" => APP_URL . "/#website"
    ],
    "breadcrumb" => [
        "@id" => APP_URL . "/leaderboard.php#breadcrumb"
    ]
];

// جلب البيانات مباشرة من قاعدة البيانات
$topSpenders = [];
$dbError = null;
$connectionStatus = 'unknown';

try {
    // فحص حالة الاتصال بقاعدة البيانات أولاً
    if (!class_exists('Database')) {
        throw new Exception('فئة قاعدة البيانات غير متوفرة');
    }
    
    // محاولة اختبار الاتصال
    $connectionTest = Database::testConnection();
    if (!$connectionTest['success']) {
        $connectionStatus = 'failed';
        throw new Exception($connectionTest['error'] ?? 'فشل الاتصال بقاعدة البيانات');
    }
    
    $connectionStatus = 'connected';
    $currentMonth = date('Y-m');
    $monthStart = date('Y-m-01 00:00:00');
    $monthEnd = date('Y-m-01 00:00:00', strtotime('+1 month'));
    
    // جلب أكبر المستخدمين إنفاقاً
    $sql = "SELECT 
                wt.user_id,
                u.name as user_name,
                u.phone as user_phone,
                SUM(ABS(wt.amount)) as spent,
                COUNT(wt.id) as transactions_count
            FROM wallet_transactions wt
            JOIN users u ON wt.user_id = u.id
            WHERE wt.type = 'deduct'
                AND wt.status = 'approved'
                AND wt.created_at >= ? 
                AND wt.created_at < ?
            GROUP BY wt.user_id
            ORDER BY spent DESC
            LIMIT 10";
    
    $leaderboardData = Database::fetchAll($sql, [$monthStart, $monthEnd]);
    
    // التحقق من وجود بيانات
    if (!is_array($leaderboardData)) {
        throw new Exception('تنسيق البيانات المستلمة غير صحيح');
    }
    
    // تنسيق البيانات
    foreach ($leaderboardData as $row) {
        // التحقق من صحة البيانات
        if (!isset($row['user_id']) || !is_numeric($row['spent'])) {
            error_log('بيانات مستخدم غير صحيحة: ' . print_r($row, true));
            continue;
        }
        
        $name = $row['user_name'] ?? 'مستخدم';
        $phone = $row['user_phone'] ?? '';
        
        // إخفاء الاسم مع التحقق من الترميز
        try {
            if (strlen($name) > 2) {
                $nameMasked = mb_substr($name, 0, 2, 'UTF-8') . ' م.';
            } else {
                $nameMasked = 'مستخدم';
            }
        } catch (Exception $e) {
            $nameMasked = 'مستخدم';
            error_log('خطأ في معالجة الاسم: ' . $e->getMessage());
        }
        
        // إخفاء رقم الهاتف
        try {
            if (strlen($phone) > 4) {
                $phoneMasked = '***' . substr($phone, -4);
            } else {
                $phoneMasked = '***';
            }
        } catch (Exception $e) {
            $phoneMasked = '***';
            error_log('خطأ في معالجة رقم الهاتف: ' . $e->getMessage());
        }
        
        $topSpenders[] = [
            'user_id' => (int)$row['user_id'],
            'name_masked' => $nameMasked,
            'phone_masked' => $phoneMasked,
            'spent' => (float)$row['spent'],
            'transactions_count' => (int)($row['transactions_count'] ?? 0)
        ];
    }
    
} catch (PDOException $e) {
    $connectionStatus = 'database_error';
    $dbError = 'خطأ في قاعدة البيانات';
    error_log("خطأ PDO في لوحة المتصدرين: " . $e->getMessage());
} catch (mysqli_sql_exception $e) {
    $connectionStatus = 'database_error';
    $dbError = 'خطأ في قاعدة البيانات';
    error_log("خطأ MySQLi في لوحة المتصدرين: " . $e->getMessage());
} catch (Exception $e) {
    $connectionStatus = 'error';
    $dbError = $e->getMessage();
    error_log("خطأ في لوحة المتصدرين: " . $e->getMessage());
} catch (Error $e) {
    $connectionStatus = 'fatal_error';
    $dbError = 'خطأ فادح في النظام';
    error_log("خطأ فادح في لوحة المتصدرين: " . $e->getMessage());
}

require_once BASE_PATH . '/templates/partials/header.php';
?>

<!-- Modern Leaderboard Layout -->
<div class="leaderboard-dashboard">
    <div class="dashboard-container">

        <!-- Leaderboard Header -->
        <div class="leaderboard-header">
            <div class="leaderboard-info">
                <div class="leaderboard-icon">🏆</div>
                <div class="leaderboard-details">
                    <h1 class="leaderboard-title">لوحة المتصدرين</h1>
                    <p class="leaderboard-subtitle">أكبر المستخدمين إنفاقاً هذا الشهر - <?php echo date('F Y'); ?></p>
                </div>
            </div>
            <div class="leaderboard-actions">
                <a href="/catalog.php" class="btn btn-primary btn-lg">
                    <span class="btn-icon">🛒</span>
                    ابدأ الآن
                </a>
                <a href="/account/" class="btn btn-secondary btn-lg">
                    <span class="btn-icon">👤</span>
                    حسابي
                </a>
            </div>
        </div>

        <!-- Prizes Section -->
        <div class="prizes-section">
            <h2 class="prizes-title">🎁 الجوائز الشهرية</h2>
            <div class="prizes-grid">
                <div class="prize-card prize-gold">
                    <div class="prize-rank">🥇</div>
                    <div class="prize-details">
                        <div class="prize-name">المركز الأول</div>
                        <div class="prize-amount">40 د.ل</div>
                    </div>
                </div>
                <div class="prize-card prize-silver">
                    <div class="prize-rank">🥈</div>
                    <div class="prize-details">
                        <div class="prize-name">المركز الثاني</div>
                        <div class="prize-amount">25 د.ل</div>
                    </div>
                </div>
                <div class="prize-card prize-bronze">
                    <div class="prize-rank">🥉</div>
                    <div class="prize-details">
                        <div class="prize-name">المركز الثالث</div>
                        <div class="prize-amount">10 د.ل</div>
                    </div>
                </div>
                <div class="prize-card prize-other">
                    <div class="prize-rank">🏅</div>
                    <div class="prize-details">
                        <div class="prize-name">المراكز 4-7</div>
                        <div class="prize-amount">1 د.ل</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="leaderboard-content">

            <!-- Leaderboard Table -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">جدول المتصدرين</h2>
                    <div class="card-subtitle">أفضل <?php echo count($topSpenders); ?> مستخدمين إنفاقاً</div>
                </div>
                <div class="card-content">
                    <?php if (!empty($topSpenders)): ?>
                    <div class="leaderboard-table">
                        <?php foreach ($topSpenders as $index => $spender): ?>
                        <div class="leaderboard-row <?php echo $index < 3 ? 'top-three' : ''; ?>">
                            <div class="leaderboard-rank">
                                <?php if ($index === 0): ?>
                                    🥇
                                <?php elseif ($index === 1): ?>
                                    🥈
                                <?php elseif ($index === 2): ?>
                                    🥉
                                <?php else: ?>
                                    #<?php echo $index + 1; ?>
                                <?php endif; ?>
                            </div>
                            <div class="leaderboard-user">
                                <div class="user-name"><?php echo htmlspecialchars($spender['name_masked']); ?></div>
                                <div class="user-phone"><?php echo htmlspecialchars($spender['phone_masked']); ?></div>
                            </div>
                            <div class="leaderboard-stats">
                                <div class="spent-amount"><?php echo number_format($spender['spent'], 2); ?> د.ل</div>
                                <div class="transactions-count"><?php echo number_format($spender['transactions_count']); ?> طلب</div>
                            </div>
                            <div class="leaderboard-badge <?php echo $index < 3 ? 'premium' : ''; ?>">
                                <?php if ($index === 0): ?>
                                    المتصدر
                                <?php elseif ($index < 3): ?>
                                    متصدر
                                <?php else: ?>
                                    مشارك
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">🏆</div>
                        <p class="empty-text">لا توجد بيانات متاحة حالياً</p>
                        <p class="empty-subtitle">ابدأ في استخدام خدماتنا لتظهر في لوحة المتصدرين!</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- How to Participate -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">كيف تشارك في المسابقة؟</h2>
                </div>
                <div class="card-content">
                    <div class="participation-steps">
                        <div class="step-card">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <h3 class="step-title">اشترك في خدماتنا</h3>
                                <p class="step-desc">ابدأ بطلب أي خدمة من كتالوجنا</p>
                            </div>
                        </div>
                        <div class="step-card">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <h3 class="step-title">استمر في الإنفاق</h3>
                                <p class="step-desc">كلما زاد إنفاقك، ارتفع ترتيبك</p>
                            </div>
                        </div>
                        <div class="step-card">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <h3 class="step-title">اربح الجوائز</h3>
                                <p class="step-desc">احصل على جوائز شهرية قيمة</p>
                            </div>
                        </div>
                    </div>
                    <div class="participation-cta">
                        <a href="/catalog.php" class="btn btn-primary btn-lg">
                            ابدأ الآن واربح الجوائز!
                        </a>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

<?php require_once BASE_PATH . '/templates/partials/footer.php'; ?>
