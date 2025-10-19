<?php
/**
 * Performance Dashboard for Admin Panel
 * Monitor catalog and site-wide performance metrics
 */

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/src/Utils/auth.php';
require_once BASE_PATH . '/src/Utils/PerformanceLogger.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: /admin/login.php');
    exit;
}

$pageTitle = 'لوحة الأداء';

// Get performance summary
$hours = isset($_GET['hours']) ? intval($_GET['hours']) : 24;
$summary = PerformanceLogger::getPerformanceSummary($hours);

require_once BASE_PATH . '/admin/_layout_header.php';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="mb-0">📊 لوحة مراقبة الأداء</h3>
                    <div class="btn-group">
                        <a href="?hours=1" class="btn btn-sm <?php echo $hours == 1 ? 'btn-primary' : 'btn-outline-primary'; ?>">آخر ساعة</a>
                        <a href="?hours=6" class="btn btn-sm <?php echo $hours == 6 ? 'btn-primary' : 'btn-outline-primary'; ?>">آخر 6 ساعات</a>
                        <a href="?hours=24" class="btn btn-sm <?php echo $hours == 24 ? 'btn-primary' : 'btn-outline-primary'; ?>">آخر 24 ساعة</a>
                        <a href="?hours=168" class="btn btn-sm <?php echo $hours == 168 ? 'btn-primary' : 'btn-outline-primary'; ?>">آخر أسبوع</a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (isset($summary['error'])): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?php echo htmlspecialchars($summary['error']); ?>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <!-- Total Requests -->
                            <div class="col-md-3 mb-3">
                                <div class="card bg-primary text-white h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="text-white-50 mb-2">إجمالي الطلبات</h6>
                                                <h2 class="mb-0"><?php echo number_format($summary['total_requests']); ?></h2>
                                            </div>
                                            <div class="fs-1 opacity-50">
                                                <i class="fas fa-chart-line"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Average Load Time -->
                            <div class="col-md-3 mb-3">
                                <div class="card bg-success text-white h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="text-white-50 mb-2">متوسط وقت التحميل</h6>
                                                <h2 class="mb-0"><?php echo $summary['avg_load_time']; ?>ms</h2>
                                            </div>
                                            <div class="fs-1 opacity-50">
                                                <i class="fas fa-tachometer-alt"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Cache Hit Rate -->
                            <div class="col-md-3 mb-3">
                                <div class="card bg-info text-white h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="text-white-50 mb-2">معدل نجاح الكاش</h6>
                                                <?php 
                                                $totalCache = $summary['total_cache_hits'] + $summary['total_cache_misses'];
                                                $hitRate = $totalCache > 0 ? round(($summary['total_cache_hits'] / $totalCache) * 100, 1) : 0;
                                                ?>
                                                <h2 class="mb-0"><?php echo $hitRate; ?>%</h2>
                                            </div>
                                            <div class="fs-1 opacity-50">
                                                <i class="fas fa-database"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Max Load Time -->
                            <div class="col-md-3 mb-3">
                                <div class="card bg-warning text-dark h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="text-dark-50 mb-2">أقصى وقت تحميل</h6>
                                                <h2 class="mb-0"><?php echo $summary['max_load_time']; ?>ms</h2>
                                            </div>
                                            <div class="fs-1 opacity-50">
                                                <i class="fas fa-exclamation-circle"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Performance Details -->
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">📈 إحصائيات الأداء</h5>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-sm">
                                            <tbody>
                                                <tr>
                                                    <td><strong>أسرع تحميل:</strong></td>
                                                    <td class="text-end text-success"><?php echo $summary['min_load_time']; ?>ms</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>أبطأ تحميل:</strong></td>
                                                    <td class="text-end text-danger"><?php echo $summary['max_load_time']; ?>ms</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>متوسط التحميل:</strong></td>
                                                    <td class="text-end text-primary"><?php echo $summary['avg_load_time']; ?>ms</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">💾 إحصائيات الكاش</h5>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-sm">
                                            <tbody>
                                                <tr>
                                                    <td><strong>نجاحات الكاش:</strong></td>
                                                    <td class="text-end text-success"><?php echo number_format($summary['total_cache_hits']); ?></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>إخفاقات الكاش:</strong></td>
                                                    <td class="text-end text-warning"><?php echo number_format($summary['total_cache_misses']); ?></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>معدل النجاح:</strong></td>
                                                    <td class="text-end text-primary"><?php echo $hitRate; ?>%</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Recommendations -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">💡 توصيات التحسين</h5>
                                    </div>
                                    <div class="card-body">
                                        <ul class="mb-0">
                                            <?php if ($summary['avg_load_time'] > 500): ?>
                                                <li class="text-warning">⚠️ متوسط وقت التحميل مرتفع (<?php echo $summary['avg_load_time']; ?>ms). يُنصح بتحسين الاستعلامات أو زيادة مدة الكاش.</li>
                                            <?php else: ?>
                                                <li class="text-success">✅ متوسط وقت التحميل ممتاز (<?php echo $summary['avg_load_time']; ?>ms).</li>
                                            <?php endif; ?>

                                            <?php if ($hitRate < 70): ?>
                                                <li class="text-warning">⚠️ معدل نجاح الكاش منخفض (<?php echo $hitRate; ?>%). يُنصح بزيادة مدة صلاحية الكاش.</li>
                                            <?php else: ?>
                                                <li class="text-success">✅ معدل نجاح الكاش جيد (<?php echo $hitRate; ?>%).</li>
                                            <?php endif; ?>

                                            <?php if ($summary['max_load_time'] > 2000): ?>
                                                <li class="text-danger">🔴 أقصى وقت تحميل مرتفع جداً (<?php echo $summary['max_load_time']; ?>ms). يجب التحقيق في الاستعلامات البطيئة.</li>
                                            <?php endif; ?>

                                            <li class="text-info">ℹ️ إجمالي الطلبات: <?php echo number_format($summary['total_requests']); ?> في آخر <?php echo $hours; ?> ساعة.</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once BASE_PATH . '/admin/_layout_footer.php'; ?>



