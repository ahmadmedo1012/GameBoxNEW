<?php
if (!defined('ENABLE_PERF_TUNING')) {
    define('ENABLE_PERF_TUNING', false);
}
// إعداد headers لمنع التخزين المؤقت للصفحات التي تحتوي على معلومات المصادقة
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// تضمين auth.php لبدء الجلسة
if (!defined('BASE_PATH')) {
    require_once dirname(dirname(__DIR__)) . '/config/config.php';
}
require_once BASE_PATH . '/src/Utils/auth.php';
require_once BASE_PATH . '/src/Components/NotificationDisplay.php';
Auth::startSession();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','GTM-PQXRBX4K');</script>
    <!-- End Google Tag Manager -->
    
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <!-- Security Headers -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="SAMEORIGIN">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    <meta http-equiv="Referrer-Policy" content="strict-origin-when-cross-origin">
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'unsafe-inline' https://www.googletagmanager.com; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self'; frame-src 'none'; object-src 'none'; base-uri 'self'; form-action 'self';">

    <!-- Performance Headers -->
    <meta http-equiv="Cache-Control" content="public, max-age=3600">
    <meta http-equiv="Expires" content="<?php echo gmdate('D, d M Y H:i:s T', time() + 3600); ?>">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' . APP_NAME : APP_NAME; ?></title>
    <meta name="description" content="<?php echo isset($pageDescription) ? htmlspecialchars($pageDescription) : 'منصة شاملة لخدمات وسائل التواصل الاجتماعي والألعاب - متابعين، إعجابات، مشاهدات، عملات الألعاب وأكثر'; ?>">
    <!-- Canonical URL - Clean URL without query strings for SEO -->
    <?php
    // Generate clean canonical URL
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $path = strtok($_SERVER['REQUEST_URI'], '?'); // Remove query strings
    $canonicalUrl = isset($pageCanonical) ? $pageCanonical : $protocol . '://' . $host . $path;
    ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($canonicalUrl); ?>">
    <link rel="alternate" hreflang="ar" href="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>">

    <!-- Open Graph tags - Enhanced for Social Media -->
    <meta property="og:title" content="<?php echo isset($pageTitle) ? htmlspecialchars($pageTitle . ' - ' . APP_NAME) : htmlspecialchars(APP_NAME); ?>">
    <meta property="og:description" content="<?php echo isset($pageDescription) ? htmlspecialchars($pageDescription) : 'منصة شاملة لخدمات وسائل التواصل الاجتماعي والألعاب - متابعين، إعجابات، مشاهدات، عملات الألعاب وأكثر'; ?>">
    <meta property="og:type" content="<?php echo isset($ogType) ? $ogType : 'website'; ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($canonicalUrl); ?>">
    <meta property="og:site_name" content="<?php echo APP_NAME; ?>">
    <meta property="og:locale" content="ar_LY">
    <meta property="og:locale:alternate" content="en_US">
    <?php if (isset($ogImage)): ?>
        <meta property="og:image" content="<?php echo htmlspecialchars($ogImage); ?>">
        <meta property="og:image:alt" content="<?php echo htmlspecialchars($pageTitle ?? APP_NAME); ?>">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    <?php else: ?>
        <!-- Default OG Image -->
        <meta property="og:image" content="<?php echo APP_URL; ?>/assets/images/og-default.jpg">
        <meta property="og:image:alt" content="<?php echo htmlspecialchars(APP_NAME); ?>">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    <?php endif; ?>

    <!-- Twitter Card tags - Enhanced -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo isset($pageTitle) ? htmlspecialchars($pageTitle . ' - ' . APP_NAME) : htmlspecialchars(APP_NAME); ?>">
    <meta name="twitter:description" content="<?php echo isset($pageDescription) ? htmlspecialchars($pageDescription) : 'منصة شاملة لخدمات وسائل التواصل الاجتماعي والألعاب - متابعين، إعجابات، مشاهدات، عملات الألعاب وأكثر'; ?>">
    <?php if (isset($ogImage)): ?>
        <meta name="twitter:image" content="<?php echo htmlspecialchars($ogImage); ?>">
    <?php else: ?>
        <meta name="twitter:image" content="<?php echo APP_URL; ?>/assets/images/og-default.jpg">
    <?php endif; ?>
    <meta name="twitter:image:alt" content="<?php echo htmlspecialchars($pageTitle ?? APP_NAME); ?>">
    
    <!-- Additional SEO Meta Tags -->
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    <meta name="googlebot" content="index, follow">
    <meta name="bingbot" content="index, follow">
    <meta name="author" content="<?php echo APP_NAME; ?>">
    <meta name="generator" content="GameBox Platform">
    <meta name="rating" content="General">
    <meta name="distribution" content="global">
    <meta name="revisit-after" content="1 days">
    <meta name="theme-color" content="#d4a745">
    <meta name="msapplication-TileColor" content="#d4a745">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="format-detection" content="telephone=no">
    <?php if (isset($pageKeywords)): ?>
        <meta name="keywords" content="<?php echo htmlspecialchars($pageKeywords); ?>">
    <?php endif; ?>

    <!-- Critical CSS - Inline for faster loading -->
    <style>
        /* Critical above-the-fold styles */
        :root {
            --gold-500: #d4a745;
            --blue-500: #1a3c8c;
            --neutral-900: #171717;
            --neutral-100: #f5f5f5;
            --text-primary: var(--neutral-900);
            --bg-primary: var(--neutral-100);
            --space-4: 1rem;
            --radius-md: 0.75rem;
            --shadow-sm: 0 2px 4px rgba(26, 60, 140, 0.08);
        }

        [data-theme="dark"] {
            --text-primary: #f3f4f6;
            --bg-primary: #0a0a0a;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Cairo', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            margin: 0;
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .hero {
            background: linear-gradient(135deg, var(--gold-500) 0%, var(--blue-500) 100%);
            border-radius: 1.25rem;
            padding: 3rem 2rem;
            text-align: center;
            color: white;
            margin-bottom: 3rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 0.75rem;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--gold-500), #e4b755);
            color: #1a1a1a;
            box-shadow: var(--shadow-sm);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(212, 167, 69, 0.3);
        }

        @media (max-width: 768px) {
            .container { padding: 0 0.75rem; }
            .hero { padding: 2rem 1rem; }
        }
    </style>

    <!-- Unified Design System - Global Stylesheet -->
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/global.css'); ?>?v=<?php echo filemtime(BASE_PATH . '/assets/css/global.css'); ?>">

    <!-- Core Framework CSS (for header, footer, navigation) -->
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/site.css'); ?>?v=<?php echo filemtime(BASE_PATH . '/assets/css/site.css'); ?>">

    <?php if (basename($_SERVER['PHP_SELF']) === 'catalog.php'): ?>
    <!-- Catalog-specific styles -->
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/catalog.css'); ?>?v=<?php echo filemtime(BASE_PATH . '/assets/css/catalog.css'); ?>">
    <?php endif; ?>

    <!-- DNS prefetch for external domains -->
    <link rel="dns-prefetch" href="https://wa.me">
    <link rel="dns-prefetch" href="https://t.me">
    <link rel="dns-prefetch" href="https://www.googletagmanager.com">

    <!-- Preconnect to external domains -->
    <link rel="preconnect" href="https://wa.me" crossorigin>
    <link rel="preconnect" href="https://t.me" crossorigin>

    <!-- Prefetch likely next page resources -->
    <link rel="prefetch" href="/catalog.php">
    <link rel="prefetch" href="/auth/login.php">
    <link rel="prefetch" href="/account/">

    <!-- Critical JS (navigation, theme) - defer for non-blocking -->
    <script src="<?php echo asset_url('assets/js/app.min.js'); ?>" defer></script>

    <?php if (basename($_SERVER['PHP_SELF']) === 'catalog.php'): ?>
    <!-- Catalog JavaScript -->
    <script src="<?php echo asset_url('assets/js/catalog.js'); ?>?v=<?php echo filemtime(BASE_PATH . '/assets/js/catalog.js'); ?>" defer></script>
    <?php endif; ?>

    <!-- Theme initialization -->
    <script>
        // Apply theme immediately
        (function() {
            try {
                var saved = localStorage.getItem('theme');
                var prefersLight = window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches;
                var theme = saved || (prefersLight ? 'light' : 'dark');
                document.documentElement.setAttribute('data-theme', theme);

                // Update theme-color meta tag
                var metaThemeColor = document.querySelector('meta[name="theme-color"]');
                if (metaThemeColor) {
                    metaThemeColor.setAttribute('content', theme === 'light' ? '#F7F9FD' : '#1A3C8C');
                }
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>

    <!-- PWA Manifest -->
    <!-- <link rel="manifest" href="/manifest.json"> -->
    <meta name="theme-color" content="#1A3C8C">

    <!-- JSON-LD Organization Schema -->
    <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "Organization",
            "name": "<?php echo APP_NAME; ?>",
            "description": "منصة شاملة لخدمات وسائل التواصل الاجتماعي والألعاب",
            "url": "<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']; ?>",
            "sameAs": [],
            "contactPoint": {
                "@type": "ContactPoint",
                "contactType": "customer service",
                "availableLanguage": "Arabic"
            }
        }
    </script>

    <?php if (isset($service) && is_array($service)): ?>
        <!-- JSON-LD Product Schema for Service -->
        <script type="application/ld+json">
            {
                "@context": "https://schema.org",
                "@type": "Product",
                "name": "<?php echo htmlspecialchars($service['name_ar'] ?? $service['name']); ?>",
                "description": "<?php echo htmlspecialchars($service['description_ar'] ?? $service['description'] ?? 'خدمة ' . ($service['name_ar'] ?? $service['name'])); ?>",
                "category": "<?php echo htmlspecialchars($service['category_ar'] ?? $service['category']); ?>",
                "offers": {
                    "@type": "Offer",
                    "price": "<?php echo number_format(floatval($service['rate_per_1k_lyd'] ?? ($service['rate_per_1k'] * EXCHANGE_USD_TO_LYD)), 2); ?>",
                    "priceCurrency": "LYD",
                    "availability": "https://schema.org/InStock",
                    "priceSpecification": {
                        "@type": "UnitPriceSpecification",
                        "price": "<?php echo number_format(floatval($service['rate_per_1k_lyd'] ?? ($service['rate_per_1k'] * EXCHANGE_USD_TO_LYD)), 2); ?>",
                        "priceCurrency": "LYD",
                        "unitText": "per 1000"
                    }
                },
                "aggregateRating": {
                    "@type": "AggregateRating",
                    "ratingValue": "4.8",
                    "reviewCount": "150"
                }
            }
        </script>
    <?php endif; ?>
    
    <!-- Page Preloader Styles - Optimized -->
    <style>
        #page-preloader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #1a1a1a 0%, #1f1f1f 50%, #252525 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 999999;
            transition: opacity 0.5s ease, visibility 0.5s;
        }
        
        #page-preloader.fade-out {
            opacity: 0;
            visibility: hidden;
        }
        
        .preloader-content {
            text-align: center;
            animation: fadeInUp 0.6s ease;
        }
        
        .preloader-logo {
            width: 90px;
            height: 90px;
            margin: 0 auto 1.5rem;
            position: relative;
            animation: logoFloat 2.5s ease-in-out infinite;
        }
        
        .preloader-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            filter: drop-shadow(0 0 25px rgba(212, 167, 69, 0.7));
            border-radius: 20px;
            background: linear-gradient(135deg, rgba(212, 167, 69, 0.1), rgba(212, 167, 69, 0.05));
            padding: 8px;
            border: 2px solid rgba(212, 167, 69, 0.4);
        }
        
        .preloader-spinner {
            width: 110px;
            height: 110px;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border: 3px solid rgba(212, 167, 69, 0.15);
            border-top: 3px solid #D4A745;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        .preloader-text {
            color: #D4A745;
            font-size: 1.1rem;
            font-weight: 700;
            letter-spacing: 1.5px;
            margin-top: 1rem;
            text-shadow: 0 0 10px rgba(212, 167, 69, 0.5);
        }
        
        .preloader-dots {
            display: inline-block;
            animation: dots 1.2s steps(3, end) infinite;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes spin {
            to { transform: translate(-50%, -50%) rotate(360deg); }
        }
        
        @keyframes logoFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        @keyframes dots {
            0%, 20% { content: '.'; }
            40% { content: '..'; }
            60%, 100% { content: '...'; }
        }
        
        @media (max-width: 768px) {
            .preloader-logo { width: 75px; height: 75px; }
            .preloader-spinner { width: 95px; height: 95px; }
            .preloader-text { font-size: 1rem; }
        }
    </style>
    
    <!-- Structured Data (JSON-LD) for SEO -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@graph": [
            {
                "@type": "Organization",
                "@id": "<?php echo APP_URL; ?>/#organization",
                "name": "<?php echo APP_NAME; ?>",
                "url": "<?php echo APP_URL; ?>",
                "logo": {
                    "@type": "ImageObject",
                    "@id": "<?php echo APP_URL; ?>/#logo",
                    "url": "<?php echo APP_URL; ?>/favicon.ico",
                    "contentUrl": "<?php echo APP_URL; ?>/favicon.ico",
                    "caption": "<?php echo APP_NAME; ?>"
                },
                "sameAs": [
                    "https://www.facebook.com/gamebox",
                    "https://www.instagram.com/gamebox",
                    "https://twitter.com/gamebox"
                ],
                "contactPoint": {
                    "@type": "ContactPoint",
                    "telephone": "+218-91-234-5678",
                    "contactType": "Customer Service",
                    "areaServed": "LY",
                    "availableLanguage": ["Arabic", "English"]
                }
            },
            {
                "@type": "WebSite",
                "@id": "<?php echo APP_URL; ?>/#website",
                "url": "<?php echo APP_URL; ?>",
                "name": "<?php echo APP_NAME; ?>",
                "description": "منصة احترافية لخدمات التواصل الاجتماعي والألعاب في ليبيا",
                "publisher": {
                    "@id": "<?php echo APP_URL; ?>/#organization"
                },
                "potentialAction": {
                    "@type": "SearchAction",
                    "target": {
                        "@type": "EntryPoint",
                        "urlTemplate": "<?php echo APP_URL; ?>/catalog.php?q={search_term_string}"
                    },
                    "query-input": "required name=search_term_string"
                },
                "inLanguage": "ar-LY"
            }
            <?php if (isset($structuredData)): ?>
            ,<?php echo json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
            <?php endif; ?>
        ]
    }
    </script>
    
    <?php if (isset($breadcrumbSchema) && !empty($breadcrumbSchema)): ?>
    <!-- Breadcrumb Schema -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "BreadcrumbList",
        "itemListElement": <?php echo json_encode($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
    }
    </script>
    <?php endif; ?>
