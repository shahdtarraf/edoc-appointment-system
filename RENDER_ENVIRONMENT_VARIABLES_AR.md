# مصفوفة Environment Variables — نشر يدوي على Render Free

لا تكتبي أسراراً في Git. انسخي القيم في Render → Environment لكل خدمة.

`PORT` يضبطه Render تلقائياً لخدمات Docker. **لا تدخلينه**. الكود يقرأ `os.environ["PORT"]` / `PORT` في Apache.

`RENDER_EXTERNAL_URL` يوفّره Render بعد Live. تستخدمينه **نسخاً يدوياً** إلى PHP كقيمة `AI_SERVICE_URL` و`ASSISTANT_URL` (بدون `/` أخيرة). PHP لا يقرأ `RENDER_EXTERNAL_URL` مباشرة.

لا توجد متغيرات صوتية في هذا النطاق.

## Feature 02 — `edoc-assistant-staging`

| المتغير | سري؟ | إلزامي؟ | مصدر القيمة | تطابق | متى يُدخل |
|---|---|---|---|---|---|
| `ASSISTANT_SERVICE_TOKEN` | نعم | نعم | توليد محلي (انظر الدليل) | **نفس** `ASSISTANT_TOKEN` في PHP | قبل أول Deploy |
| `ASSISTANT_LLM_URL` | نعم نسبياً | لا | اتركيها فارغة | — | لا تدخلينها |
| `ASSISTANT_LLM_TOKEN` | نعم | لا | اتركيها فارغة | — | لا تدخلينها |
| `ASSISTANT_LLM_MODEL` | لا | لا | الافتراضي `local` إن وُجدت URL | — | لا تدخلينها |
| `WEB_CONCURRENCY` | لا | مستحسن | القيمة الثابتة `1` | — | مع الإنشاء |
| `OMP_NUM_THREADS` | لا | مستحسن | `1` | — | مع الإنشاء |
| `OPENBLAS_NUM_THREADS` | لا | مستحسن | `1` | — | مع الإنشاء |
| `MKL_NUM_THREADS` | لا | مستحسن | `1` | — | مع الإنشاء |
| `PORT` | لا | لا | Render تلقائي | — | لا تدخلين |

الكود يقرأ فقط: `ASSISTANT_SERVICE_TOKEN` وثالوث LLM الاختياري. ملفات JSON تدخل الصورة من Git وليست متغيرات.

إن تُرك `ASSISTANT_SERVICE_TOKEN` فارغاً، `/chat` لن يُرفض بـ 401. لذلك هو إلزامي على الإنترنت العام.

## Feature 01 — `edoc-specialty-staging`

| المتغير | سري؟ | إلزامي؟ | مصدر القيمة | تطابق | متى يُدخل |
|---|---|---|---|---|---|
| `AI_SERVICE_TOKEN` | نعم | نعم | توليد محلي مستقل عن توكن F02 | **نفس** `AI_SERVICE_TOKEN` في PHP | قبل أول Deploy |
| `WEB_CONCURRENCY` | لا | مستحسن | `1` | — | مع الإنشاء |
| `OMP_NUM_THREADS` | لا | مستحسن | `1` | — | مع الإنشاء |
| `OPENBLAS_NUM_THREADS` | لا | مستحسن | `1` | — | مع الإنشاء |
| `MKL_NUM_THREADS` | لا | مستحسن | `1` | — | مع الإنشاء |
| `NUMEXPR_NUM_THREADS` | لا | مستحسن | `1` | — | مع الإنشاء |
| `PORT` | لا | لا | Render تلقائي | — | لا تدخلين |

النموذج والـ Vectorizer داخل `artifacts/` في صورة Docker. ليست Environment Variables.

بدون `AI_SERVICE_TOKEN` يعيد `/recommend` الحالة 503 من الوسيط.

## PHP — `edoc-web-staging`

