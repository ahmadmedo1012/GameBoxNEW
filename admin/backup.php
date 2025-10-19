<?php
/**
 * نظام النسخ الاحتياطي للبيانات
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Utils/auth.php';
require_once __DIR__ . '/../src/Utils/db.php';

Auth::startSession();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: /admin/login.php');
    exit;
}

$pageTitle = 'النسخ الاحتياطي';
$message = '';
$messageType = '';

// مجلد النسخ الاحتياطية
$backupDir = BASE_PATH . '/backups';
if (!file_exists($backupDir)) {
    mkdir($backupDir, 0755, true);
}

// معالجة إنشاء نسخة احتياطية
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_backup'])) {
    try {
        $timestamp = date('Y-m-d_H-i-s');
        $backupFile = $backupDir . '/backup_' . $timestamp . '.sql';
        
        $conn = Database::connect();
        
        if ($conn instanceof mysqli) {
            $tables = [];
            $result = $conn->query("SHOW TABLES");
            while ($row = $result->fetch_array()) {
                $tables[] = $row[0];
            }
            
            $sqlDump = "-- GameBox Database Backup\n";
            $sqlDump .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
            
            foreach ($tables as $table) {
                // هيكل الجدول
                $result = $conn->query("SHOW CREATE TABLE `{$table}`");
                $row = $result->fetch_array();
                $sqlDump .= "\n\n-- Table: {$table}\n";
                $sqlDump .= "DROP TABLE IF EXISTS `{$table}`;\n";
                $sqlDump .= $row[1] . ";\n\n";
                
                // بيانات الجدول
                $result = $conn->query("SELECT * FROM `{$table}`");
                if ($result->num_rows > 0) {
                    $sqlDump .= "-- Data for table: {$table}\n";
                    while ($row = $result->fetch_assoc()) {
                        $values = array_map(function($val) use ($conn) {
                            return $val === null ? 'NULL' : "'" . $conn->real_escape_string($val) . "'";
                        }, array_values($row));
                        $sqlDump .= "INSERT INTO `{$table}` VALUES (" . implode(', ', $values) . ");\n";
                    }
                    $sqlDump .= "\n";
                }
            }
            
            file_put_contents($backupFile, $sqlDump);
            
            $message = 'تم إنشاء النسخة الاحتياطية بنجاح: ' . basename($backupFile);
            $messageType = 'success';
        } else {
            throw new Exception('نوع اتصال قاعدة البيانات غير مدعوم');
        }
        
    } catch (Exception $e) {
        $message = 'حدث خطأ: ' . $e->getMessage();
        $messageType = 'error';
        error_log("Backup error: " . $e->getMessage());
    }
}

// معالجة حذف نسخة احتياطية
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_backup'])) {
    $filename = $_POST['filename'] ?? '';
    $filepath = $backupDir . '/' . basename($filename);
    
    if (file_exists($filepath) && strpos(basename($filename), 'backup_') === 0) {
        if (unlink($filepath)) {
            $message = 'تم حذف النسخة الاحتياطية بنجاح';
            $messageType = 'success';
        } else {
            $message = 'فشل حذف النسخة الاحتياطية';
            $messageType = 'error';
        }
    }
}

// جلب قائمة النسخ الاحتياطية
$backups = [];
if (is_dir($backupDir)) {
    $files = scandir($backupDir, SCANDIR_SORT_DESCENDING);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && strpos($file, 'backup_') === 0) {
            $filepath = $backupDir . '/' . $file;
            $backups[] = [
                'name' => $file,
                'size' => filesize($filepath),
                'date' => filemtime($filepath)
            ];
        }
    }
}

// إحصائيات قاعدة البيانات
try {
    $conn = Database::connect();
    $dbSize = 0;
    $tableCount = 0;
    $totalRows = 0;
    
    if ($conn instanceof mysqli) {
        $result = $conn->query("SHOW TABLES");
        $tableCount = $result->num_rows;
        
        while ($row = $result->fetch_array()) {
            $table = $row[0];
            $sizeResult = $conn->query("SELECT COUNT(*) as count FROM `{$table}`");
            $sizeRow = $sizeResult->fetch_assoc();
            $totalRows += $sizeRow['count'];
        }
        
        $dbSizeResult = $conn->query("
            SELECT SUM(data_length + index_length) as size 
            FROM information_schema.TABLES 
            WHERE table_schema = '" . DB_NAME . "'
        ");
        $dbSizeRow = $dbSizeResult->fetch_assoc();
        $dbSize = $dbSizeRow['size'] ?? 0;
    }
} catch (Exception $e) {
    error_log("Database stats error: " . $e->getMessage());
}

require_once __DIR__ . '/_layout_header.php';
?>

<!-- رسالة -->
<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?>">
        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<!-- إحصائيات قاعدة البيانات -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue">
            <i class="fas fa-database"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">حجم قاعدة البيانات</div>
            <div class="stat-value"><?php echo number_format($dbSize / 1024 / 1024, 2); ?> MB</div>
        </div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon green">
            <i class="fas fa-table"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">عدد الجداول</div>
            <div class="stat-value"><?php echo number_format($tableCount); ?></div>
        </div>
    </div>

    <div class="stat-card purple">
        <div class="stat-icon purple">
            <i class="fas fa-list"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إجمالي السجلات</div>
            <div class="stat-value"><?php echo number_format($totalRows); ?></div>
        </div>
    </div>

    <div class="stat-card orange">
        <div class="stat-icon orange">
            <i class="fas fa-save"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">النسخ الاحتياطية</div>
            <div class="stat-value"><?php echo number_format(count($backups)); ?></div>
        </div>
    </div>
</div>

<!-- إنشاء نسخة احتياطية -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <i class="fas fa-plus-circle"></i>
            إنشاء نسخة احتياطية جديدة
        </h2>
    </div>
    <div style="padding: 1.5rem;">
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            سيتم إنشاء نسخة احتياطية كاملة لقاعدة البيانات بما في ذلك جميع الجداول والبيانات.
        </div>
        
        <form method="POST" onsubmit="return confirm('هل أنت متأكد من إنشاء نسخة احتياطية؟');">
            <button type="submit" name="create_backup" class="btn btn-primary" style="padding: 0.75rem 2rem;">
                <i class="fas fa-download"></i> إنشاء نسخة احتياطية الآن
            </button>
        </form>
    </div>
</div>

<!-- قائمة النسخ الاحتياطية -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <i class="fas fa-archive"></i>
            النسخ الاحتياطية المحفوظة
        </h2>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>اسم الملف</th>
                    <th>الحجم</th>
                    <th>التاريخ</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($backups)): ?>
                    <tr>
                        <td colspan="4" class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>لا توجد نسخ احتياطية</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($backups as $backup): ?>
                        <tr>
                            <td>
                                <i class="fas fa-file-archive" style="color: var(--primary);"></i>
                                <strong><?php echo htmlspecialchars($backup['name']); ?></strong>
                            </td>
                            <td><?php echo number_format($backup['size'] / 1024, 2); ?> KB</td>
                            <td><?php echo date('Y-m-d H:i:s', $backup['date']); ?></td>
                            <td>
                                <a href="/backups/<?php echo urlencode($backup['name']); ?>" 
                                   class="btn btn-primary btn-sm" 
                                   download>
                                    <i class="fas fa-download"></i> تحميل
                                </a>
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('هل أنت متأكد من حذف هذه النسخة؟');">
                                    <input type="hidden" name="filename" value="<?php echo htmlspecialchars($backup['name']); ?>">
                                    <button type="submit" name="delete_backup" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i> حذف
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ملاحظات مهمة -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <i class="fas fa-exclamation-triangle"></i>
            ملاحظات مهمة
        </h2>
    </div>
    <div style="padding: 1.5rem;">
        <ul style="list-style: none; padding: 0;">
            <li style="padding: 0.5rem 0; border-bottom: 1px solid var(--border);">
                <i class="fas fa-check" style="color: var(--success);"></i>
                قم بإنشاء نسخ احتياطية بشكل دوري (يومياً أو أسبوعياً)
            </li>
            <li style="padding: 0.5rem 0; border-bottom: 1px solid var(--border);">
                <i class="fas fa-check" style="color: var(--success);"></i>
                احفظ النسخ الاحتياطية في مكان آمن خارج السيرفر
            </li>
            <li style="padding: 0.5rem 0; border-bottom: 1px solid var(--border);">
                <i class="fas fa-check" style="color: var(--success);"></i>
                تأكد من إمكانية استرجاع النسخة الاحتياطية قبل حذف القديمة
            </li>
            <li style="padding: 0.5rem 0;">
                <i class="fas fa-check" style="color: var(--success);"></i>
                النسخ الاحتياطية محفوظة في: /backups/
            </li>
        </ul>
    </div>
</div>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>
