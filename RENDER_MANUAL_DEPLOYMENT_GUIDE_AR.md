# دليل النشر اليدوي الكامل على Render Free — eDoc Staging

عرض تعليمي ببيانات اصطناعية. ليست خدمة طبية. لا تستخدمي Blueprint لإنشاء الخدمات في هذا الدليل.

المستودع: `https://github.com/shahdtarraf/edoc-appointment-system`  
الفرع دائماً: `phase-1-security-fixes`  
الخطة دائماً: **Free**  
إن طلب Render بطاقة أو تحققاً إضافياً: **توقفي** ولا تتجاوزي الشاشة.

## البنية

```
المتصفح
   → edoc-web-staging (PHP، جذر المستودع، Dockerfile)
         → TiDB Cloud Starter  edoc_demo_staging  (TLS، منفذ غالباً 4000)
         → https://<F01>/recommend   رأس X-AI-Service-Token
         → https://<F02>/chat        رأس X-Assistant-Token
```

PHP يتصل بـ F01 وF02 عبر **HTTPS العام** (`AI_SERVICE_URL` و`ASSISTANT_URL`)، وليس localhost وليس بالضرورة Private Network (خدمات Free غالباً لا تعتمد على الشبكة الخاصة).

لا تنشري Feature 03.

اختاري **نفس Region** للخدمات الثلاث (مثلاً Frankfurt أو Oregon). إن كانت نسخة TiDB في AWS Frankfurt ففضّلي Frankfurt لتقليل زمن القاعدة.

## الترتيب الإلزامي

1. `edoc-assistant-staging` (F02) — لا يحتاج قاعدة ولا روابط أخوات.
2. `edoc-specialty-staging` (F01) — لا يحتاج قاعدة.
3. `edoc-web-staging` (PHP) — يحتاج TiDB + توكنين + رابطَي F01 وF02.

## توليد التوكنين قبل البدء

في PowerShell، مرتين، واحفظي النتيجتين خارج Git:

```powershell
[Convert]::ToBase64String((1..32 | ForEach-Object { Get-Random -Maximum 256 }) -as [byte[]])
```

- التوكن A → F02 `ASSISTANT_SERVICE_TOKEN` ولاحقاً PHP `ASSISTANT_TOKEN`
- التوكن B → F01 `AI_SERVICE_TOKEN` ولاحقاً PHP `AI_SERVICE_TOKEN`

## شاشات Render المشتركة

Dashboard → **New +** → **Web Service** → وصّلي GitHub إن لم يكن موصولاً → اختاري `shahdtarraf/edoc-appointment-system`.

ثم:

- Branch: `phase-1-security-fixes`
- Runtime: **Docker**
- Instance type: **Free**
- Region: اختاري واحدة وثبّتيها للثلاث

لا تختاري PostgreSQL ولا Persistent Disk.

السجلات: الصفحة الخدمة → **Logs**. الحالة Live تظهر في أعلى الصفحة بعد نجاح البناء وفحص الصحة.

---

## الخدمة 1 — Feature 02

اتبعِ هذا الجدول حرفياً. إن وضعتِ Root Directory على مجلد الميزة، يكون مسار Dockerfile **نسبة إلى ذلك المجلد** حسب Render: القيمة `Dockerfile` وليست المسار الكامل من جذر Git.

| الحقل في اللوحة | القيمة |
|---|---|
| Name | `edoc-assistant-staging` |
| Repository | `edoc-appointment-system` |
| Branch | `phase-1-security-fixes` |
| Runtime | Docker |
| Root Directory | `AI/feature02_assistant` |
| Dockerfile Path | `Dockerfile` |
| Docker Build Context | نفس Root Directory (لا تغيّريه إن ظهر تلقائياً) |
| Health Check Path | `/health` |
| Plan | Free |
| Region | نفس اختيارك للثلاث |

Environment (أضيفي هذه فقط):

| Key | Value |
|---|---|
| `ASSISTANT_SERVICE_TOKEN` | التوكن A |
| `WEB_CONCURRENCY` | `1` |
| `OMP_NUM_THREADS` | `1` |
| `OPENBLAS_NUM_THREADS` | `1` |
| `MKL_NUM_THREADS` | `1` |

لا تضيفي `PORT`. لا تضيفي متغيرات LLM. لا تضيفي ملفات JSON يدوياً؛ `COPY knowledge_base` في Dockerfile ينقلها من Git (15 ملف JSON = 72 مستنداً عند التحميل).

**Deploy Web Service.** راقبي Logs حتى تستمع uvicorn على `0.0.0.0:$PORT`.

نجاح الصحة: HTTP 200 من `/health` مع `"ok": true` و`"documents": 72` تقريباً و`"knowledge_loaded": true`. إن كان 503 فقاعدة المعرفة لم تُحمَّل (سياق بناء خاطئ غالباً).

انسخي من الصفحة **URL** العام، مثال الشكل فقط: `https://edoc-assistant-staging.onrender.com` — بدون شرطة مائلة أخيرة. هذا هو `ASSISTANT_URL` لاحقاً.

---

## الخدمة 2 — Feature 01

| الحقل | القيمة |
|---|---|
| Name | `edoc-specialty-staging` |
| Branch | `phase-1-security-fixes` |
| Runtime | Docker |
| Root Directory | `AI/feature01_specialty` |
| Dockerfile Path | `Dockerfile` |
| Health Check Path | `/health` |
| Plan | Free |
| Region | نفس F02 |

Environment:

| Key | Value |
|---|---|
| `AI_SERVICE_TOKEN` | التوكن B |
| `WEB_CONCURRENCY` | `1` |
| `OMP_NUM_THREADS` | `1` |
| `OPENBLAS_NUM_THREADS` | `1` |
| `MKL_NUM_THREADS` | `1` |
| `NUMEXPR_NUM_THREADS` | `1` |