| المتغير | سري؟ | إلزامي؟ | مصدر القيمة | تطابق | متى يُدخل |
|---|---|---|---|---|---|
| `DB_HOST` | نعم نسبياً | نعم | لوحة TiDB Public Endpoint | — | قبل Deploy PHP |
| `DB_PORT` | لا | نعم | عادة `4000` لـ TiDB Starter | — | قبل Deploy PHP |
| `DB_NAME` | لا | نعم | القيمة الثابتة `edoc_demo_staging` | ليست `SQL_Database_edoc` وليست `SQL_Database_edoc_demo` | قبل Deploy PHP |
| `DB_USER` | نعم نسبياً | نعم | مستخدم التطبيق في TiDB | ليس `edoc_demo` | قبل Deploy PHP |
| `DB_PASSWORD` | نعم | نعم | TiDB | — | قبل Deploy PHP |
| `DB_SSL` | لا | نعم | القيمة الثابتة `true` | — | قبل Deploy PHP |
| `DB_SSL_CA` | نعم | لا | محتوى PEM إن لزِم؛ الافتراضي جذور Debian | — | لا تحتاجينها عادة |
| `DB_SSL_CA_FILE` | لا | لا | مسار داخل الحاوية إن استُبدل CA | — | لا تحتاجينها عادة |
| `SESSION_COOKIE_SECURE` | لا | نعم | `1` | — | قبل Deploy PHP |
| `AI_SERVICE_TIMEOUT` | لا | مستحسن | `90` | مهلة إيقاظ F01/F02 | قبل Deploy PHP |
| `AI_SERVICE_TOKEN` | نعم | نعم | نفس توليد F01 | F01 `AI_SERVICE_TOKEN` | مع إنشاء PHP أو فور Live F01 |
| `AI_SERVICE_URL` | لا | نعم للتكامل | `RENDER_EXTERNAL_URL` لـ F01 بدون `/` | أصل HTTPS العام لـ F01 | **بعد** Live F01 |
| `ASSISTANT_TOKEN` | نعم | نعم | نفس توليد F02 | F02 `ASSISTANT_SERVICE_TOKEN` | مع إنشاء PHP أو فور Live F02 |
| `ASSISTANT_URL` | لا | نعم للتكامل | `RENDER_EXTERNAL_URL` لـ F02 بدون `/` | أصل HTTPS العام لـ F02 | **بعد** Live F02 |
| `STAGING_SEED_ON_EMPTY` | لا | نعم لأول بذر | `1` | — | أول إقلاع PHP |
| `STAGING_DEMO_PASSWORD` | نعم | نعم لأول بذر | ≥ 12 حرفاً، لوحة Render فقط | تُهشَّر في القاعدة | أول إقلاع PHP |
| `NOSHOW_URL` | نعم | **ممنوع** | لا تضعيه | — | اتركيه غائباً |
| `NOSHOW_TOKEN` | نعم | **ممنوع** | لا تضعيه | — | اتركيه غائباً |
| `PORT` | لا | لا | Render تلقائي | — | لا تدخلين |

`start-apache.sh` يمرّر إلى Apache: `DB_*` و`AI_*` و`ASSISTANT_*` و`SESSION_COOKIE_SECURE`. لا يكتب `STAGING_DEMO_PASSWORD` في ملف الويب.

## توليد التوكن محلياً (لا تلصقيه في Git)

```powershell
[Convert]::ToBase64String((1..32 | ForEach-Object { Get-Random -Maximum 256 }) -as [byte[]])
```

نفّذي الأمر مرتين: مرة لـ F01 ومرة لـ F02. لا تستخدمي القيمة نفسها للخدمتين.

## ترتيب التعبئة

1. ولّدي توكن F02 وادخليه في `edoc-assistant-staging` ثم انشري F02.
2. ولّدي توكن F01 وادخليه في `edoc-specialty-staging` ثم انشري F01.
3. انسخي رابطَي HTTPS الظاهرين بعد Live.
4. املئي PHP: TiDB + التوكنين + `AI_SERVICE_URL` + `ASSISTANT_URL` + البذر ثم انشري PHP.
5. إن ظهرت الروابط بعد PHP، حدّثي `AI_SERVICE_URL` / `ASSISTANT_URL` وأعيدي Deploy لـ PHP فقط.
