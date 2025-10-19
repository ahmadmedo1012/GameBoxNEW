<?php
/**
 * Optimized Catalog Page - كتالوج الخدمات المحسّن
 * High-performance, professional, customer-friendly
 * 
 * Performance Features:
 * - Multi-level caching (query results, platforms, types)
 * - Optimized database queries with index hints
 * - Lazy loading for images
 * - Instant search with debouncing
 * - Smart pagination
 * 
 * @version 2.0
 * @author GameBox Development Team
 */

// Performance monitoring start
$pageLoadStart = microtime(true);

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/src/Utils/db.php';
require_once BASE_PATH . '/src/Utils/auth.php';
require_once BASE_PATH . '/src/Utils/Cache.php';
require_once BASE_PATH . '/src/Utils/PerformanceLogger.php';

Auth::startSession();
$currentUser = Auth::currentUser() ?? null;

// Performance tracking
$performanceMetrics = [
    'start_time' => $pageLoadStart,
    'queries' => 0,
    'cache_hits' => 0,
    'cache_misses' => 0
];

// SEO Optimization
$pageTitle = 'كتالوج الخدمات - جميع خدمات التواصل الاجتماعي';
$pageDescription = 'تصفح كتالوج خدمات التواصل الاجتماعي الشامل | متابعين، إعجابات، مشاهدات، تعليقات لجميع المنصات - TikTok, Instagram, Facebook, YouTube, Snapchat';
$pageKeywords = 'كتالوج خدمات, شراء متابعين, خدمات سوشيال ميديا, انستقرام, تيك توك, فيسبوك, يوتيوب, لايكات, مشاهدات, تعليقات';
$pageCanonical = APP_URL . '/catalog.php';
$ogType = 'website';
$ogImage = APP_URL . '/assets/images/og-catalog.jpg';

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
        "name" => "كتالوج الخدمات",
        "item" => APP_URL . "/catalog.php"
    ]
];

// Structured Data for Catalog
$structuredData = [
    "@type" => "CollectionPage",
    "@id" => APP_URL . "/catalog.php#webpage",
    "url" => APP_URL . "/catalog.php",
    "name" => "كتالوج خدمات التواصل الاجتماعي",
    "description" => $pageDescription,
    "inLanguage" => "ar-LY",
    "isPartOf" => [
        "@id" => APP_URL . "/#website"
    ],
    "breadcrumb" => [
        "@id" => APP_URL . "/catalog.php#breadcrumb"
    ]
];

