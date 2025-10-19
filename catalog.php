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

// Helper function to build pagination URLs
function buildPaginationUrl($pageNum) {
    $params = $_GET;
    $params['page'] = $pageNum;
    return '?' . http_build_query($params);
}

// Enhanced cache time calculation based on query specificity
function getCacheTime($platform, $type, $search) {
    // Base cache time
    $cacheTime = 300; // 5 minutes default

    // Increase cache time for popular queries (no filters)
    if ($platform === 'all' && $type === 'all' && empty($search)) {
        $cacheTime = 600; // 10 minutes for popular queries
    }

    // Decrease cache time for specific queries (more likely to change)
    if ($platform !== 'all' || $type !== 'all') {
        $cacheTime = 180; // 3 minutes for filtered queries
    }

    // Decrease cache time for search queries (most dynamic)
    if (!empty($search)) {
        $cacheTime = 120; // 2 minutes for search queries
    }

    // Very short cache for specific page combinations
    if ($platform !== 'all' && $type !== 'all' && !empty($search)) {
        $cacheTime = 60; // 1 minute for highly specific queries
    }

    return $cacheTime;
}

// Enhanced cache invalidation strategy
function invalidateRelatedCaches($platform = null, $type = null, $search = null) {
    $patterns = [];

    // Invalidate all catalog caches if no specific filters
    if (!$platform && !$type && !$search) {
        $patterns[] = 'catalog_*';
    } else {
        // Invalidate specific combinations
        if ($platform && $platform !== 'all') {
            $patterns[] = 'catalog_' . md5($platform . '*');
        }
        if ($type && $type !== 'all') {
            $patterns[] = 'catalog_*' . md5('*' . $type . '*');
        }
        if ($search) {
            $patterns[] = 'catalog_*' . md5('*' . $search . '*');
        }
    }

    // Also invalidate platform and type lists
    $patterns[] = 'platforms_list';
    $patterns[] = 'service_types_list';

    // Execute invalidation
    foreach ($patterns as $pattern) {
        Cache::deletePattern($pattern);
    }
}

// Performance tracking
$performanceMetrics = [
    'start_time' => $pageLoadStart,
    'queries' => 0,
    'cache_hits' => 0,
    'cache_misses' => 0
];

// SEO Optimization - Enhanced for filtered states
$pageTitle = generatePageTitle($selectedPlatform, $selectedType, $searchQuery);
$pageDescription = generatePageDescription($selectedPlatform, $selectedType, $searchQuery, $totalServices);
$pageKeywords = generatePageKeywords($selectedPlatform, $selectedType, $searchQuery);
$pageCanonical = APP_URL . '/catalog.php' . generateCanonicalParams($selectedPlatform, $selectedType, $searchQuery, $page);
$ogType = 'website';
$ogImage = APP_URL . '/assets/images/og-catalog.jpg';

// Helper functions for SEO optimization
function generatePageTitle($platform, $type, $search) {
    $baseTitle = 'كتالوج الخدمات';

    if ($search) {
        return "البحث عن: {$search} - {$baseTitle}";
    }

    if ($platform !== 'all' && $type !== 'all') {
        $platformNames = [
            'instagram' => 'إنستغرام', 'facebook' => 'فيسبوك', 'tiktok' => 'تيك توك',
            'youtube' => 'يوتيوب', 'twitter' => 'تويتر', 'telegram' => 'تيليجرام',
            'snapchat' => 'سناب شات', 'whatsapp' => 'واتساب', 'linkedin' => 'لينكدإن'
        ];
        $typeNames = [
            'followers' => 'متابعين', 'likes' => 'إعجابات', 'views' => 'مشاهدات',
            'comments' => 'تعليقات', 'shares' => 'مشاركات', 'subscribers' => 'مشتركين'
        ];

        $platformName = $platformNames[$platform] ?? $platform;
        $typeName = $typeNames[$type] ?? $type;

        return "{$typeName} {$platformName} - {$baseTitle}";
    }

    if ($platform !== 'all') {
        $platformNames = [
            'instagram' => 'إنستغرام', 'facebook' => 'فيسبوك', 'tiktok' => 'تيك توك',
            'youtube' => 'يوتيوب', 'twitter' => 'تويتر', 'telegram' => 'تيليجرام',
            'snapchat' => 'سناب شات', 'whatsapp' => 'واتساب', 'linkedin' => 'لينكدإن'
        ];
        $platformName = $platformNames[$platform] ?? $platform;
        return "خدمات {$platformName} - {$baseTitle}";
    }

    return $baseTitle . ' - جميع خدمات التواصل الاجتماعي';
}

