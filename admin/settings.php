<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/src/Utils/db.php';
require_once BASE_PATH . '/src/Utils/auth.php';

// Start session and check admin
Auth::startSession();

// Check if admin logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: /admin/login.php');
    exit;
}

$pageTitle = 'إعدادات النظام';
$successMessage = '';
$errorMessage = '';

// إنشاء جدول الإعدادات إذا لم يكن موجوداً
try {
    // Check if table exists
    $tableExists = Database::fetchColumn(
        "SELECT COUNT(*) FROM information_schema.tables 
         WHERE table_schema = DATABASE() 
         AND table_name = 'system_settings'",
        []
    );
    
    if (!$tableExists) {
        // Create new table
        Database::query("CREATE TABLE system_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT,
            setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
            category VARCHAR(50) DEFAULT 'general',
            description TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_category (category),
            INDEX idx_key (setting_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } else {
        // Check if table has correct structure
        $columns = Database::fetchAll(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS 
             WHERE TABLE_SCHEMA = DATABASE() 
             AND TABLE_NAME = 'system_settings'",
            []
        );
        
        $columnNames = array_column($columns, 'COLUMN_NAME');
        
        // If setting_key column doesn't exist, drop and recreate table
        if (!in_array('setting_key', $columnNames)) {
            Database::query("DROP TABLE system_settings");
            Database::query("CREATE TABLE system_settings (
                id INT PRIMARY KEY AUTO_INCREMENT,
                setting_key VARCHAR(100) UNIQUE NOT NULL,
                setting_value TEXT,
                setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
                category VARCHAR(50) DEFAULT 'general',
                description TEXT,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_category (category),
                INDEX idx_key (setting_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }
    
    // إضافة الإعدادات الافتراضية
    $defaultSettings = [
        ['whatsapp_number', '218912345678', 'string', 'contact', 'رقم الواتساب'],
        ['telegram_username', 'yourusername', 'string', 'contact', 'اسم المستخدم تيليجرام (بدون @)'],
        ['profit_percentage', '20', 'number', 'pricing', 'نسبة الربح (%)'],
        ['provider_price_increase', '0', 'number', 'pricing', 'زيادة السعر لكل مزود (LYD)'],
        ['site_name', defined('APP_NAME') ? APP_NAME : 'GameBox', 'string', 'general', 'اسم الموقع'],
        ['min_deposit', '10', 'number', 'wallet', 'الحد الأدنى للإيداع (LYD)'],
        ['max_deposit', '1000', 'number', 'wallet', 'الحد الأقصى للإيداع (LYD)'],
    ];
    
    foreach ($defaultSettings as $setting) {
        Database::query(
            "INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_type, category, description) 
             VALUES (?, ?, ?, ?, ?)",
            $setting
        );
    }
    
    $successMessage = '✅ تم إعداد نظام الإعدادات بنجاح';
} catch (Exception $e) {
    error_log("Settings table error: " . $e->getMessage());
    $errorMessage = '❌ خطأ في إنشاء جدول الإعدادات: ' . $e->getMessage();
}

// معالجة تحديث الإعدادات
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_settings') {
    try {
        foreach ($_POST as $key => $value) {
            if ($key === 'action' || $key === 'csrf_token') continue;
            
            // تحديث الإعداد
                Database::query(
                "UPDATE system_settings SET setting_value = ? WHERE setting_key = ?",
                    [$value, $key]
                );
        }
        
        $successMessage = '✅ تم تحديث الإعدادات بنجاح';
        
        // تسجيل النشاط
        try {
            Database::query(
                "INSERT INTO admin_activity_log (admin_id, action, details) VALUES (?, ?, ?)",
                [$_SESSION['admin_user_id'] ?? 1, 'update_settings', json_encode($_POST)]
            );
        } catch (Exception $e) {
            // Log silently
        }
    } catch (Exception $e) {
        $errorMessage = '❌ حدث خطأ: ' . $e->getMessage();
    }
}

// جلب جميع الإعدادات مجموعة حسب الفئة
try {
    // First check if table exists
    $tableExists = Database::fetchColumn(
        "SELECT COUNT(*) FROM information_schema.tables 
         WHERE table_schema = DATABASE() 
         AND table_name = 'system_settings'",
        []
    );
    
    if (!$tableExists) {
        $errorMessage = '⚠️ جدول الإعدادات غير موجود. سيتم إنشاؤه عند إعادة تحميل الصفحة.';
        $settingsByCategory = [];
    } else {
        $allSettings = Database::fetchAll("SELECT * FROM system_settings");
        
        $settingsByCategory = [];
        foreach ($allSettings as $setting) {
            $cat = $setting['category'] ?? 'general';
            if (!isset($settingsByCategory[$cat])) {
                $settingsByCategory[$cat] = [];
            }
            $settingsByCategory[$cat][] = $setting;
        }
    }
} catch (Exception $e) {
    $settingsByCategory = [];
    $errorMessage = '❌ خطأ في جلب الإعدادات: ' . $e->getMessage();
    error_log("Settings fetch error: " . $e->getMessage());
}

require_once BASE_PATH . '/admin/_layout_header.php';
?>

<link rel="stylesheet" href="<?php echo asset_url('assets/css/pages-harmony.css'); ?>">

<style>
.settings-page {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem 1rem;
}

.settings-category {
    background: var(--card);
    border: 2px solid var(--border);
    border-radius: 16px;
    padding: 2rem;
    margin-bottom: 2rem;
    transition: all 0.3s ease;
}

.settings-category:hover {
    border-color: var(--gold);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
}

.category-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid var(--border);
}

.category-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    background: linear-gradient(135deg, var(--brand), #2a4c9c);
    color: white;
}

.category-title {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--text);
    margin: 0;
}

.settings-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
}

.setting-item {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.setting-label {
    font-size: 0.9375rem;
    font-weight: 600;
    color: var(--text);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.setting-input {
    padding: 0.875rem 1.25rem;
    border: 2px solid var(--border);
    border-radius: 12px;
    background: var(--elev);
    color: var(--text);
    font-size: 1rem;
    transition: all 0.2s ease;
}

.setting-input:focus {
    outline: none;
    border-color: var(--gold);
    box-shadow: 0 0 0 4px rgba(201, 162, 39, 0.15);
    background: var(--card);
}

.setting-description {
    font-size: 0.875rem;
    color: var(--muted);
    margin: 0;
}

.save-button {
    position: sticky;
    bottom: 2rem;
    padding: 1rem 2rem;
    border-radius: 12px;
    background: linear-gradient(135deg, #D6B544, #C9A227);
    color: #000;
    border: none;
    font-weight: 700;
    font-size: 1.125rem;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 16px rgba(201, 162, 39, 0.3);
    width: 100%;
    max-width: 300px;
    margin: 2rem auto 0;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
}

.save-button:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(201, 162, 39, 0.5);
}

.alert-box {
    padding: 1.25rem 1.75rem;
    border-radius: 12px;
    margin-bottom: 2rem;
    border: 2px solid;
    animation: slideInDown 0.3s ease-out;
}

.alert-success {
    background: linear-gradient(135deg, rgba(212, 237, 218, 0.3), rgba(195, 230, 203, 0.3));
    border-color: #28a745;
    color: #155724;
}

.alert-error {
    background: linear-gradient(135deg, rgba(248, 215, 218, 0.3), rgba(245, 198, 203, 0.3));
    border-color: #dc3545;
    color: #721C24;
}

@keyframes slideInDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (max-width: 768px) {
    .settings-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="settings-page">
    <div class="hero-section">
        <h1 class="hero-title">⚙️ إعدادات النظام</h1>
        <p class="hero-subtitle">إدارة إعدادات الموقع، الأسعار، وطرق التواصل</p>
    </div>

    <?php if ($successMessage): ?>
        <div class="alert-box alert-success">
            <?php echo htmlspecialchars($successMessage); ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="alert-box alert-error">
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="action" value="update_settings">
        <?php echo Auth::csrfField(); ?>

        <?php
        $categoryIcons = [
            'general' => '🌐',
            'pricing' => '💰',
            'contact' => '📞',
            'wallet' => '💳',
            'notification' => '🔔'
        ];

        $categoryNames = [
            'general' => 'عام',
            'pricing' => 'التسعير والأرباح',
            'contact' => 'معلومات التواصل',
            'wallet' => 'المحفظة',
            'notification' => 'الإشعارات'
        ];

        foreach ($settingsByCategory as $category => $settings):
        ?>
            <div class="settings-category">
                <div class="category-header">
                    <div class="category-icon">
                        <?php echo $categoryIcons[$category] ?? '⚙️'; ?>
                    </div>
                    <h2 class="category-title">
                        <?php echo $categoryNames[$category] ?? $category; ?>
                    </h2>
                </div>

                <div class="settings-grid">
                    <?php foreach ($settings as $setting): ?>
                        <div class="setting-item">
                            <label class="setting-label" for="<?php echo htmlspecialchars($setting['setting_key']); ?>">
                                <?php echo htmlspecialchars($setting['description'] ?? $setting['setting_key']); ?>
                            </label>

                            <?php if ($setting['setting_type'] === 'boolean'): ?>
                                <select 
                                    id="<?php echo htmlspecialchars($setting['setting_key']); ?>"
                                    name="<?php echo htmlspecialchars($setting['setting_key']); ?>"
                                    class="setting-input"
                                >
                                    <option value="0" <?php echo $setting['setting_value'] == '0' ? 'selected' : ''; ?>>معطل</option>
                                    <option value="1" <?php echo $setting['setting_value'] == '1' ? 'selected' : ''; ?>>مفعل</option>
                                </select>
                            <?php elseif ($setting['setting_type'] === 'number'): ?>
                                <input 
                                    type="number"
                                    step="0.01"
                                    id="<?php echo htmlspecialchars($setting['setting_key']); ?>"
                                    name="<?php echo htmlspecialchars($setting['setting_key']); ?>"
                                    value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                    class="setting-input"
                                >
                            <?php else: ?>
                                <input 
                                    type="text"
                                    id="<?php echo htmlspecialchars($setting['setting_key']); ?>"
                                    name="<?php echo htmlspecialchars($setting['setting_key']); ?>"
                                    value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                    class="setting-input"
                                >
                            <?php endif; ?>

                            <?php if (!empty($setting['description'])): ?>
                                <p class="setting-description">
                                    آخر تحديث: <?php echo date('Y-m-d H:i', strtotime($setting['updated_at'])); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <button type="submit" class="save-button">
            <span>💾</span>
            حفظ جميع التغييرات
        </button>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide success/error messages after 5 seconds
    const alerts = document.querySelectorAll('.alert-box');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });

    // Confirm before leaving if form has changes
    const form = document.querySelector('form');
    let formChanged = false;

    form.addEventListener('change', () => {
        formChanged = true;
    });

    form.addEventListener('submit', () => {
        formChanged = false;
    });

    window.addEventListener('beforeunload', (e) => {
        if (formChanged) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
});
</script>

<?php require_once BASE_PATH . '/admin/_layout_footer.php'; ?>
