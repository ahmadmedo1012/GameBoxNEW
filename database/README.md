# GameBox Database Schema

## نظرة عامة

هذا المجلد يحتوي على ملفات قاعدة البيانات الجديدة لنظام GameBox. تم تصميم قاعدة البيانات لتتماشى مع جميع صفحات ووظائف الموقع الحالي.

## الملفات

### 1. `database_complete.sql`

الملف الرئيسي لقاعدة البيانات يحتوي على:

- جميع الجداول المطلوبة للنظام
- الفهارس لتحسين الأداء
- البيانات الأولية
- العلاقات بين الجداول

### 2. `install.php`

سكريبت التثبيت الرئيسي:

- يمكن تشغيله من المتصفح
- يقوم بإنشاء جميع الجداول
- يدرج البيانات الأولية
- يوفر واجهة رسومية للتثبيت

### 3. `run_migrations.php`

نظام التحديثات التلقائية:

- يتم تشغيله تلقائياً عند زيارة الموقع
- يضيف التحديثات الجديدة تدريجياً
- يحافظ على البيانات الموجودة

## الجداول

### الجداول الأساسية

1. **users** - المستخدمين

   - id, phone, name, password_hash
   - created_at, updated_at

2. **sessions** - جلسات المستخدمين

   - user_id, session_token
   - created_at, expires_at

3. **services_cache** - الخدمات المؤقتة

   - external_id, name, name_ar
   - category, category_ar, group_slug
   - rate_per_1k, rate_per_1k_lyd, rate_per_1k_usd
   - min, max, type, subcategory
   - description, description_ar
   - orders_count, sort_order

4. **orders** - الطلبات

   - external_order_id, service_id, user_id
   - quantity, link, username
   - status, price_lyd, notes
   - provider, external_id

5. **wallets** - المحافظ

   - user_id, balance

6. **wallet_transactions** - معاملات المحفظة
   - user_id, type, amount
   - operator, reference, description
   - status

### الجداول الإضافية

7. **notifications** - الإشعارات

   - title, title_ar, content, content_ar
   - type, priority, is_active
   - show_on_homepage, show_in_header
   - start_date, end_date

8. **notification_views** - مشاهدات الإشعارات

   - notification_id, user_id
   - ip_address, user_agent

9. **providers** - المزوّدين

   - name, slug, api_url, api_key
   - is_active, is_primary
   - balance, currency, settings

10. **exchange_rates** - أسعار الصرف

    - from_currency, to_currency, rate

11. **system_stats** - إحصائيات النظام

    - stat_key, stat_value, stat_type

12. **activity_log** - سجل العمليات
    - user_id, action, description
    - ip_address, user_agent, metadata

## التثبيت

### الطريقة الأولى: التثبيت الكامل (مستحسن للمواقع الجديدة)

1. انتقل إلى: `http://yoursite.com/database/install.php`
2. اتبع التعليمات على الشاشة
3. سيتم إنشاء جميع الجداول والبيانات الأولية

### الطريقة الثانية: التحديث التلقائي (للمواقع الموجودة)

النظام سيقوم بتشغيل التحديثات تلقائياً عند زيارة أي صفحة في الموقع.

## البيانات الأولية

سيتم إدراج البيانات التالية تلقائياً:

- **مزوّد افتراضي**: Peakerr
- **سعر الصرف**: 1 USD = 12 LYD
- **إحصائيات النظام**: قيم افتراضية
- **إشعار ترحيبي**: رسالة ترحيب للمستخدمين

## الميزات

### 1. الأمان

- جميع كلمات المرور مشفرة
- حماية من SQL Injection
- CSRF Protection
- Rate Limiting

### 2. الأداء

- فهارس محسنة للاستعلامات الشائعة
- فهارس مركبة للبحث المعقد
- تحسين استعلامات قاعدة البيانات

### 3. المرونة

- دعم متعدد اللغات (العربية والإنجليزية)
- JSON fields للبيانات المعقدة
- نظام إشعارات مرن
- سجل عمليات شامل

### 4. التوافق

- متوافق مع MySQL 5.7+
- متوافق مع MariaDB 10.2+
- متوافق مع Shared Hosting
- لا يتطلب صلاحيات خاصة

## الصيانة

### النسخ الاحتياطي

```sql
mysqldump -u username -p database_name > backup.sql
```

### استعادة النسخة الاحتياطية

```sql
mysql -u username -p database_name < backup.sql
```

### تحديث الإحصائيات

```php
// في لوحة الإدارة
StatsService::updateSystemStats();
```

## استكشاف الأخطاء

### مشاكل شائعة

1. **خطأ في الاتصال بقاعدة البيانات**

   - تحقق من إعدادات `config/config.php`
   - تأكد من صحة بيانات الاتصال

2. **خطأ في الصلاحيات**

   - تأكد من أن المستخدم لديه صلاحيات CREATE, ALTER, INSERT
   - تجنب استخدام root في الإنتاج

3. **خطأ في الترميز**
   - تأكد من أن قاعدة البيانات تستخدم utf8mb4
   - تحقق من إعدادات charset في الجداول

### سجلات الأخطاء

```php
// في config/config.php
error_log("Database error: " . $e->getMessage());
```

## التحديثات المستقبلية

النظام مصمم ليدعم التحديثات المستقبلية بسهولة:

1. إضافة جداول جديدة
2. تعديل الجداول الموجودة
3. إضافة فهارس جديدة
4. تحديث البيانات

## الدعم

للمساعدة والدعم:

- راجع ملفات النظام في مجلد `src/`
- تحقق من سجلات الأخطاء
- تواصل مع فريق التطوير

---

**ملاحظة**: هذا النظام مصمم خصيصاً لموقع GameBox ويتماشى مع جميع صفحاته ووظائفه.

