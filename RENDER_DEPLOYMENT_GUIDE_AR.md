# دليل تشغيل Staging على Render — eDoc

تاريخ التجهيز: 2026-12-01  
المستودع: https://github.com/shahdtarraf/edoc-appointment-system  
الفرع: `phase-1-security-fixes`  
Blueprint: `render.yaml`

هذا الدليل لنسخة **عامة Staging** يمكن مشاركة رابطها. ليست بيئة الإنتاج، وليست Demo المحلية على `127.0.0.1`.

---

## 1. نظرة عامة

ثلاث خدمات Docker على Render (خطة Free):

| الخدمة | الدور | Health |
|---|---|---|
| `edoc-web-staging` | PHP eDoc | `/health.php` |
| `edoc-specialty-staging` | توصية التخصص F01 | `/health` |
| `edoc-assistant-staging` | المساعد F02 | `/health` |

Feature 03 (عدم الحضور) **لا تُنشر**. تبقى على الجهاز المحلي فقط.

قاعدة البيانات: MySQL/MariaDB **منفصلة** عن Aiven الإنتاج وعن `SQL_Database_edoc_demo`. Render لا يوفّر MySQL مجانياً داخل المنصة.

خطة Free: الخدمة تنام بعد نحو 15 دقيقة خمول، ثم تستيقظ ببطء عند أول طلب. ليست ضمان 24/7.

---

## 2. حساب Render وربطه بـ GitHub

1. افتحي https://dashboard.render.com وسجّلي بحسابك.
2. New → Blueprint.
3. اربطي GitHub واسمحي للمستودع `shahdtarraf/edoc-appointment-system`.
4. اختاري الفرع **`phase-1-security-fixes`**.
5. ملف Blueprint: `render.yaml`.
6. راجعي ظهور **ثلاث خدمات فقط**. إن ظهرت خدمة noshow ألغي الإنشاء.

إذا طلب Render بطاقة رغم Free: هذا عائق حساب. لا تتخطّيه من هنا ولا توافقي على تكلفة دون قرارك.

---

## 3. قاعدة Staging

لا تستخدمي مشروع Aiven الخاص بالإنتاج. Aiven أوقف الطبقة المجانية الجديدة لـ MySQL ([المصدر](https://aiven.io/free-mysql-database-retired)).

خيار مجاني متوافق مع بروتوكول MySQL وTLS: **TiDB Cloud Starter** — حتى 5 نسخ لكل منظمة ضمن الحصة، ويتطلب TLS. الوثائق: https://docs.pingcap.com/tidbcloud/select-cluster-tier/?plan=starter

خطوات عامة:

1. أنشئي مشروعاً جديداً باسم واضح مثل `edoc-staging`.
2. أنشئي قاعدة/مستخدماً **جديداً**، ليس حساب الإنتاج.
3. فعّلي الوصول العام/SSL حسب تعليمات المزود حتى يصل Render.
4. انسخي المضيف والمنفذ والاسم والمستخدم إلى لوحة Render (ليس إلى المحادثة).
5. استوردي المخطط:

```text
database/staging_schema_only.sql
database/staging_specialties.sql
```

من عميل MySQL لديك (مثال):

```powershell
mysql -h HOST -P PORT -u USER -p --ssl-mode=REQUIRED DBNAME < database/staging_schema_only.sql
mysql -h HOST -P PORT -u USER -p --ssl-mode=REQUIRED DBNAME < database/staging_specialties.sql
```

لا تستوردي `demo_seed.sql` ولا أي ملف فيه حسابات Demo.

---

## 4. متغيرات البيئة

التفاصيل في `RENDER_ENVIRONMENT_VARIABLES_AR.md`.

بعد Live لـ F01 وF02 انسخي رابط كل خدمة إلى PHP:

- `AI_SERVICE_URL` = `https://edoc-specialty-staging.onrender.com` (الرابط الفعلي من اللوحة)
- `ASSISTANT_URL` = رابط F02 الفعلي

ثم أعدي Deploy لـ `edoc-web-staging` أو Restart.

---

## 5. أول حساب إدارة (ليس عاماً)

لا توجد صفحة عامة لإنشاء Admin. من Render Shell لخدمة PHP بعد اتصال القاعدة:

```bash
STAGING_ADMIN_EMAIL='you@example.com' STAGING_ADMIN_PASSWORD='choose-a-long-password' php /usr/local/bin/edoc-bootstrap-admin.php
```

التسجيل من الموقع ينشئ **مريضاً فقط**. الأطباء يُضافون لاحقاً من لوحة الإدارة.

---

## 6. Deploy والحالة

1. Apply Blueprint.
2. انتظري Build لكل خدمة حتى Live.
3. Logs: الخدمة → Logs.
4. بعد تحديث GitHub على نفس الفرع، Auto-Deploy إن كان مفعّلاً في `render.yaml`.

اختبار صحة (بعد لصق الروابط الحقيقية):

```powershell
powershell -ExecutionPolicy Bypass -File scripts\verify_render_staging.ps1 -PhpUrl https://PHP-HOST -SpecialtyUrl https://F01-HOST -AssistantUrl https://F02-HOST
```

---

## 7. ما يُختبر يدوياً بعد Live + قاعدة

- `/health.php` يظهر `"database":true`
- F01 `/health` يظهر `model_loaded`
- F02 `/health` يظهر `documents`
- تسجيل مريض جديد
- دخول إدارة بعد bootstrap
- إضافة طبيب وجلسة ثم حجز من مريض

لا تستخدمِ كلمة مرور Demo المحلية على النسخة العامة.

---

## 8. استكشاف الأخطاء

| العرض | السبب المحتمل |
|---|---|
| Build فشل F01 OOM | ذاكرة Free (~512MiB) قد لا تكفي لـ sklearn؛ لا تُرفع الخطة من هنا |
| PHP Live لكن database false | متغيرات DB أو SSL أو الجدار الناري للمزود |
| 401 على /recommend | التوكن غير متطابق بين PHP وF01 |
| المساعد لا يرد | `ASSISTANT_URL` أو التوكن |
| نوم طويل | Free spin-down؛ انتظري دقيقة بعد أول طلب |
| الملفات المرفوعة اختفت | قرص الحاوية مؤقت |

---

## 9. قيود Free والنسخ الاحتياطي

- Spin-down بعد ~15 دقيقة خمول.
- لا تخزين دائم داخل الخدمة.
- Backup القاعدة من لوحة مزود MySQL/TiDB، ليس من Render Free.
- لإيقاف النسخة: Suspend الخدمات الثلاث في Render عند انتهاء الحاجة.

---

## 10. ما لا يُفعل

- لا تربطي إنتاج Aiven.
- لا ترفعي Feature 03.
- لا تضعي أسراراً في Git.
- لا تغيّري الخطة إلى مدفوعة دون موافقة صريحة.
