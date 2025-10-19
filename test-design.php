<?php
require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/src/Utils/auth.php';

Auth::startSession();

$pageTitle = 'اختبار التصميم';
$pageDescription = 'صفحة اختبار للتحقق من نظام التصميم الموحد';

require_once BASE_PATH . '/templates/partials/header.php';
?>

<div class="container pt-8 pb-12">
    
    <div class="text-center mb-12">
        <h1 class="text-4xl font-extrabold text-gold mb-4">
            ✅ اختبار نظام التصميم الموحد
        </h1>
        <p class="text-xl text-secondary">
            هذه الصفحة لاختبار جميع مكونات التصميم
        </p>
    </div>

    <!-- Test Hero -->
    <section class="hero mb-12">
        <div class="hero-content">
            <h2 class="hero-title">قسم Hero</h2>
            <p class="hero-subtitle">هذا مثال على قسم البطل</p>
            <div class="hero-actions">
                <a href="#" class="btn btn-primary btn-lg">زر رئيسي</a>
                <a href="#" class="btn btn-outline btn-lg text-white">زر فرعي</a>
            </div>
        </div>
    </section>

    <!-- Test Buttons -->
    <section class="mb-12">
        <h2 class="text-3xl font-bold text-gold mb-6">الأزرار</h2>
        <div class="flex gap-4 flex-wrap">
            <button class="btn btn-primary">زر ذهبي</button>
            <button class="btn btn-secondary">زر أزرق</button>
            <button class="btn btn-outline">زر فارغ</button>
            <button class="btn btn-ghost">زر شبح</button>
            <button class="btn btn-danger">زر خطر</button>
        </div>
        <div class="flex gap-4 flex-wrap mt-4">
            <button class="btn btn-primary btn-sm">صغير</button>
            <button class="btn btn-primary">متوسط</button>
            <button class="btn btn-primary btn-lg">كبير</button>
            <button class="btn btn-primary btn-xl">كبير جداً</button>
        </div>
    </section>

    <!-- Test Cards -->
    <section class="mb-12">
        <h2 class="text-3xl font-bold text-gold mb-6">البطاقات</h2>
        <div class="grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
            <div class="card">
                <h3 class="text-xl font-bold mb-3">بطاقة عادية</h3>
                <p class="text-secondary">هذا مثال على بطاقة عادية</p>
            </div>
            <div class="card card-elevated">
                <h3 class="text-xl font-bold mb-3">بطاقة مرتفعة</h3>
                <p class="text-secondary">بطاقة مع ظل أقوى</p>
            </div>
            <div class="card card-interactive">
                <h3 class="text-xl font-bold mb-3">بطاقة تفاعلية</h3>
                <p class="text-secondary">حرك الماوس فوقي!</p>
            </div>
            <div class="card card-accent-gold">
                <h3 class="text-xl font-bold mb-3">بطاقة ذهبية</h3>
                <p class="text-secondary">مع حد ذهبي</p>
            </div>
        </div>
    </section>

    <!-- Test Forms -->
    <section class="mb-12">
        <h2 class="text-3xl font-bold text-gold mb-6">النماذج</h2>
        <div class="card" style="max-width: 600px;">
            <form>
                <div class="form-group">
                    <label class="label">البريد الإلكتروني</label>
                    <input type="email" class="input" placeholder="name@example.com">
                    <span class="form-helper">سنرسل رمز التحقق إلى بريدك</span>
                </div>
                <div class="form-group">
                    <label class="label">كلمة المرور</label>
                    <input type="password" class="input" placeholder="أدخل كلمة المرور">
                </div>
                <div class="form-group">
                    <label class="label">رسالتك</label>
                    <textarea class="textarea" placeholder="اكتب رسالتك هنا..."></textarea>
                </div>
                <div class="form-group">
                    <label class="label">اختر خياراً</label>
                    <select class="select">
                        <option>خيار 1</option>
                        <option>خيار 2</option>
                        <option>خيار 3</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block">إرسال</button>
            </form>
        </div>
    </section>

    <!-- Test Badges -->
    <section class="mb-12">
        <h2 class="text-3xl font-bold text-gold mb-6">الشارات</h2>
        <div class="flex gap-3 flex-wrap">
            <span class="badge badge-gold">ذهبي</span>
            <span class="badge badge-blue">أزرق</span>
            <span class="badge badge-success">نجاح</span>
            <span class="badge badge-error">خطأ</span>
            <span class="badge badge-warning">تحذير</span>
            <span class="badge badge-info">معلومة</span>
        </div>
    </section>

    <!-- Test Alerts -->
    <section class="mb-12">
        <h2 class="text-3xl font-bold text-gold mb-6">التنبيهات</h2>
        <div class="alert alert-success">
            <div class="alert-icon">✅</div>
            <div class="alert-content">
                <div class="alert-title">نجاح!</div>
                <p>تمت العملية بنجاح</p>
            </div>
        </div>
        <div class="alert alert-error">
            <div class="alert-icon">❌</div>
            <div class="alert-content">
                <div class="alert-title">خطأ!</div>
                <p>حدث خطأ ما</p>
            </div>
        </div>
        <div class="alert alert-warning">
            <div class="alert-icon">⚠️</div>
            <div class="alert-content">
                <div class="alert-title">تحذير!</div>
                <p>يرجى الانتباه</p>
            </div>
        </div>
        <div class="alert alert-info">
            <div class="alert-icon">ℹ️</div>
            <div class="alert-content">
                <div class="alert-title">معلومة</div>
                <p>معلومة مفيدة</p>
            </div>
        </div>
    </section>

    <!-- Test Typography -->
    <section class="mb-12">
        <h2 class="text-3xl font-bold text-gold mb-6">النصوص</h2>
        <div class="card">
            <h1 class="text-4xl font-bold mb-2">عنوان H1</h1>
            <h2 class="text-3xl font-bold mb-2">عنوان H2</h2>
            <h3 class="text-2xl font-bold mb-2">عنوان H3</h3>
            <h4 class="text-xl font-bold mb-2">عنوان H4</h4>
            <p class="text-lg mb-2">نص كبير - Large Text</p>
            <p class="text-base mb-2">نص عادي - Base Text</p>
            <p class="text-sm mb-2">نص صغير - Small Text</p>
            <p class="text-xs">نص صغير جداً - Extra Small Text</p>
        </div>
    </section>

    <!-- Test Colors -->
    <section class="mb-12">
        <h2 class="text-3xl font-bold text-gold mb-6">الألوان</h2>
        <div class="flex gap-4 flex-wrap">
            <div class="card text-center p-6">
                <div class="text-gold text-3xl mb-2">●</div>
                <p class="text-sm">ذهبي</p>
            </div>
            <div class="card text-center p-6">
                <div class="text-blue text-3xl mb-2">●</div>
                <p class="text-sm">أزرق</p>
            </div>
            <div class="card text-center p-6">
                <div class="text-success text-3xl mb-2">●</div>
                <p class="text-sm">نجاح</p>
            </div>
            <div class="card text-center p-6">
                <div class="text-error text-3xl mb-2">●</div>
                <p class="text-sm">خطأ</p>
            </div>
            <div class="card text-center p-6">
                <div class="text-warning text-3xl mb-2">●</div>
                <p class="text-sm">تحذير</p>
            </div>
        </div>
    </section>

    <!-- Test Status -->
    <div class="card card-accent-gold text-center p-8">
        <h2 class="text-2xl font-bold text-gold mb-4">✅ نظام التصميم يعمل بشكل صحيح!</h2>
        <p class="text-secondary">إذا رأيت كل المكونات أعلاه بشكل صحيح، فإن نظام التصميم الموحد يعمل بنجاح</p>
        <div class="mt-6">
            <a href="/" class="btn btn-primary btn-lg">العودة للرئيسية</a>
        </div>
    </div>

</div>

<?php require_once BASE_PATH . '/templates/partials/footer.php'; ?>