// معالجة الفلاتر
$selectedPlatform = $_GET['platform'] ?? 'all';
$selectedType = $_GET['type'] ?? 'all';
$sortBy = $_GET['sort'] ?? 'popular';
$searchQuery = trim($_GET['q'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 10000; // عرض جميع الخدمات في صفحة واحدة

// Cache key for this specific query
$cacheKey = 'catalog_' . md5($selectedPlatform . $selectedType . $sortBy . $searchQuery . $page);
$cacheTime = 300; // 5 minutes

try {
    // Get cached data for better performance
    $cachedData = Cache::get($cacheKey);

    if ($cachedData === null) {
        $performanceMetrics['cache_misses']++;
        // جلب المنصات المتوفرة (with caching) - استخدام category_ar للعربية
        $platformsCacheKey = 'platforms_list';
        $platformsData = Cache::get($platformsCacheKey);
        
        if ($platformsData === null) {
            $platformsQuery = "SELECT 
                                category as platform,
                                category_ar as platform_ar,
                                COUNT(*) as count,
                                MIN(rate) as min_price
                               FROM services_cache 
                               WHERE category IS NOT NULL AND category != '' AND is_active = 1
                               GROUP BY category, category_ar 
                               ORDER BY count DESC";
            
            $platformsData = Database::fetchAll($platformsQuery);
            Cache::set($platformsCacheKey, $platformsData, 600); // 10 minutes
        }
        
        $platforms = [];
        foreach ($platformsData as $row) {
            $key = strtolower($row['platform']);
            $platforms[$key] = [
                'name' => $row['platform'],
                'name_ar' => $row['platform_ar'] ?? $row['platform'],
                'count' => $row['count'],
                'min_price' => $row['min_price']
            ];
        }
        
        // جلب أنواع الخدمات (with caching) - استخدام subcategory للعربية
        $typesCacheKey = 'service_types_list';
        $typesData = Cache::get($typesCacheKey);
        
        if ($typesData === null) {
            $typesQuery = "SELECT type, subcategory as type_ar, COUNT(*) as count
                           FROM services_cache 
                           WHERE type IS NOT NULL AND type != '' AND is_active = 1
                           GROUP BY type, subcategory 
                           ORDER BY count DESC";
            
            $typesData = Database::fetchAll($typesQuery);
            Cache::set($typesCacheKey, $typesData, 600); // 10 minutes
        }
        
        $serviceTypes = [];
        foreach ($typesData as $row) {
            $key = strtolower($row['type']);
            $serviceTypes[$key] = [
                'name' => $row['type'],
                'name_ar' => $row['type_ar'] ?? $row['type'],
                'count' => $row['count']
            ];
        }
        
        // بناء الاستعلام الأساسي مع LIMIT و OFFSET للصفحات
        $whereConditions = [];
        $params = [];

        // فلتر المنصة
        if ($selectedPlatform !== 'all') {
            $whereConditions[] = "LOWER(category) = LOWER(?)";
            $params[] = $selectedPlatform;
        }
        
        // فلتر النوع
        if ($selectedType !== 'all') {
            $whereConditions[] = "LOWER(type) = LOWER(?)";
            $params[] = $selectedType;
        }
        
        // البحث
        if (!empty($searchQuery)) {
            $cleanSearch = preg_replace('/[%_\\\\]/', '\\\\$0', $searchQuery);
            $whereConditions[] = "(LOWER(name) LIKE CONCAT('%', LOWER(?), '%') OR LOWER(category) LIKE CONCAT('%', LOWER(?), '%'))";
            $params[] = $cleanSearch;
            $params[] = $cleanSearch;
        }

        // إضافة شرط is_active دائماً
        $whereConditions[] = "is_active = 1";
        $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

        // Get total count for pagination
        $totalCountQuery = "SELECT COUNT(*) FROM services_cache {$whereClause}";
        $totalServices = Database::fetchColumn($totalCountQuery, $params);
        // زيادة الحد تلقائياً عند تضييق الفلاتر لعرض أكبر قدر ممكن
        if ($selectedPlatform !== 'all' || $selectedType !== 'all' || !empty($searchQuery)) {
            $perPage = max($perPage, 400);
        }
        $totalPages = ceil($totalServices / max(1, $perPage));

        // الترتيب
        switch ($sortBy) {
            case 'price_low':
                $orderBy = 'ORDER BY rate ASC';
                break;
            case 'price_high':
                $orderBy = 'ORDER BY rate DESC';
                break;
            case 'newest':
                $orderBy = 'ORDER BY created_at DESC';
                break;
            case 'name':
                $orderBy = 'ORDER BY name ASC';
                break;
            case 'popular':
            default:
                $orderBy = 'ORDER BY rate ASC, name ASC';
                break;
        }

        // جلب الخدمات with pagination and optimization
        $offset = ($page - 1) * $perPage;
        
        // Optimized query with proper column selection
        $servicesQuery = "SELECT 
                            id,
                            external_id,
                            name,
                            name_ar,
                            category,
                            category_ar,
                            type,
                            subcategory,
                            rate,
                            min_quantity,
                            max_quantity,
                            description,
                            description_ar,
                            provider,
                            is_active,
                            created_at,
                            last_updated
                          FROM services_cache
                {$whereClause}
                {$orderBy}
                LIMIT ? OFFSET ?";

        $queryParams = array_merge($params, [$perPage, $offset]);
            $allServices = Database::fetchAll($servicesQuery, $queryParams);
        
        // Apply profit and price increase to all services
        foreach ($allServices as &$service) {
            $service['rate'] = Settings::calculateFinalPrice($service['rate']);
        }
        unset($service);

        // ✨ تنظيم بسيط وذكي - النظام الذكي الجديد يتولى كل شيء
        $organizedServices = [];

        foreach ($allServices as $service) {
            // استخدام الحقول الذكية المُحللة
            $platform = !empty($service['category']) ? $service['category'] : 'Other';
            $platformAr = !empty($service['category_ar']) ? $service['category_ar'] : 'أخرى';
            $type = !empty($service['type']) ? $service['type'] : 'General';
            $typeAr = !empty($service['subcategory']) ? $service['subcategory'] : 'عام';

            if (!isset($organizedServices[$platform])) {
                $organizedServices[$platform] = [
                    'name_ar' => $platformAr,
                    'types' => []
                ];
            }

            if (!isset($organizedServices[$platform]['types'][$type])) {
                $organizedServices[$platform]['types'][$type] = [
                    'name_ar' => $typeAr,
                    'services' => []
                ];
            }

            $organizedServices[$platform]['types'][$type]['services'][] = $service;
        }
        
        // ترتيب المنصات حسب الشعبية (TikTok, Instagram, Facebook أولاً)
        $platformPriority = [
            'TikTok' => 1, 'Instagram' => 2, 'Facebook' => 3, 'YouTube' => 4,
            'Snapchat' => 5, 'Twitter' => 6, 'X' => 6, 'Telegram' => 7,
            'WhatsApp' => 8, 'LinkedIn' => 9, 'Pinterest' => 10
        ];
        
        uksort($organizedServices, function($a, $b) use ($platformPriority) {
            $priorityA = $platformPriority[$a] ?? 999;
            $priorityB = $platformPriority[$b] ?? 999;
            if ($priorityA !== $priorityB) {
                return $priorityA - $priorityB;
            }
                return strcmp($a, $b);
        });
        
        // ترتيب أنواع الخدمات حسب الشعبية
        $typePriority = [
            'Followers' => 1, 'Likes' => 2, 'Views' => 3, 'Comments' => 4,
            'Shares' => 5, 'Subscribers' => 6, 'Reactions' => 7, 'Saves' => 8
        ];
        
        // فرز حسب الأولوية والسعر
        foreach ($organizedServices as $platform => &$platformData) {
            // ترتيب أنواع الخدمات
            uksort($platformData['types'], function($a, $b) use ($typePriority) {
                $priorityA = $typePriority[$a] ?? 999;
                $priorityB = $typePriority[$b] ?? 999;
                if ($priorityA !== $priorityB) {
                    return $priorityA - $priorityB;
                }
                    return strcmp($a, $b);
            });
            
            // ترتيب الخدمات داخل كل نوع
            foreach ($platformData['types'] as $type => &$typeData) {
                usort($typeData['services'], function($a, $b) {
                    // 1. السعر الأقل أولاً
                    $priceDiff = $a['rate'] - $b['rate'];
                    if (abs($priceDiff) > 0.01) {
                        return $priceDiff > 0 ? 1 : -1;
                    }
                    
                    // 2. الحد الأدنى الأقل (أكثر مرونة)
                    $minDiff = $a['min_quantity'] - $b['min_quantity'];
                    if ($minDiff !== 0) {
                        return $minDiff;
                    }
                    
                    // 3. الحد الأقصى الأعلى (أقوى)
                    return $b['max_quantity'] - $a['max_quantity'];
                });
            }
            unset($typeData);
        }
        unset($platformData);

        // الإحصائيات
        $stats = [
            'total_services' => $totalServices,
            'total_platforms' => count($organizedServices),
            'min_price' => !empty($allServices) ? min(array_column($allServices, 'rate')) : 0,
            'current_page' => $page,
            'total_pages' => $totalPages,
            'showing_from' => $offset + 1,
            'showing_to' => min($offset + $perPage, $totalServices)
        ];
        
        // Cache the results
        $cachedData = compact('platforms', 'serviceTypes', 'organizedServices', 'stats');
        Cache::set($cacheKey, $cachedData, $cacheTime);
        
        // Also save as fallback cache with longer TTL
        $fallbackCacheKey = 'catalog_fallback_' . md5($selectedPlatform . $selectedType);
        Cache::set($fallbackCacheKey, $cachedData, 3600); // 1 hour fallback
    } else {
        // Extract from cache
        extract($cachedData);
        $performanceMetrics['cache_hits']++;
    }
    
} catch (Exception $e) {
    // Comprehensive error logging with context
    $errorContext = [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
        'filters' => [
            'platform' => $selectedPlatform,
            'type' => $selectedType,
            'search' => $searchQuery,
            'page' => $page
        ],
        'user_id' => $currentUser['id'] ?? 'guest',
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    error_log("Catalog critical error: " . json_encode($errorContext));
    
    // Log to performance logger
    PerformanceLogger::logError($e, $errorContext['filters']);
    
    // User-friendly error message
    $errorMessage = "حدث خطأ في جلب الخدمات. يرجى المحاولة لاحقاً.";
    
    // Initialize empty state
    $organizedServices = [];
    $platforms = [];
    $serviceTypes = [];
    $stats = ['total_services' => 0, 'total_platforms' => 0, 'min_price' => 0, 'current_page' => 1, 'total_pages' => 0, 'showing_from' => 0, 'showing_to' => 0];
    
    // Try to load from stale cache as fallback
    try {
        $staleCacheKey = 'catalog_fallback_' . md5($selectedPlatform . $selectedType);
        $staleData = Cache::get($staleCacheKey);
        if ($staleData !== null) {
            extract($staleData); // Load cached data
            $errorMessage .= " (عرض بيانات مخزنة)";
        }
    } catch (Exception $fallbackError) {
        error_log("Fallback cache also failed: " . $fallbackError->getMessage());
    }
}

require_once BASE_PATH . '/templates/partials/header.php';
?>

<!-- Modern Catalog Dashboard Layout -->
<div class="catalog-dashboard">
    <div class="dashboard-container">

        <!-- Catalog Header -->
        <div class="catalog-header">
            <div class="catalog-welcome">
                <div class="catalog-icon">🛍️</div>
                <div class="catalog-info">
                    <h1 class="catalog-title">كتالوج الخدمات</h1>
                    <p class="catalog-subtitle">اكتشف أفضل الخدمات لتنمية حضورك الرقمي</p>
                </div>
            </div>
            <div class="catalog-actions">
                <a href="/account/" class="btn btn-secondary btn-lg">
                    <span class="btn-icon">👤</span>
                    حسابي
                </a>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="catalog-filters">
            <div class="filter-controls">
                <select class="filter-select" id="platform-filter">
                    <option value="all">جميع المنصات</option>
                    <?php foreach ($platforms as $key => $platform): ?>
                    <option value="<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($platform['name_ar']); ?></option>
                    <?php endforeach; ?>
                </select>

                <select class="filter-select" id="type-filter">
                    <option value="all">جميع الأنواع</option>
                    <?php foreach ($serviceTypes as $key => $type): ?>
                    <option value="<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($type['name_ar']); ?></option>
                    <?php endforeach; ?>
                </select>

                <select class="filter-select" id="sort-filter">
                    <option value="popular">الأكثر طلباً</option>
                    <option value="price_asc">السعر: من الأقل للأعلى</option>
                    <option value="price_desc">السعر: من الأعلى للأقل</option>
                    <option value="name">الاسم</option>
                </select>

                <div class="search-box">
                    <input type="text" class="search-input" id="search-input" placeholder="ابحث عن خدمة...">
                    <button class="search-btn" id="search-btn">
                        <span class="search-icon">🔍</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Services Section -->
        <div class="services-section">
    <div class="catalog-hero">