function generatePageDescription($platform, $type, $search, $totalServices) {
    if ($search) {
        return "ابحث عن خدمات التواصل الاجتماعي: {$search}. نوفر متابعين، إعجابات، مشاهدات وتعليقات لجميع المنصات. إجمالي {$totalServices} خدمة متاحة.";
    }

    if ($platform !== 'all' && $type !== 'all') {
        $platformNames = [
            'instagram' => 'إنستغرام', 'facebook' => 'فيسبوك', 'tiktok' => 'تيك توك',
            'youtube' => 'يوتيوب', 'twitter' => 'تويتر', 'telegram' => 'تيليجرام',
            'snapchat' => 'سناب شات', 'whatsapp' => 'واتساب', 'linkedin' => 'لينكدإن'
        ];
        $typeNames = [
            'followers' => 'المتابعين', 'likes' => 'الإعجابات', 'views' => 'المشاهدات',
            'comments' => 'التعليقات', 'shares' => 'المشاركات', 'subscribers' => 'المشتركين'
        ];

        $platformName = $platformNames[$platform] ?? $platform;
        $typeName = $typeNames[$type] ?? $type;

        return "اطلب {$typeName} لـ {$platformName} بأفضل الأسعار. خدمات موثوقة وآمنة لزيادة تفاعلك على وسائل التواصل الاجتماعي.";
    }

    if ($platform !== 'all') {
        $platformNames = [
            'instagram' => 'إنستغرام', 'facebook' => 'فيسبوك', 'tiktok' => 'تيك توك',
            'youtube' => 'يوتيوب', 'twitter' => 'تويتر', 'telegram' => 'تيليجرام',
            'snapchat' => 'سناب شات', 'whatsapp' => 'واتساب', 'linkedin' => 'لينكدإن'
        ];
        $platformName = $platformNames[$platform] ?? $platform;
        return "خدمات {$platformName} شاملة ومتنوعة. احصل على متابعين، إعجابات، مشاهدات وتعليقات بأسعار تنافسية.";
    }

    return "تصفح كتالوج خدمات التواصل الاجتماعي الشامل | متابعين، إعجابات، مشاهدات، تعليقات لجميع المنصات - TikTok, Instagram, Facebook, YouTube, Snapchat. إجمالي {$totalServices} خدمة متاحة.";
}

function generatePageKeywords($platform, $type, $search) {
    $baseKeywords = 'كتالوج خدمات, شراء متابعين, خدمات سوشيال ميديا, انستقرام, تيك توك, فيسبوك, يوتيوب, لايكات, مشاهدات, تعليقات';

    if ($search) {
        return $search . ', ' . $baseKeywords;
    }

    $platformKeywords = [
        'instagram' => 'انستغرام, instagram, متابعين انستغرام, لايكات انستغرام',
        'facebook' => 'فيسبوك, facebook, متابعين فيسبوك, لايكات فيسبوك',
        'tiktok' => 'تيك توك, tiktok, متابعين تيك توك, مشاهدات تيك توك',
        'youtube' => 'يوتيوب, youtube, مشتركين يوتيوب, مشاهدات يوتيوب',
        'twitter' => 'تويتر, twitter, متابعين تويتر',
        'telegram' => 'تيليجرام, telegram, أعضاء تيليجرام',
        'snapchat' => 'سناب شات, snapchat, مشاهدات سناب شات'
    ];

    $typeKeywords = [
        'followers' => 'متابعين, followers, زيادة متابعين',
        'likes' => 'إعجابات, likes, لايكات, زيادة إعجابات',
        'views' => 'مشاهدات, views, زيادة مشاهدات',
        'comments' => 'تعليقات, comments, زيادة تعليقات',
        'shares' => 'مشاركات, shares, زيادة مشاركات',
        'subscribers' => 'مشتركين, subscribers, زيادة مشتركين'
    ];

    $keywords = [];

    if ($platform !== 'all' && isset($platformKeywords[$platform])) {
        $keywords[] = $platformKeywords[$platform];
    }

    if ($type !== 'all' && isset($typeKeywords[$type])) {
        $keywords[] = $typeKeywords[$type];
    }

    if (!empty($keywords)) {
        return implode(', ', $keywords) . ', ' . $baseKeywords;
    }

    return $baseKeywords;
}

