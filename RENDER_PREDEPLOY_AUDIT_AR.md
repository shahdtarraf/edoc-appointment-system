# تدقيق ما قبل النشر اليدوي على Render Free

تاريخ التدقيق: 2026-12-01.

المستودع: `https://github.com/shahdtarraf/edoc-appointment-system`  
الفرع: `phase-1-security-fixes`  
Remote HEAD عند بدء التدقيق: `ed18405`  
هذا الملف لا يحتوي أسراراً ولا كلمات مرور ولا مضيفات كاملة لقاعدة TiDB.

النشر العام **لم يُنفَّذ من هذه الجلسة**. لا توجد صلاحية Render Dashboard هنا.

## 1. Git

- الفرع الحالي: `phase-1-security-fixes` (مطابق للبعيد قبل دفعة إصلاح TLS/Seed).
- لا تُرفع Feature 03 ولا ملفات `.env` ولا كلمات مرور Demo.
- `render.yaml` موجود في المستودع لكنه **ليس طريقة إنشاء الخدمات في هذا الدليل**. الإنشاء يدوي من اللوحة.

## 2. فحص `connection.php` وmysqli TLS

المصدر المعتمد: `doctor-appointment-system/connection.php`.

- القراءة من `/usr/local/etc/edoc-db.php` ثم `getenv` ثم `$_SERVER`.
- `DB_SSL=true` يفعّل فرع `mysqli_init` + `ssl_set` + `MYSQLI_CLIENT_SSL`. هذا **تشفير**، وليس تحققاً من الشهادة بمفرده.
- الخلل السابق: `start-apache.sh` كان يحاول جمع سلسلة الشهادات بـ `openssl s_client -starttls mysql`. TiDB Cloud Starter يستخدم TLS من أول المصافحة (ليس STARTTLS مثل بعض خوادم MySQL)، وشهادته صادرة عن Let's Encrypt حسب [وثائق PingCAP](https://docs.pingcap.com/tidbcloud/secure-connections-to-serverless-clusters/?plan=starter). النتيجة المحتملة: ملف CA فارغ ثم `ssl_set(null,null,null,null,null)` أي قناة مشفّرة **دون تحقق هوية**.
- Dockerfile PHP لم يكن يثبت `ca-certificates` صراحة.

**الإصلاح المنفَّذ في هذه الدفعة:**

1. تثبيت `ca-certificates` في `Dockerfile`.
2. نسخ `/etc/ssl/certs/ca-certificates.crt` إلى `/usr/local/etc/edoc-ca.pem` عند الإقلاع ما لم يُمرَّر `DB_SSL_CA` أو `DB_SSL_CA_FILE`.
3. `ssl_set` مع ملف CA ومجلد `/etc/ssl/certs`.
4. `MYSQLI_OPT_SSL_VERIFY_SERVER_CERT = true` عند توفر الثابت.
5. مهلة الاتصال 20 ثانية.
6. `/health.php` يعيد HTTP 503 إذا فشل `SELECT 1`، مع `"database": false` و`"ca_configured"` دون طباعة المضيف أو كلمة المرور.

صورة PHP الرسمية `php:8.2-apache` تستخدم **mysqlnd**. الامتداد `mysqli` يُثبَّت في Dockerfile.

عزل Demo المحلي: إن كان `DB_NAME=SQL_Database_edoc_demo` أو المستخدم `edoc_demo` على مضيف فيه `tidbcloud`/`amazonaws` يُرفض الاتصال. قاعدة Staging `edoc_demo_staging` **لا** تطابق هذا الاسم، لذلك لن تُحظر.

## 3. اختبار TLS من جهاز المستخدم

لم يُنفَّذ اتصال حقيقي من هذه الجلسة: لا تُستخدم بيانات TiDB السرية هنا.

أمر PowerShell في **جلسة مؤقتة فقط** (لا ملف `.env` متتبع). لا تطبع كلمة المرور:

```powershell
$env:DB_HOST = "<من لوحة TiDB>"
$env:DB_PORT = "4000"
openssl s_client -connect "${env:DB_HOST}:$env:DB_PORT" -servername $env:DB_HOST -brief
```

إن ظهرت `Verification: OK` فالمسار إلى الشهادة العامة سليم من شبكتك (`DB_HOST_REACHABLE` + تحقق TLS على طبقة OpenSSL). هذا ليس بعد اتصال mysqli.

لاختبار اختيار القاعدة دون طباعة السر، بعد تثبيت عميل MySQL محلياً:

```powershell
mysql --host=$env:DB_HOST --port=$env:DB_PORT --user=$env:DB_USER --ssl-mode=VERIFY_IDENTITY --ssl-ca="C:\path\to\isrgrootx1.pem" -e "SELECT DATABASE() AS db, COUNT(*) AS specialties FROM specialties;" $env:DB_NAME
```

