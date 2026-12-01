# نظام بترو فليت (PetroFleet) — URCA Solutions
### نظام متكامل لإدارة ومراقبة تموين أساطيل السيارات بالوقود (Laravel 12 Unified Project)
**إعداد: URCA - م. عبدالهادي العدوي | مخصص لـ: أستاذ علي - محطة بترومين أجا**

---

## 1. هيكل المشروع الموحد (`d:\projects\station`)
تم توحيد كافة ملفات النظام (الـ Backend API، لوحة التحكم والويب بورتال، محاكي جهاز العامل POS، التوثيق الفني، والعرض التقديمي) داخل مشروع **Laravel 12** واحد متكامل:

- `app/Http/Controllers/` — متحكمات النظام (`AuthController`, `SuperAdminController`, `CompanyController`, `FuelingController`).
- `app/Http/Middleware/` — طبقات الحماية وعزل الشركات (`CheckRole`, `ScopeTenantCompany`).
- `app/Models/` — نماذج Eloquent للجداول العلائقية الاثني عشر.
- `app/Services/` — خدمات التشفير والحساب الجغرافي (`NfcCryptoService`, `HaversineService`).
- `routes/web.php` و `routes/api.php` — مسارات الويب والـ RESTful API (`/api/v1/*`).
- `resources/views/` — واجهات العرض (`welcome.blade.php`, `dashboard.blade.php`).
- `public/` — الأصول وصفحات الويب المستقلة:
  - `public/app.js` & `public/style.css` — منطق لوحة التحكم ومحاكي جهاز الـ POS.
  - `public/presentation.html` — العرض التقديمي للعميل (ثيم أبيض مع أزرق كوبالت ولبني، خط Arial، بالعملة المصرية ج.م).
  - `public/docs.html` — التوثيق البرمجي والمعماري الكامل.
- `database/init_schema.sql` — مخطط قاعدة بيانات MySQL (`fleet_fuel_db`).
- `tests/test_laravel_flow.js` — سكريبت التحقق والاختبار الآلي الشامل.

---

## 2. تشغيل النظام

```powershell
cd d:\projects\station
php artisan serve --port=8000
```

### الروابط المباشرة بعد التشغيل:
- **بوابة الدخول والنظام**: `http://127.0.0.1:8000/`
- **لوحة التحكم ومحاكي الـ POS**: `http://127.0.0.1:8000/dashboard`
- **العرض التقديمي للعميل (أ. علي - محطة بترومين أجا)**: `http://127.0.0.1:8000/presentation.html`
- **التوثيق الفني (DOCS HTML)**: `http://127.0.0.1:8000/docs.html`
- **فحص صحة الخادم والقاعدة (Health Check)**: `http://127.0.0.1:8000/api/v1/health`

---

## 3. حسابات الاختبار والتجربة

| الدور (Role) | اسم المستخدم | كلمة المرور |
| :--- | :--- | :--- |
| **صاحب النظام (Super Admin)** | `admin` | `admin123` |
| **مدير شركة النور (Prepaid)** | `alnoor_admin` | `password123` |
| **مدير أوراسكوم (Postpaid)** | `orascom_admin` | `password123` |
| **عامل محطة بترومين أجا (POS)** | `attendant_tagamoa` | `station123` |

---

## 4. تشغيل اختبارات التحقق الآلية

```powershell
cd d:\projects\station
node tests/test_laravel_flow.js
```

## 5. الأدوار والصلاحيات

يستخدم المشروع مكتبة **Spatie Laravel Permission** لإدارة RBAC. بعد تثبيت الاعتماديات، أنشئ جداول المكتبة وحمّل الأدوار والصلاحيات وحسابات التجربة:

```powershell
composer install
php artisan migrate --force
php artisan db:seed
```

الأدوار والصلاحيات معرفة في `database/seeders/DatabaseSeeder.php`. حماية المسارات تعتمد على أدوار وصلاحيات Spatie في Middleware، بينما يستمر `company_id` و`station_id` بتحديد نطاق بيانات كل مستخدم.
