<?php
// Performance monitoring start
$pageLoadStart = microtime(true);

// Load core dependencies
require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/src/Utils/auth.php';
require_once BASE_PATH . '/src/Utils/Cache.php';

// Auto-run migrations (if needed)
require_once BASE_PATH . '/database/run_migrations.php';
Migrations::run();

// Start session and get current user
Auth::startSession();
$currentUser = Auth::currentUser() ?? null;

// Cache key for homepage stats
$cacheKey = 'homepage_stats';
$cacheTime = 300; // 5 minutes

// Get cached stats or generate fresh
$stats = Cache::remember($cacheKey, function() {
    try {
        $totalOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders", []) ?? 0;
        $totalUsers = (int)Database::fetchColumn("SELECT COUNT(*) FROM users", []) ?? 0;
        $completedOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE status IN ('completed', 'partial')", []) ?? 0;
        $totalServices = (int)Database::fetchColumn("SELECT COUNT(*) FROM services_cache WHERE is_active = 1", []) ?? 0;
        $pendingOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE status = 'pending'", []) ?? 0;
        $processingOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE status = 'processing'", []) ?? 0;
        
        return compact('totalOrders', 'totalUsers', 'completedOrders', 'totalServices', 'pendingOrders', 'processingOrders');
    } catch (Exception $e) {
        error_log('Homepage stats error: ' . $e->getMessage());
        return ['totalOrders' => 0, 'totalUsers' => 0, 'completedOrders' => 0, 'totalServices' => 0, 'pendingOrders' => 0, 'processingOrders' => 0];
    }
}, $cacheTime);

extract($stats);

// SEO Optimization
$pageTitle = 'الصفحة الرئيسية - GameBox';
$pageDescription = 'GameBox - منصة احترافية لخدمات التواصل الاجتماعي والألعاب في ليبيا | متابعين، إعجابات، مشاهدات، عملات ألعاب بأفضل الأسعار';
$pageKeywords = 'شراء متابعين, متابعين انستقرام, متابعين تيك توك, لايكات فيسبوك, مشاهدات يوتيوب, خدمات سوشيال ميديا ليبيا, عملات ألعاب, UC PUBG, فري فاير';
$pageCanonical = APP_URL . '/';
$ogType = 'website';
$ogImage = APP_URL . '/assets/images/og-home.jpg';

// Breadcrumb Schema
$breadcrumbSchema = [
    [
        "@type" => "ListItem",
        "position" => 1,
        "name" => "الرئيسية",
        "item" => APP_URL . "/"
    ]
];

// Structured Data for HomePage
$structuredData = [
    "@type" => "WebPage",
    "@id" => APP_URL . "/#webpage",
    "url" => APP_URL . "/",
    "name" => "GameBox - منصة خدمات التواصل الاجتماعي والألعاب",
    "description" => $pageDescription,
    "inLanguage" => "ar-LY",
    "isPartOf" => [
        "@id" => APP_URL . "/#website"
    ],
    "about" => [
        "@id" => APP_URL . "/#organization"
    ],
    "breadcrumb" => [
        "@id" => APP_URL . "/#breadcrumb"
    ]
];

require_once BASE_PATH . '/templates/partials/header.php';
?>