النموذج داخل الصورة من `COPY artifacts`. لا ترفعي joblib يدوياً إلى Render.

الإقلاع أبطأ من F02 (تحميل sklearn). إن قتلَت المنصة العملية بذاكرة 512MB، السجل سيظهر OOM. لا تصغّري النموذج ولا ترقّي إلى مدفوع دون قرار صريح. لا تعلني الخدمة ناجحة و`/health` يعيد 503.

نجاح الصحة: 200 و`"model_loaded": true` و`"n_specialties": 30`.

انسخي URL العام → هذا `AI_SERVICE_URL`.

---

## الخدمة 3 — PHP

| الحقل | القيمة |
|---|---|
| Name | `edoc-web-staging` |
| Branch | `phase-1-security-fixes` |
| Runtime | Docker |
| Root Directory | **فارغ** (جذر المستودع) |
| Dockerfile Path | `Dockerfile` |
| Health Check Path | `/health.php` |
| Plan | Free |
| Region | نفس الأخوات |

Environment — أدخليها **قبل** أول Deploy إن كانت روابط F01/F02 جاهزة:

| Key | Value |
|---|---|
| `DB_HOST` | من TiDB Connect (Public) |
| `DB_PORT` | `4000` إن كان ذلك منزلك في لوحة TiDB |
| `DB_NAME` | `edoc_demo_staging` |
| `DB_USER` | مستخدم التطبيق |
| `DB_PASSWORD` | من TiDB (Secret) |
| `DB_SSL` | `true` |
| `SESSION_COOKIE_SECURE` | `1` |
| `AI_SERVICE_TIMEOUT` | `90` |
| `AI_SERVICE_TOKEN` | التوكن B |
| `AI_SERVICE_URL` | URL F01 بدون `/` |
| `ASSISTANT_TOKEN` | التوكن A |
| `ASSISTANT_URL` | URL F02 بدون `/` |
| `STAGING_SEED_ON_EMPTY` | `1` |
| `STAGING_DEMO_PASSWORD` | كلمة ≥ 12 حرفاً، Secret، ليست في Git |

لا تضيفي `NOSHOW_URL` ولا `NOSHOW_TOKEN`. لا تستخدمي localhost. لا تعيدي استيراد SQL إن كانت الجداول و56 تخصصاً موجودة؛ البذر يضيف الحسابات فقط.

في TiDB: أبقي Public Endpoint، وحد الإنفاق 0، واسمحي بعناوين Render في IP Access List (أو `0.0.0.0/0` للتجربة مع فهم المخاطر).

`/health.php`: 200 فقط إذا نجح `SELECT 1`. JSON فيه `"database": true` و`"ca_configured": true` دون كلمة المرور. 503 يعني أن PHP لم يتصل بـ TiDB.

بعد أول إقلاع ناجح راقبي Logs لعبارة seed. حسابات البريد الاصطناعية:

- `admin@edoc-demo.example`
- `doctor.gp@edoc-demo.example`
- `doctor.cardio@edoc-demo.example`
- `doctor.derm@edoc-demo.example`
- `patient@edoc-demo.example`

كلمة الدخول هي قيمة `STAGING_DEMO_PASSWORD` فقط.

## اختبارات بعد Live (تنفَّذ عندما تعطيني الروابط الحقيقية)

```text
GET  {PHP}/health.php
GET  {F01}/health
GET  {F02}/health
POST {F01}/recommend   رأس X-AI-Service-Token
POST {F02}/chat        رأس X-Assistant-Token  JSON {"message":"...","role":"p","lang":"ar"}
```

لا PASS قبل هذه الطلبات على العناوين العامة.

## إعادة النشر

أي دفع إلى `phase-1-security-fixes` يعيد البناء إن كان Auto-Deploy مفعّلاً. تغيير متغير بيئة يتطلب Manual Deploy للخدمة المعنية. تحديث رابط F01 بعد إنشائه: عدّلي `AI_SERVICE_URL` في PHP ثم Deploy PHP فقط.

## قيود Free

512MB لكل خدمة، ~0.1 CPU، 750 ساعة تشغيل **لمساحة العمل شهرياً للخدمات الثلاث معاً**، إسبات بعد نحو 15 دقيقة، إيقاظ قد يتجاوز دقيقة، لا قرص دائم. PHP ينتظر حتى 90 ثانية في استدعاء الذكاء الاصطناعي.

## أعطال شائعة

| العرض | السبب | الإجراء |
|---|---|---|
| PHP 503 على `/health.php` | TiDB / TLS / قائمة IP | Logs؛ `DB_SSL=true`؛ لا localhost؛ اسم القاعدة `edoc_demo_staging` |
| F02 `/health` documents=0 | Root Directory خاطئ | يجب `AI/feature02_assistant` وDockerfile `Dockerfile` |
| F01 503 أو قتل العملية | نموذج غير محمّل أو RAM | راجعي أن `artifacts` داخل البناء؛ إن OOM لا تدّعي النجاح |
| 401 من `/recommend` أو `/chat` | توكن غير مطابق | انسخي نفس القيمة بين PHP والخدمة |
| المساعد يعمل بلا توكن | نسيتِ `ASSISTANT_SERVICE_TOKEN` | أضيفيه فوراً |
| لا أطباء في الحجز | البذر لم يعمل | Logs للإقلاع؛ `STAGING_SEED_ON_EMPTY=1` وكلمة ≥ 12؛ `webuser` كانت فارغة من حسابات Demo |

لا توجد بيانات صوتية مطلوبة: لا خدمة Speech في PHP أو F01 أو F02. ملفات النموذج والمعرفة تُنسخ داخل Docker من Git، وليست متغيرات بيئة.
