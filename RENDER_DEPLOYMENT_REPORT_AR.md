# تقرير تجهيز نشر Render Staging — eDoc

التاريخ: 2026-12-01  
الفرع: `phase-1-security-fixes`  
المستودع: https://github.com/shahdtarraf/edoc-appointment-system

## نتيجة مباشرة

**لم تُنشأ خدمات Live على Render من هذه الجلسة.** لا توجد صلاحية لوحة Render ولا قاعدة Staging جاهزة ببيانات اتصال. المشروع جُهّز للـ Blueprint على GitHub.

Feature 03 لم تُدرج. لم تُستخدم Aiven الإنتاج. لم تُرفع كلمات مرور Demo.

---

## الملفات المفحوصة

- `Dockerfile`، `docker/start-apache.sh`، `docker/edoc-bootstrap-admin.php`
- `AI/feature01_specialty/Dockerfile` + `requirements.txt` + `artifacts/`
- `AI/feature02_assistant/Dockerfile` + `knowledge_base/`
- `render.yaml`
- `.dockerignore`، `.gitignore`
- `health.php`، `connection.php`، عملاء AI
- `create-account.php` (التسجيل يفرض مريضاً)

F01 وF02 كانا متتبعين في Git مسبقاً (بما في ذلك أوزان F01). شجرة Feature 03 و`*.joblib` الخاصة بها غير مدرجة في هذا التجهيز.

`.dockerignore` يستبعد `AI/` من صورة PHP حتى لا تتسرب نماذج F03 إلى خدمة الويب.

---

## تعديلات التجهيز

- PHP: تثبيت امتداد `curl` لاستدعاء F01/F02 على Render.
- `health.php`: HTTP 200 طالما العملية تعمل (حتى ينجح Health Check قبل ضبط القاعدة). حقل `database` يبقى في JSON.
- `render.yaml`: `branch: phase-1-security-fixes` و`autoDeploy: true` للخدمات الثلاث. لا F03. أسرار `sync: false`.
- F01/F02: الاستماع عبر `0.0.0.0` و`PORT`.
- `database/staging_schema_only.sql` + `database/staging_specialties.sql` بلا حسابات.
- Bootstrap إدارة CLI فقط: `/usr/local/bin/edoc-bootstrap-admin.php`.
- أدلة: `RENDER_DEPLOYMENT_GUIDE_AR.md`، `RENDER_ENVIRONMENT_VARIABLES_AR.md`، `scripts/verify_render_staging.ps1`.

---

## Docker Builds (محاكاة سياق Render)

| الصورة | النتيجة | ملاحظة |
|---|---|---|
| PHP `Dockerfile` سياق `.` | نجح محلياً (`edoc-php-staging-test`) | يتضمن curl |
| F01 سياق `AI/feature01_specialty` | نجح (`edoc-f01-staging-test`) | sklearn قد يتجاوز ذاكرة Free (~512MiB) عند التشغيل |
| F02 سياق `AI/feature02_assistant` | نجح (`edoc-f02-staging-test`) | أخف |

Blueprint YAML: ثلاث خدمات Free، بدون MySQL مدفوع داخل Render.

---

## Git وRender Live

يُحدَّث بعد Commit/Push في نفس المهمة إن نجح الدفع.

| البند | الحالة |
|---|---|
| Commit | يُسجَّل بعد الدفع |
| Push إلى `phase-1-security-fixes` | يُسجَّل بعد الدفع |
| إنشاء Blueprint في الحساب | **لم يُنفَّذ** — يحتاج تسجيل الدخول في dashboard.render.com |
| الخدمات الثلاث Live | **لا** |
| روابط عامة | غير متاحة بعد |
| قاعدة Staging | **غير مُنشأة من هنا** — أنشئِ TiDB Cloud Starter أو MySQL منفصل ثم أدخلِ DB_* في اللوحة |

---

## ما الذي يحتاج تدخل المستخدمة

1. حساب Render وربط GitHub وتطبيق Blueprint من `render.yaml`.
2. قاعدة MySQL/MariaDB Staging (مقترح موثّق: TiDB Cloud Starter، TLS إلزامي). ليس إنتاج Aiven.
3. استيراد المخططين تحت `database/`.
4. إدخال التوكنات والروابط في اللوحة (انظر `RENDER_ENVIRONMENT_VARIABLES_AR.md`).
5. إنشاء أول Admin عبر Render Shell وسكربت bootstrap.
6. إن طلب Render بطاقة لخطة Free: عائق حساب، لا يُتجاوز من هنا.

---

## قيود Free

توقف بعد نحو 15 دقيقة خمول؛ أول طلب بعد النوم بطيء. الملفات داخل الحاوية ليست تخزيناً دائماً. F01 قد يفشل OOM على Free دون تغيير الخطة هنا.