النتائج المتوقعة عند النجاح:

- `DB_HOST_REACHABLE`
- `TLS_CONNECTION_SUCCESS`
- `DATABASE_SELECTED` = `edoc_demo_staging`
- `SCHEMA_VERIFIED` = 56 في `specialties`

على Windows حمّلي ISRG Root X1 من Let's Encrypt إن لم يوجد مخزن جذور للعميل. داخل حاوية Debian على Render المسار هو `/etc/ssl/certs/ca-certificates.crt`.

إن فشل OpenSSL من المنزل: تحققي من Public Endpoint ومن IP Access List في TiDB (قد تحتاجين `0.0.0.0/0` للتجربة أو نطاق Render). الفشل من المنزل لا يعني فشل Render إن كانت قائمة IP تسمح بمنصة Render فقط.

## 4. توافق المخطط مع TiDB

`database/staging_schema_only.sql` و`staging_specialties.sql` لا يحتويان على:

- Stored Procedures / Triggers / Events / UDF
- FULLTEXT
- `SKIP LOCKED`
- قيود FOREIGN KEY صريحة (فهارس فقط)

الموجود: `InnoDB`/`utf8mb4`، `AUTO_INCREMENT`، `CREATE TABLE IF NOT EXISTS`، عمود `cancelled_at` مسبقاً.

PHP يستخدم `CURDATE`/`CURTIME`/`NOW`، معاملات، و`SELECT … FOR UPDATE` في `edoc_booking_confirm`. TiDB يدعم القفل التشاؤمي و`FOR UPDATE`. لا يوجد `GET_LOCK`.

`ALTER TABLE … ADD COLUMN IF NOT EXISTS cancelled_at` في `booking.php` آمن على مخططكم لأن العمود موجود مسبقاً.

## 5. منطق الحجز

`includes/booking.php`:

- `begin_transaction`
- قفل الصف `schedule … FOR UPDATE`
- إعادة عدّ المواعيد غير الملغاة
- رفض المقعد الممتلئ
- منع تكرار حجز المريض لنفس الجلسة
- الإلغاء: `cancelled_at = NOW()` للمالك فقط وللجلسات المستقبلية

متوافق مع TiDB ضمن الاستخدام أعلاه. لم يُختبر ضد نسخة TiDB من هذه الجلسة (لا بيانات اتصال في بيئة العمل).

## 6. البذر بعد استيراد الجداول

القاعدة لديكم تحتوي الجداول و56 تخصصاً مسبقاً.

`docker/edoc-staging-seed.php` **لا** يشترط قاعدة بلا جداول:

- إن وُجدت `webuser` لا يعيد استيراد المخطط.
- إن كان `COUNT(specialties) > 0` لا يعيد إدراج التخصصات.
- لا `DROP DATABASE` ولا `TRUNCATE`.
- ينشئ حسابات `@edoc-demo.example` فقط إن كانت غير موجودة، ثم جداول المواعيد إن لم تكن للطبيب جلسات.

شرط التشغيل: `STAGING_SEED_ON_EMPTY=1` و`STAGING_DEMO_PASSWORD` بطول ≥ 12، عند **إقلاع الحاوية** وليس عند كل طلب HTTP.

## 7. Feature 01 / 02 (ملفات الصورة)

- F02: 15 ملف JSON في Git داخل `knowledge_base/`، محمّلة كـ **72** مستنداً. لا LLM إلا إذا ضُبط `ASSISTANT_LLM_URL` و`ASSISTANT_LLM_TOKEN` (لا تضبطيهما على Free).
- F01: `artifacts/` كلها في Git وتشمل `best_model.joblib` (~22.5MB) وvectorizers. `.dockerignore` لا يستثني `artifacts`. `/health` يعيد 503 إن `model_loaded` خطأ.
- لا ملفات صوتية ولا متغيرات Speech في نطاق PHP + F01 + F02.

ذاكرة F01 على 512MB: خطر OOM بسبب sklearn/numpy/scipy مع النموذج الحقيقي. لا تغيير للأوزان. إن قُتل الإقلاع، سجّلي السجل ولا تعلني Live.

## 8. ما أُصلح في هذه الدفعة

- تحقق TLS عبر مخزن جذور النظام بدلاً من STARTTLS غير المناسب لـ TiDB.
- `ca-certificates` في صورة PHP.
- بذر آمن مع مخطط مستورد مسبقاً.
- `/health.php` يعكس فشل القاعدة بـ 503.

## 9. ما لم يُختبر

- اتصال mysqli فعلي بـ TiDB (غياب الأسرار في هذه البيئة).
- بناء Docker على Render.
- استهلاك RAM لـ F01 بعد Live.
- مسار الحجز من متصفح عام.
