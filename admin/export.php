<?php
/**
 * تصدير البيانات إلى Excel/CSV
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

// معالجة التصدير
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['export'])) {
    $table = $_POST['table'] ?? '';
    $format = $_POST['format'] ?? 'csv';
    
    try {
        $data = Database::fetchAll("SELECT * FROM {$table}", []);
        
        if (empty($data)) {
            throw new Exception('لا توجد بيانات للتصدير');
        }
        
        $filename = $table . '_' . date('Y-m-d_H-i-s');
        
        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
            
            $output = fopen('php://output', 'w');
            
            // BOM for UTF-8
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Headers
            fputcsv($output, array_keys($data[0]));
            
            // Data
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
            
            fclose($output);
            exit;
            
        } elseif ($format === 'excel') {
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
            
            echo "\xEF\xBB\xBF"; // BOM for UTF-8
            
            echo "<table border='1'>";
            echo "<tr>";
            foreach (array_keys($data[0]) as $header) {
                echo "<th>" . htmlspecialchars($header) . "</th>";
            }
            echo "</tr>";
            
            foreach ($data as $row) {
                echo "<tr>";
                foreach ($row as $cell) {
                    echo "<td>" . htmlspecialchars($cell) . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
            exit;
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'تصدير البيانات';

require_once __DIR__ . '/_layout_header.php';
?>

<?php if (isset($error)): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<!-- تصدير البيانات -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <i class="fas fa-file-export"></i>
            تصدير البيانات
        </h2>
    </div>
    <div style="padding: 1.5rem;">
        <form method="POST">
            <div class="form-group">
                <label>اختر الجدول</label>
                <select name="table" class="form-control" required>
                    <option value="">-- اختر --</option>
                    <option value="users">المستخدمين</option>
                    <option value="orders">الطلبات</option>
                    <option value="wallet_transactions">معاملات المحفظة</option>
                    <option value="services_cache">الخدمات</option>
                    <option value="providers">المزودين</option>
                </select>
            </div>

            <div class="form-group">
                <label>صيغة التصدير</label>
                <select name="format" class="form-control" required>
                    <option value="csv">CSV</option>
                    <option value="excel">Excel (XLS)</option>
                </select>
            </div>

            <button type="submit" name="export" class="btn btn-primary">
                <i class="fas fa-download"></i> تصدير
            </button>
        </form>
    </div>
</div>

<style>
.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.form-control {
    width: 100%;
    max-width: 500px;
    padding: 0.75rem;
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    font-size: 1rem;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary);
}
</style>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>