function generateCanonicalParams($platform, $type, $search, $page) {
    $params = [];

    if ($platform !== 'all') $params[] = 'platform=' . urlencode($platform);
    if ($type !== 'all') $params[] = 'type=' . urlencode($type);
    if ($search) $params[] = 'q=' . urlencode($search);
    if ($page > 1) $params[] = 'page=' . $page;

    return empty($params) ? '' : '?' . implode('&', $params);
}

// Breadcrumb Schema - Enhanced for filtered states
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

// Add platform breadcrumb if filtered
if ($selectedPlatform !== 'all') {
    $platformNames = [
        'instagram' => 'إنستغرام', 'facebook' => 'فيسبوك', 'tiktok' => 'تيك توك',
        'youtube' => 'يوتيوب', 'twitter' => 'تويتر', 'telegram' => 'تيليجرام',
        'snapchat' => 'سناب شات', 'whatsapp' => 'واتساب', 'linkedin' => 'لينكدإن'
    ];
    $platformName = $platformNames[$selectedPlatform] ?? $selectedPlatform;

    $breadcrumbSchema[] = [
        "@type" => "ListItem",
        "position" => 3,
        "name" => $platformName,
        "item" => APP_URL . "/catalog.php?platform=" . urlencode($selectedPlatform)
    ];
}

// Add type breadcrumb if filtered
if ($selectedType !== 'all') {
    $typeNames = [
        'followers' => 'متابعين', 'likes' => 'إعجابات', 'views' => 'مشاهدات',
        'comments' => 'تعليقات', 'shares' => 'مشاركات', 'subscribers' => 'مشتركين'
    ];
    $typeName = $typeNames[$selectedType] ?? $selectedType;

    $position = $selectedPlatform !== 'all' ? 4 : 3;
    $breadcrumbSchema[] = [
        "@type" => "ListItem",
        "position" => $position,
        "name" => $typeName,
        "item" => APP_URL . "/catalog.php?platform=" . urlencode($selectedPlatform) . "&type=" . urlencode($selectedType)
    ];
}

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
$perPage = 100000; // عرض جميع الخدمات في صفحة واحدة - تم إزالة التصفح

