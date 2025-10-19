<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/src/Utils/db.php';
require_once BASE_PATH . '/src/Utils/auth.php';

Auth::startSession();
$user = Auth::requireLogin();

$pageTitle = 'تعديل الملف الشخصي';
$error = '';
$success = '';

// معالجة النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireCsrf();
    
    // Normalize and validate inputs
    $name = isset($_POST['name']) ? mb_substr(trim($_POST['name']), 0, 100, 'UTF-8') : '';
    $currentPassword = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $newPassword = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    
    // Validation
    if (empty($name)) {
        $error = 'الاسم مطلوب';
    } elseif (mb_strlen($name, 'UTF-8') < 3) {
        $error = 'الاسم يجب أن يكون 3 أحرف على الأقل';
    } elseif (!empty($newPassword)) {
        // تغيير كلمة المرور
        if (empty($currentPassword)) {
            $error = 'كلمة المرور الحالية مطلوبة لتغيير كلمة المرور';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'كلمات المرور الجديدة غير متطابقة';
        } elseif (mb_strlen($newPassword, 'UTF-8') < 6) {
            $error = 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل';
        } else {
            // التحقق من كلمة المرور الحالية
            $userData = Database::fetchOne(
                "SELECT password_hash FROM users WHERE id = ?",
                [$user['id']]
            );
            
            if (!Auth::verifyPassword($currentPassword, $userData['password_hash'])) {
                $error = 'كلمة المرور الحالية غير صحيحة';
            } else {
                $result = Auth::updateProfile($user['id'], $name, $newPassword);
                if ($result['success']) {
                    $success = 'تم تحديث الملف الشخصي وكلمة المرور بنجاح';
                    $user['name'] = $name; // تحديث بيانات الجلسة
                } else {
                    $error = $result['message'];
                }
            }
        }
    } else {
        // تحديث الاسم فقط
        $result = Auth::updateProfile($user['id'], $name);
        if ($result['success']) {
            $success = 'تم تحديث الملف الشخصي بنجاح';
            $user['name'] = $name; // تحديث بيانات الجلسة
        } else {
            $error = $result['message'];
        }
    }
}

require_once BASE_PATH . '/templates/partials/header.php';
?>