<div class="container pt-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active" aria-current="page">الرئيسية</li>
        </ol>
    </nav>

    <!-- Hero Section -->
    <section class="hero animate-fade-in-up mb-12">
        <div class="hero-content">
            <h1 class="hero-title">
                🚀 مرحباً بك في <?php echo APP_NAME; ?>
            </h1>
            <p class="hero-subtitle">
                منصتك الأولى لخدمات التواصل الاجتماعي | متابعين، إعجابات، مشاهدات بأفضل الأسعار
            </p>

            <?php if ($currentUser): ?>
                <!-- Logged in user -->
                <div class="hero-actions mb-6">
                    <a href="/catalog.php" class="btn btn-primary btn-lg">
                        🛒 استعرض الخدمات
                    </a>
                    <a href="/account/" class="btn btn-outline btn-lg text-white">
                        👤 حسابي
                    </a>
                </div>
                <p class="text-xl text-white font-medium">
                    مرحباً <?php echo htmlspecialchars($currentUser['name']); ?>! 👋
                </p>
            <?php else: ?>
                <!-- Not logged in -->
                <div class="hero-actions mb-8">
                    <a href="/catalog.php" class="btn btn-primary btn-lg">
                        🛒 استعرض الخدمات
                    </a>
                </div>
                <div class="card p-8" style="background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(15px); border: 2px solid rgba(255, 255, 255, 0.3); max-width: 650px; margin: 0 auto;">
                    <h3 class="text-2xl font-extrabold mb-4 text-white">🔒 مطلوب تسجيل الدخول</h3>
                    <p class="mb-6 text-lg text-white">يجب عليك تسجيل الدخول أو إنشاء حساب جديد لتتمكن من طلب الخدمات</p>
                    <div class="flex gap-4 justify-center flex-wrap">
                        <a href="/auth/login.php" class="btn btn-primary btn-lg">
                            تسجيل الدخول
                        </a>
                        <a href="/auth/register.php" class="btn btn-outline btn-lg text-white">
                            إنشاء حساب جديد
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Statistics Section -->
    <?php
    try {
        $totalOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders", []) ?? 0;
        $totalUsers = (int)Database::fetchColumn("SELECT COUNT(*) FROM users", []) ?? 0;
        $completedOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE status IN ('completed', 'partial')", []) ?? 0;
        $totalServices = (int)Database::fetchColumn("SELECT COUNT(*) FROM services_cache WHERE is_active = 1", []) ?? 0;
        $pendingOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE status = 'pending'", []) ?? 0;
        $processingOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE status = 'processing'", []) ?? 0;
    } catch (Exception $e) {
        $totalOrders = 0;
        $totalUsers = 0;
        $completedOrders = 0;
        $totalServices = 0;
        $pendingOrders = 0;
        $processingOrders = 0;
    }
    ?>
    
    <section class="mb-16">
        <div class="text-center mb-12">
            <h2 class="text-4xl font-extrabold text-gold mb-3">📊 إحصائيات الموقع</h2>
            <p class="text-secondary text-xl font-medium">أرقام حقيقية تعكس ثقة عملائنا</p>
        </div>
        
        <!-- Stats Grid -->
        <div class="grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmin(280px, 1fr)); gap: 2rem;">
            
            <!-- Orders Status Card -->
            <div class="card card-elevated animate-fade-in-up">
                <h3 class="text-xl font-extrabold text-gold mb-6">📊 حالة الطلبات</h3>
                
                <!-- Completed Orders -->
                <div class="mb-6">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-base font-semibold">✅ مكتملة</span>
                        <span class="text-lg font-bold text-success"><?php echo number_format($completedOrders); ?></span>
                    </div>
                    <div class="bg-secondary rounded-md" style="height: 8px; overflow: hidden;">
                        <div class="h-full rounded-md animate-fade-in" style="background: linear-gradient(90deg, #10b981, #059669); width: <?php echo $totalOrders > 0 ? min(($completedOrders / $totalOrders) * 100, 100) : 0; ?>%; box-shadow: 0 0 10px rgba(16, 185, 129, 0.5);"></div>
                    </div>
                </div>
                
                <!-- Processing Orders -->
                <div class="mb-6">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-base font-semibold">⏳ قيد المعالجة</span>
                        <span class="text-lg font-bold text-info"><?php echo number_format($processingOrders); ?></span>
                    </div>
                    <div class="bg-secondary rounded-md" style="height: 8px; overflow: hidden;">
                        <div class="h-full rounded-md animate-fade-in" style="background: linear-gradient(90deg, #3b82f6, #2563eb); width: <?php echo $totalOrders > 0 ? min(($processingOrders / $totalOrders) * 100, 100) : 0; ?>%; box-shadow: 0 0 10px rgba(59, 130, 246, 0.5);"></div>
                    </div>
                </div>
                
                <!-- Pending Orders -->
                <div>
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-base font-semibold">🕐 قيد الانتظار</span>
                        <span class="text-lg font-bold text-warning"><?php echo number_format($pendingOrders); ?></span>
                    </div>
                    <div class="bg-secondary rounded-md" style="height: 8px; overflow: hidden;">
                        <div class="h-full rounded-md animate-fade-in" style="background: linear-gradient(90deg, #f59e0b, #d97706); width: <?php echo $totalOrders > 0 ? min(($pendingOrders / $totalOrders) * 100, 100) : 0; ?>%; box-shadow: 0 0 10px rgba(245, 158, 11, 0.5);"></div>
                    </div>
                </div>
            </div>
            
            <!-- Users Card -->
            <div class="card card-elevated animate-fade-in-up">
                <h3 class="text-xl font-extrabold text-gold mb-6">👥 المستخدمون</h3>
                <div class="text-center">
                    <div class="text-5xl font-extrabold text-blue mb-3"><?php echo number_format($totalUsers); ?>+</div>
                    <p class="text-secondary font-semibold">عميل سعيد</p>
                </div>
            </div>
            
            <!-- Services Card -->
            <div class="card card-elevated animate-fade-in-up">
                <h3 class="text-xl font-extrabold text-gold mb-6">🎯 الخدمات</h3>
                <div class="text-center">
                    <div class="text-5xl font-extrabold text-success mb-3"><?php echo number_format($totalServices); ?>+</div>
                    <p class="text-secondary font-semibold">خدمة متاحة</p>
                </div>
            </div>
            
            <!-- Total Orders Card -->
            <div class="card card-elevated animate-fade-in-up">
                <h3 class="text-xl font-extrabold text-gold mb-6">📦 إجمالي الطلبات</h3>
                <div class="text-center">
                    <div class="text-5xl font-extrabold text-gold mb-3"><?php echo number_format($totalOrders); ?>+</div>
                    <p class="text-secondary font-semibold">طلب تم تنفيذه</p>
                </div>
            </div>
            
        </div>
    </section>

    <!-- Features Section -->
    <section class="mb-16">
        <div class="text-center mb-12">
            <h2 class="text-4xl font-extrabold text-gold mb-3">✨ لماذا GameBox؟</h2>
            <p class="text-secondary text-xl font-medium">نقدم أفضل الخدمات بأعلى جودة</p>
        </div>
        
        <div class="grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 2rem;">
            
            <div class="card card-interactive animate-fade-in-up">
                <div class="text-center">
                    <div class="text-5xl mb-4">⚡</div>
                    <h3 class="text-xl font-bold mb-3">سرعة فائقة</h3>
                    <p class="text-secondary">نبدأ معالجة طلبك فوراً بعد الدفع</p>
                </div>
            </div>
            
            <div class="card card-interactive animate-fade-in-up">
                <div class="text-center">
                    <div class="text-5xl mb-4">🔒</div>
                    <h3 class="text-xl font-bold mb-3">آمن 100%</h3>
                    <p class="text-secondary">جميع خدماتنا آمنة ولا تحتاج كلمة المرور</p>
                </div>
            </div>
            
            <div class="card card-interactive animate-fade-in-up">
                <div class="text-center">
                    <div class="text-5xl mb-4">💎</div>
                    <h3 class="text-xl font-bold mb-3">جودة عالية</h3>
                    <p class="text-secondary">نضمن أعلى جودة في جميع خدماتنا</p>
                </div>
            </div>
            
            <div class="card card-interactive animate-fade-in-up">
                <div class="text-center">
                    <div class="text-5xl mb-4">💰</div>
                    <h3 class="text-xl font-bold mb-3">أسعار مناسبة</h3>
                    <p class="text-secondary">أفضل الأسعار في السوق الليبي</p>
                </div>
            </div>
            
            <div class="card card-interactive animate-fade-in-up">
                <div class="text-center">
                    <div class="text-5xl mb-4">🎁</div>
                    <h3 class="text-xl font-bold mb-3">عروض مستمرة</h3>
                    <p class="text-secondary">خصومات وعروض حصرية لعملائنا</p>
                </div>
            </div>
            
            <div class="card card-interactive animate-fade-in-up">
                <div class="text-center">
                    <div class="text-5xl mb-4">🏆</div>
                    <h3 class="text-xl font-bold mb-3">دعم 24/7</h3>
                    <p class="text-secondary">فريق دعم متواجد دائماً لمساعدتك</p>
                </div>
            </div>
            
        </div>
    </section>

    <!-- CTA Section -->
    <section class="mb-16">
        <div class="card card-elevated text-center p-12" style="background: linear-gradient(135deg, var(--blue-500), var(--blue-600)); color: white;">
            <h2 class="text-4xl font-extrabold mb-4">🚀 ابدأ الآن!</h2>
            <p class="text-xl mb-8">انضم لآلاف العملاء السعداء واحصل على أفضل خدمات التواصل الاجتماعي</p>
            <div class="flex gap-4 justify-center flex-wrap">
                <a href="/catalog.php" class="btn btn-primary btn-xl">
                    استعرض جميع الخدمات
                </a>
                <?php if (!$currentUser): ?>
                <a href="/auth/register.php" class="btn btn-outline btn-xl text-white">
                    إنشاء حساب مجاني
                </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

</div>

<?php require_once BASE_PATH . '/templates/partials/footer.php'; ?>