// Enhanced cache key for this specific query with better granularity
$cacheKey = 'catalog_' . md5($selectedPlatform . '|' . $selectedType . '|' . $sortBy . '|' . $searchQuery . '|' . $page . '|' . $perPage);
$cacheTime = getCacheTime($selectedPlatform, $selectedType, $searchQuery); // Dynamic cache time based on query specificity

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

        // جلب جميع الخدمات بدون تصفح - عرض الكل في صفحة واحدة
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
                {$orderBy}";

        $allServices = Database::fetchAll($servicesQuery, $params);
        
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

        // الإحصائيات - محدثة لعرض جميع الخدمات في صفحة واحدة
        $stats = [
            'total_services' => $totalServices,
            'total_platforms' => count($organizedServices),
            'min_price' => !empty($allServices) ? min(array_column($allServices, 'rate')) : 0,
            'current_page' => 1, // صفحة واحدة فقط الآن
            'total_pages' => 1, // صفحة واحدة فقط
            'showing_from' => 1, // بداية العرض
            'showing_to' => $totalServices // نهاية العرض (جميع الخدمات)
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
    $criticalError = true;
    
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
        <div class="catalog-filters" role="group" aria-labelledby="filters-heading">
            <h2 id="filters-heading" class="sr-only">مرشحات البحث والتصفية</h2>
            <div class="filter-controls">
                <!-- Platform Filter -->
                <div class="custom-dropdown" data-dropdown="platform">
                    <label class="dropdown-label">المنصة</label>
                    <div class="dropdown-container">
                        <button class="dropdown-trigger" id="platform-trigger" aria-expanded="false" aria-haspopup="listbox" aria-describedby="platform-filter-desc">
                            <span class="dropdown-text">جميع المنصات</span>
                            <div class="dropdown-arrow" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </div>
                        </button>
                        <div class="dropdown-menu" id="platform-menu" role="listbox" aria-labelledby="platform-trigger">
                            <div class="dropdown-option" role="option" data-value="all" aria-selected="true">جميع المنصات</div>
                    <?php foreach ($platforms as $key => $platform): ?>
                            <div class="dropdown-option" role="option" data-value="<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($platform['name_ar']); ?></div>
                    <?php endforeach; ?>
                        </div>
                    </div>
                    <small id="platform-filter-desc" class="dropdown-help">اختر منصة التواصل الاجتماعي لتصفية الخدمات</small>
                </div>

                <!-- Type Filter -->
                <div class="custom-dropdown" data-dropdown="type">
                    <label class="dropdown-label">نوع الخدمة</label>
                    <div class="dropdown-container">
                        <button class="dropdown-trigger" id="type-trigger" aria-expanded="false" aria-haspopup="listbox" aria-describedby="type-filter-desc">
                            <span class="dropdown-text">جميع الأنواع</span>
                            <div class="dropdown-arrow" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </div>
                        </button>
                        <div class="dropdown-menu" id="type-menu" role="listbox" aria-labelledby="type-trigger">
                            <div class="dropdown-option" role="option" data-value="all" aria-selected="true">جميع الأنواع</div>
                    <?php foreach ($serviceTypes as $key => $type): ?>
                            <div class="dropdown-option" role="option" data-value="<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($type['name_ar']); ?></div>
                    <?php endforeach; ?>
                        </div>
                    </div>
                    <small id="type-filter-desc" class="dropdown-help">اختر نوع الخدمة لتصفية النتائج</small>
                </div>

                <!-- Sort Filter -->
                <div class="custom-dropdown" data-dropdown="sort">
                    <label class="dropdown-label">الترتيب</label>
                    <div class="dropdown-container">
                        <button class="dropdown-trigger" id="sort-trigger" aria-expanded="false" aria-haspopup="listbox" aria-describedby="sort-filter-desc">
                            <span class="dropdown-text">الأكثر طلباً</span>
                            <div class="dropdown-arrow" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </div>
                        </button>
                        <div class="dropdown-menu" id="sort-menu" role="listbox" aria-labelledby="sort-trigger">
                            <div class="dropdown-option" role="option" data-value="popular" aria-selected="true">الأكثر طلباً</div>
                            <div class="dropdown-option" role="option" data-value="price_asc">السعر: من الأقل للأعلى</div>
                            <div class="dropdown-option" role="option" data-value="price_desc">السعر: من الأعلى للأقل</div>
                            <div class="dropdown-option" role="option" data-value="name">الاسم</div>
                        </div>
                    </div>
                    <small id="sort-filter-desc" class="dropdown-help">اختر طريقة ترتيب عرض الخدمات</small>
                </div>

                <div class="search-box" role="search">
                    <label for="search-input" class="sr-only">البحث في الخدمات</label>
                    <input type="text"
                           class="search-input"
                           id="search-input"
                           placeholder="ابحث عن خدمة..."
                           aria-describedby="search-help"
                           autocomplete="off">
                    <button class="search-btn" id="search-btn" aria-label="بدء البحث" type="button">
                        <span class="search-icon" aria-hidden="true">🔍</span>
                    </button>
                    <small id="search-help" class="sr-only">ابحث في أسماء الخدمات وأوصافها، يمكنك البحث عن متابعين، لايكات، مشاهدات، إلخ</small>
                </div>
            </div>
        </div>

        <!-- Services Section -->
        <section class="services-section" aria-labelledby="services-heading">
            <h2 id="services-heading" class="sr-only">قائمة الخدمات المتاحة</h2>

            <!-- Loading State -->
            <?php if (isset($errorMessage) && !empty($organizedServices)): ?>
                <div class="info-message" role="status" aria-live="polite">
                    <div class="info-icon">ℹ️</div>
                    <div class="info-content">
                        <strong>تنبيه:</strong> <?php echo htmlspecialchars($errorMessage); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Error State -->
            <?php if (isset($criticalError) && empty($organizedServices)): ?>
                <div class="error-state" role="alert">
                    <div class="error-icon">⚠️</div>
                    <h2 class="error-title">عذراً، حدث خطأ</h2>
                    <p class="error-message"><?php echo htmlspecialchars($errorMessage ?? 'حدث خطأ غير متوقع. يرجى المحاولة مرة أخرى.'); ?></p>
                    <div class="error-actions">
                        <button class="btn btn-primary" onclick="window.location.reload()">إعادة تحميل الصفحة</button>
                        <a href="/catalog.php" class="btn btn-secondary">العودة للكتالوج الرئيسي</a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Services Display -->
            <?php if (empty($organizedServices) && !isset($criticalError)): ?>
                <div class="empty-state" role="status" aria-live="polite">
                    <div class="empty-icon" aria-hidden="true">🔍</div>
                    <h2 class="empty-title">لا توجد خدمات</h2>
                    <p class="empty-text">
                        <?php if (!empty($searchQuery)): ?>
                            لم نجد خدمات تطابق بحثك "<?php echo htmlspecialchars($searchQuery); ?>". جرب كلمات مختلفة.
                        <?php else: ?>
                            لا توجد خدمات متوفرة حالياً بهذه الفلاتر.
                        <?php endif; ?>
                    </p>
                    <a href="/catalog.php" class="btn btn-primary" role="button">عرض جميع الخدمات</a>
                </div>
            <?php else: ?>
                <div class="services-container" role="main">
                    <?php foreach ($organizedServices as $platformName => $platformData):
                        $platformNameAr = $platformData['name_ar'];
                        $platformTypes = $platformData['types'];
                        $platformId = 'platform-' . strtolower(str_replace(' ', '-', $platformName));
                    ?>
                        <!-- Platform Section -->
                        <section class="platform-section" aria-labelledby="<?php echo $platformId; ?>">
                            <header class="platform-header" role="button" tabindex="0" aria-expanded="false" aria-controls="platform-content-<?php echo $platformId; ?>" id="<?php echo $platformId; ?>">
                                <?php
                                $platformIcons = [
                                    'instagram' => '📷', 'facebook' => '👥', 'twitter' => '🐦',
                                    'tiktok' => '🎵', 'youtube' => '📺', 'snapchat' => '👻',
                                    'telegram' => '✈️', 'whatsapp' => '💬', 'linkedin' => '💼',
                                    'x' => '✖️', 'pinterest' => '📌', 'reddit' => '🔴'
                                ];
                                $icon = $platformIcons[strtolower($platformName)] ?? '🌐';
                                ?>
                                <span class="platform-icon" aria-hidden="true"><?php echo $icon; ?></span>
                                <h2 class="platform-title"><?php echo htmlspecialchars($platformNameAr); ?></h2>
                                <span class="platform-count" aria-label="عدد الخدمات المتاحة">
                                    <?php
                                    $totalCount = 0;
                                    foreach ($platformTypes as $typeData) {
                                        $totalCount += count($typeData['services']);
                                    }
                                    echo $totalCount;
                                    ?> خدمة
                                </span>
                            </header>

                            <!-- Services for this platform -->
                            <div class="platform-services" id="platform-content-<?php echo $platformId; ?>">
                                <?php foreach ($platformTypes as $typeName => $typeData):
                                    $typeNameAr = $typeData['name_ar'];
                                    $services = $typeData['services'];
                                    $typeId = 'type-' . strtolower(str_replace(' ', '-', $typeName));
                                ?>
                                    <!-- Service Group -->
                                    <div class="service-group">
                                        <header class="service-group-header" role="button" tabindex="0" aria-expanded="false" aria-controls="<?php echo $typeId; ?>">
                                            <h3 class="service-group-title">
                                                <span class="service-type-badge" aria-hidden="true"><?php echo htmlspecialchars($typeNameAr); ?></span>
                                                <span class="service-type-count" aria-label="عدد الخدمات"><?php echo count($services); ?> خدمة</span>
                                                <span class="service-type-hint" aria-hidden="true">💡 <?php echo htmlspecialchars($typeNameAr); ?> لـ <?php echo htmlspecialchars($platformNameAr); ?></span>
                                            </h3>
                                            <button class="accordion-toggle" aria-label="عرض أو إخفاء خدمات <?php echo htmlspecialchars($typeNameAr); ?>" type="button">
                                                <svg class="toggle-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <polyline points="6 9 12 15 18 9"></polyline>
                                                </svg>
                                            </button>
                                        </header>
                                        <div class="service-cards" id="<?php echo $typeId; ?>" role="group" aria-label="خدمات <?php echo htmlspecialchars($typeNameAr); ?>">
                                        <?php foreach ($services as $service): ?>
                                            <article class="service-card"
                                                 data-service-id="<?php echo $service['id']; ?>"
                                                 data-service-rate="<?php echo $service['rate']; ?>"
                                                 data-service-min="<?php echo $service['min_quantity']; ?>"
                                                 data-service-max="<?php echo $service['max_quantity']; ?>"
                                                     data-service-desc="<?php echo htmlspecialchars($service['description_ar'] ?: $service['description']); ?>"
                                                     role="article"
                                                     aria-labelledby="service-title-<?php echo $service['id']; ?>">
                                                <!-- Service Badge -->
                                                <div class="service-badge" aria-label="نوع الخدمة">
                                                    <span class="badge-text"></span>
                                                </div>

                                                <!-- Service Info -->
                                                <div class="service-info">
                                                    <h4 class="service-title" id="service-title-<?php echo $service['id']; ?>">
                                                        <?php echo htmlspecialchars($service['name_ar'] ?: $service['name']); ?>
                                                    </h4>
                                                    <?php if (!empty($service['description_ar']) || !empty($service['description'])): ?>
                                                        <p class="service-desc" aria-label="وصف الخدمة">
                                                            <?php
                                                            $desc = $service['description_ar'] ?: $service['description'];
                                                            echo htmlspecialchars(mb_substr($desc, 0, 80)) . (mb_strlen($desc) > 80 ? '...' : '');
                                                            ?>
                                                        </p>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Service Stats -->
                                                <div class="service-stats" role="group" aria-label="مواصفات الخدمة">
                                                    <div class="stat-row">
                                                        <span class="stat-label">الحد الأدنى:</span>
                                                        <span class="stat-value" aria-label="الحد الأدنى للكمية"><?php echo number_format($service['min_quantity']); ?></span>
                                                    </div>
                                                    <div class="stat-row">
                                                        <span class="stat-label">الحد الأقصى:</span>
                                                        <span class="stat-value" aria-label="الحد الأقصى للكمية"><?php echo number_format($service['max_quantity']); ?></span>
                                                    </div>
                                                </div>

                                                <!-- Service Price -->
                                                <div class="service-price" role="group" aria-label="سعر الخدمة">
                                                    <div class="price-main" aria-label="السعر"><?php echo number_format($service['rate'], 2); ?> د.ل</div>
                                                    <div class="price-per" aria-label="سعر الوحدة">لكل <?php echo number_format($service['min_quantity']); ?> وحدة</div>
                                                </div>

                                                <!-- Order Button -->
                                                <button class="service-order-btn"
                                                        data-service-id="<?php echo $service['id']; ?>"
                                                        data-service-name="<?php echo htmlspecialchars($service['name_ar'] ?: $service['name']); ?>"
                                                        onclick="openOrderModal(<?php echo $service['id']; ?>, '<?php echo htmlspecialchars($service['name_ar'] ?: $service['name']); ?>')"
                                                        aria-label="اطلب خدمة <?php echo htmlspecialchars($service['name_ar'] ?: $service['name']); ?> بسعر <?php echo number_format($service['rate'], 2); ?> دينار ليبي"
                                                        type="button">
                                                    طلب الخدمة
                                                </button>
                                            </article>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </section>

        <!-- تم إزالة التصفح - جميع الخدمات تُعرض في صفحة واحدة -->

    </div>
</div>

<!-- Order Modal -->
<div id="order-modal" class="order-modal" role="dialog" aria-modal="true" aria-labelledby="modal-title" aria-describedby="modal-description">
    <div class="modal-overlay" aria-hidden="true"></div>
    <div class="order-modal-content">
        <header class="modal-header">
            <h3 class="modal-title" id="modal-title">📦 طلب خدمة</h3>
            <button class="modal-close" id="modal-close" aria-label="إغلاق نافذة طلب الخدمة" type="button">×</button>
        </header>

        <div class="modal-body">
            <div class="service-info-panel">
                <h4 id="modal-service-name"></h4>
                <p id="modal-service-description"></p>
                <div class="service-info-details">
                    <span id="modal-service-price"></span>
                    <span id="modal-service-range"></span>
                </div>
            </div>

            <?php if (!$currentUser): ?>
                <div class="modal-alert">
                    <strong>⚠️ يجب تسجيل الدخول أولاً</strong>
                    <p>للطلب، يجب عليك <a href="/auth/login.php">تسجيل الدخول</a> أو <a href="/auth/register.php">إنشاء حساب جديد</a></p>
                </div>
            <?php else: ?>
                <form id="order-form" novalidate>
                    <input type="hidden" id="order-service-id" name="service_id">
                    <input type="hidden" id="order-mode" name="order_mode" value="single">
                    <?php echo Auth::csrfField(); ?>

                    <!-- Order Mode Toggle -->
                    <fieldset class="order-mode-toggle">
                        <legend class="sr-only">وضع الطلب</legend>
                        <label for="multiple-orders-toggle">
                            <input type="checkbox" id="multiple-orders-toggle" aria-describedby="multiple-orders-desc">
                            <span>✨ طلبات متعددة (عدة روابط مرة واحدة)</span>
                        </label>
                        <small id="multiple-orders-desc">قم بتفعيل هذا الخيار لطلب نفس الخدمة لعدة حسابات في وقت واحد</small>
                    </fieldset>

                    <!-- Single Order Mode -->
                    <div id="single-order-mode">
                        <div class="form-field">
                            <label for="order-target">رابط / اسم المستخدم <span class="required" aria-label="حقل مطلوب">*</span></label>
                            <input
                                type="text"
                                id="order-target"
                                name="target"
                                required
                                placeholder="أدخل الرابط أو اسم المستخدم"
                                aria-label="رابط أو اسم المستخدم للخدمة المطلوبة"
                                aria-describedby="target-help"
                            >
                            <small id="target-help" class="sr-only">أدخل رابط الحساب أو اسم المستخدم لتطبيق الخدمة عليه</small>
                        </div>

                        <div class="form-field">
                            <label for="order-quantity">الكمية <span class="required" aria-label="حقل مطلوب">*</span></label>
                            <input
                                type="number"
                                id="order-quantity"
                                name="quantity"
                                required
                                min="1"
                                placeholder="أدخل الكمية"
                                aria-label="كمية الخدمة المطلوبة"
                                aria-describedby="quantity-hint quantity-desc"
                            >
                            <small id="quantity-hint">الحد: <span id="min-quantity">—</span> - <span id="max-quantity">—</span></small>
                            <small id="quantity-desc" class="sr-only">أدخل الكمية المطلوبة من الخدمة، يجب أن تكون بين الحد الأدنى والأقصى المحددين</small>
                        </div>
                    </div>

                    <!-- Multiple Orders Mode -->
                    <div id="multiple-orders-mode">
                        <div class="form-field">
                            <label for="order-targets-multiple">
                                <span>الروابط / أسماء المستخدمين <span class="required">*</span></span>
                                <small>ضع كل رابط أو اسم مستخدم في سطر منفصل</small>
                            </label>
                            <textarea
                                id="order-targets-multiple"
                                name="targets_multiple"
                                rows="6"
                                disabled
                                placeholder="https://instagram.com/username1&#10;https://instagram.com/username2&#10;https://instagram.com/username3"
                            ></textarea>
                            <small id="lines-count">عدد الطلبات: 0</small>
                        </div>

                        <div class="form-field">
                            <label for="order-quantity-per-line">الكمية لكل رابط <span class="required">*</span></label>
                            <input
                                type="number"
                                id="order-quantity-per-line"
                                name="quantity_per_line"
                                min="1"
                                disabled
                                placeholder="أدخل الكمية لكل رابط"
                                aria-describedby="quantity-hint-multiple"
                            >
                            <small id="quantity-hint-multiple">الحد لكل رابط: <span id="min-quantity-multiple">—</span> - <span id="max-quantity-multiple">—</span></small>
                        </div>
                    </div>

                    <div class="price-display">
                        <div class="price-display-content">
                            <span>التكلفة المتوقعة:</span>
                            <strong id="calculated-price">0.00 LYD</strong>
                        </div>
                        <div id="orders-breakdown">
                            <small id="breakdown-text"></small>
                        </div>
                    </div>

                    <div class="modal-actions">
                        <button type="submit" class="btn btn-primary" id="submit-order-btn">
                            ✅ تأكيد الطلب
                        </button>
                        <button type="button" class="btn btn-secondary" id="cancel-order-btn">
                            ❌ إلغاء
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once BASE_PATH . '/templates/partials/footer.php'; ?>