<div class="container">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="breadcrumb-nav" style="margin-bottom: 1rem;">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="/account/">حسابي</a></li>
            <li class="breadcrumb-item active" aria-current="page">تعديل الملف الشخصي</li>
        </ol>
    </nav>
    
    <div class="card" style="max-width: 650px; margin: 2rem auto; border-radius: 20px; overflow: hidden; box-shadow: 0 8px 32px rgba(26, 60, 140, 0.15);">
        <!-- Header Section with Unified Theme -->
        <div style="background: linear-gradient(135deg, #0f2557 0%, #1a3c8c 50%, #2a4d9d 100%); padding: 3rem 2rem; text-align: center; color: white; position: relative; overflow: hidden;">
            <!-- Pattern Background -->
            <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: url(&quot;data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E&quot;); opacity: 0.5; z-index: 0;"></div>
            <div style="position: relative; z-index: 1;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">⚙️</div>
                <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.5rem;">تعديل الملف الشخصي</h1>
                <p style="font-size: 1.1rem; opacity: 0.95;">يمكنك تحديث بياناتك الشخصية هنا</p>
            </div>
        </div>
        
        <div class="card-body" style="padding: 2rem;">
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" data-validate>
            <?php echo Auth::csrfField(); ?>
            <div class="form-group">
                <label for="phone" class="form-label">رقم الهاتف</label>
                <input type="tel" 
                       id="phone" 
                       class="form-control" 
                       value="<?php echo htmlspecialchars($user['phone']); ?>"
                       disabled
                       style="background: rgba(255, 255, 255, 0.1); color: var(--text-secondary);">
                <small style="color: var(--text-secondary);">
                    رقم الهاتف غير قابل للتغيير
                </small>
            </div>
            
            <div class="form-group">
                <label for="name" class="form-label">الاسم الكامل</label>
                <input type="text" 
                       id="name" 
                       name="name" 
                       class="form-control" 
                       placeholder="أدخل اسمك الكامل"
                       value="<?php echo htmlspecialchars($user['name']); ?>"
                       required>
            </div>
            
            <div style="border-top: 1px solid var(--border-color); padding-top: 2rem; margin-top: 2rem; background: rgba(26, 60, 140, 0.03); padding: 1.5rem; border-radius: 12px; margin-top: 2rem;">
                <h3 style="color: #d4a745; margin-bottom: 1rem; font-size: 1.25rem; font-weight: 700;">🔐 تغيير كلمة المرور (اختياري)</h3>
                <p style="color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.95rem;">
                    اترك هذه الحقول فارغة إذا كنت لا تريد تغيير كلمة المرور
                </p>
                
                <div class="form-group">
                    <label for="current_password" class="form-label">كلمة المرور الحالية</label>
                    <input type="password" 
                           id="current_password" 
                           name="current_password" 
                           class="form-control" 
                           placeholder="أدخل كلمة المرور الحالية">
                </div>
                
                <div class="form-group">
                    <label for="new_password" class="form-label">كلمة المرور الجديدة</label>
                    <input type="password" 
                           id="new_password" 
                           name="new_password" 
                           class="form-control" 
                           placeholder="6 أحرف على الأقل"
                           minlength="6">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password" class="form-label">تأكيد كلمة المرور الجديدة</label>
                    <input type="password" 
                           id="confirm_password" 
                           name="confirm_password" 
                           class="form-control" 
                           placeholder="أعد إدخال كلمة المرور الجديدة">
                </div>
            </div>
            
            <div class="form-group" style="margin-top: 2rem;">
                <button type="submit" class="btn btn-block" style="background: linear-gradient(135deg, #d4a745, #e4b755); color: #1a1a1a; font-weight: 700; padding: 0.875rem 1.5rem; border-radius: 12px; border: none; font-size: 1rem; box-shadow: 0 4px 15px rgba(212, 167, 69, 0.3); transition: all 0.3s ease;">
                    💾 حفظ التغييرات
                </button>
            </div>
        </form>
        
        <div style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border-color); display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="/account/" class="btn" style="background: rgba(26, 60, 140, 0.1); color: var(--text-primary); border: 1px solid rgba(26, 60, 140, 0.3); padding: 0.75rem 1.5rem; border-radius: 12px; text-decoration: none; font-weight: 600; transition: all 0.3s ease;">
                ← العودة للحساب
            </a>
            <a href="/auth/logout.php" class="btn" onclick="return confirm('هل أنت متأكد من تسجيل الخروج؟')" style="background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); padding: 0.75rem 1.5rem; border-radius: 12px; text-decoration: none; font-weight: 600; transition: all 0.3s ease;">
                🚪 تسجيل الخروج
            </a>
        </div>
        </div>
    </div>
</div>

<script>
// التحقق من تطابق كلمات المرور الجديدة
document.getElementById('confirm_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    
    if (confirmPassword && newPassword !== confirmPassword) {
        showFieldError(this, 'كلمات المرور غير متطابقة');
    } else {
        showFieldError(this, '');
    }
});

document.getElementById('new_password').addEventListener('input', function() {
    const confirmPassword = document.getElementById('confirm_password').value;
    if (confirmPassword) {
        document.getElementById('confirm_password').dispatchEvent(new Event('input'));
    }
});

// التحقق من كلمة المرور الحالية عند الحاجة
document.getElementById('current_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    const currentPassword = this.value;
    
    if (newPassword && !currentPassword) {
        showFieldError(this, 'كلمة المرور الحالية مطلوبة لتغيير كلمة المرور');
    } else {
        showFieldError(this, '');
    }
});

document.getElementById('new_password').addEventListener('input', function() {
    const currentPassword = document.getElementById('current_password');
    if (this.value && !currentPassword.value) {
        currentPassword.dispatchEvent(new Event('input'));
    }
});
</script>

<?php require_once BASE_PATH . '/templates/partials/footer.php'; ?>