</head>

<body>
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-PQXRBX4K"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->
    
    <!-- Page Preloader - Show only on first visit -->
    <div id="page-preloader">
        <div class="preloader-content">
            <div class="preloader-logo">
                <img src="/favicon.ico" alt="<?php echo APP_NAME; ?>" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-size=%2240%22 fill=%22%23D4A745%22%3EG%3C/text%3E%3C/svg%3E'">
                <div class="preloader-spinner"></div>
            </div>
            <div class="preloader-text">
                <?php echo APP_NAME; ?><span class="preloader-dots">...</span>
            </div>
        </div>
    </div>
    
    <script>
        // Preloader - Show only on first visit
        (function() {
            var preloader = document.getElementById('page-preloader');
            
            // Check if user has visited before
            var hasVisited = localStorage.getItem('hasVisited');
            
            function hidePreloader() {
                setTimeout(function() {
                    preloader.classList.add('fade-out');
                    setTimeout(function() { 
                        preloader.remove(); 
                        // Mark as visited
                        localStorage.setItem('hasVisited', 'true');
                    }, 500);
                }, hasVisited ? 300 : 1200); // Faster on return visits
            }
            
            // Hide immediately if already visited
            if (hasVisited) {
                preloader.style.display = 'none';
            } else {
                if (document.readyState === 'complete') hidePreloader();
                else window.addEventListener('load', hidePreloader);
            }
        })();
    </script>

    <!-- Top Actions Bar -->
    <div class="top-bar">
        <div class="container">
            <nav class="top-actions" dir="rtl">
                <!-- التبويبات الجديدة -->
                <nav class="top-tabs" dir="rtl">
                    <!-- Theme toggle -->
                    <button type="button" class="top-tab" data-theme-toggle aria-label="تبديل الثيم">
                        <span class="icon"><?php echo inline_svg('/assets/svg/theme.svg'); ?></span>
                        <span class="label">الثيم</span>
                    </button>

                    <!-- Home -->
                    <a href="/" class="top-tab" data-route="home" aria-label="الرئيسية">
                        <span class="icon"><?php echo inline_svg('/assets/svg/home.svg'); ?></span>
                        <span class="label">الرئيسية</span>
                    </a>

                    <!-- Leaderboard -->
                    <a href="/leaderboard.php" class="top-tab" data-route="leaderboard" aria-label="المتصدرون">
                        <span class="icon"><?php echo inline_svg('/assets/svg/trophy.svg'); ?></span>
                        <span class="label">المتصدرون</span>
                    </a>
                </nav>

                <!-- الخدمات -->
                <a href="/catalog.php" class="top-action" data-services aria-label="الخدمات">
                    <span class="icon"><?php echo inline_svg('/assets/svg/grid.svg'); ?></span>
                    <span class="label">الخدمات</span>
                </a>

                <?php
                // التحقق من تسجيل الدخول
                $user = Auth::currentUser();
                $isLoggedIn = Auth::is_logged_in();
                ?>

                <?php if ($isLoggedIn): ?>
                    <!-- المحفظة + الرصيد (للمستخدمين المسجلين فقط) -->
                    <a href="/wallet/" class="top-action" data-wallet aria-label="المحفظة">
                        <span class="icon"><?php echo inline_svg('/assets/svg/wallet.svg'); ?></span>
                        <span class="label">المحفظة</span>
                        <span class="badge" id="wallet-balance" aria-live="polite" aria-atomic="true">—</span>
                    </a>

                    <!-- اسم المستخدم -->
                    <a href="/account/" class="top-action" data-account aria-label="حسابي">
                        <span class="icon"><?php echo inline_svg('/assets/svg/user.svg'); ?></span>
                        <span class="label"><?php echo htmlspecialchars($user['name']); ?></span>
                    </a>

                    <!-- تسجيل الخروج -->
                    <a href="/auth/logout.php" class="top-action" data-logout aria-label="تسجيل الخروج">
                        <span class="icon"><?php echo inline_svg('/assets/svg/exit.svg'); ?></span>
                        <span class="label">خروج</span>
                    </a>
                <?php else: ?>
                    <!-- أزرار الدخول والتسجيل (للزوار فقط) -->
                    <a href="/auth/login.php" class="top-action" data-login aria-label="تسجيل الدخول">
                        <span class="icon"><?php echo inline_svg('/assets/svg/login.svg'); ?></span>
                        <span class="label">دخول</span>
                    </a>
                    <a href="/auth/register.php" class="top-action" data-register aria-label="إنشاء حساب">
                        <span class="icon"><?php echo inline_svg('/assets/svg/plus.svg'); ?></span>
                        <span class="label">حساب جديد</span>
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </div>

    <main id="main-content" role="main">

        <?php
        // عرض الإشعارات (مع حماية من الأخطاء)
        try {
            $currentPage = basename($_SERVER['PHP_SELF']);
            $targetAudience = isset($_SESSION['user_id']) ? 'logged_in' : 'guests';
            echo NotificationDisplay::render($targetAudience, $currentPage);
            echo NotificationDisplay::getCSS();
            echo NotificationDisplay::getJavaScript();
        } catch (Exception $e) {
            // تجاهل أخطاء الإشعارات لمنع توقف تحميل الصفحة
            error_log("Notification loading error: " . $e->getMessage());
        }
        ?>

        <!-- Mobile Sidebar (moved to body level for full-screen positioning) -->