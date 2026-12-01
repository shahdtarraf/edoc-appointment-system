# متغيرات بيئة Render Staging — eDoc

لا تضع القيم السرية في Git أو في هذا الملف. أدخل الأسرار في لوحة Render فقط.

بعد تطبيق الـ Blueprint تُنسخ روابط HTTPS العامة تلقائياً عبر `fromService` إن نجح المزامنة. إن فشل النسخ، الصقي أصل HTTPS الظاهر في اللوحة (بدون شرطة مائلة أخيرة) يدوياً.

| المتغير | الخدمة | سري؟ | مصدر القيمة | يجب أن يطابق |
|---|---|---|---|---|
| `PORT` | الثلاث خدمات | لا | Render، القيمة في Blueprint `10000` | يستمع الحاوية إلى `0.0.0.0:$PORT` |
| `DB_HOST` | `edoc-web-staging` | نعم نسبياً | لوحة TiDB Cloud Starter (أو مزود MySQL مجاني آخر) | ليس localhost وليس Aiven الإنتاج |
| `DB_PORT` | `edoc-web-staging` | لا | غالباً `4000` لـ TiDB أو `3306` لـ MySQL | — |
| `DB_NAME` | `edoc-web-staging` | لا | اسم قاعدة Staging الجديدة | ليست `SQL_Database_edoc_demo` |
| `DB_USER` | `edoc-web-staging` | نعم نسبياً | مستخدم Staging | ليس `edoc_demo` |
| `DB_PASSWORD` | `edoc-web-staging` | نعم | مزود القاعدة | — |
| `DB_SSL` | `edoc-web-staging` | لا | `true` | TLS للاتصال البعيد |
| `SESSION_COOKIE_SECURE` | `edoc-web-staging` | لا | `1` | HTTPS فقط |
| `AI_SERVICE_URL` | `edoc-web-staging` | لا | `RENDER_EXTERNAL_URL` لـ `edoc-specialty-staging` | أصل HTTPS العام لـ F01 |
| `AI_SERVICE_TIMEOUT` | `edoc-web-staging` | لا | `90` (بين 15 و 120) | مهلة الإيقاظ من الإسبات |
| `AI_SERVICE_TOKEN` | `edoc-web-staging` و`edoc-specialty-staging` | نعم | `generateValue` على F01 ثم نسخ إلى PHP | **نفس القيمة في الخدمتين** |
| `ASSISTANT_URL` | `edoc-web-staging` | لا | `RENDER_EXTERNAL_URL` لـ `edoc-assistant-staging` | أصل HTTPS العام لـ F02 |
| `ASSISTANT_TOKEN` | `edoc-web-staging` | نعم | يُنسخ من `ASSISTANT_SERVICE_TOKEN` | يساوي توكن F02 |
| `ASSISTANT_SERVICE_TOKEN` | `edoc-assistant-staging` | نعم | `generateValue` | يساوي `ASSISTANT_TOKEN` |
| `WEB_CONCURRENCY` | F01 و F02 | لا | `1` | عامل واحد لتوفير الذاكرة |
| `OMP_NUM_THREADS` | F01 و F02 | لا | `1` | — |
| `OPENBLAS_NUM_THREADS` | F01 و F02 | لا | `1` | — |
| `MKL_NUM_THREADS` | F01 و F02 | لا | `1` | — |
| `NUMEXPR_NUM_THREADS` | F01 | لا | `1` | — |
| `STAGING_SEED_ON_EMPTY` | `edoc-web-staging` | لا | `1` | يزرع البيانات فقط إذا كانت `webuser` فارغة |
| `STAGING_DEMO_PASSWORD` | `edoc-web-staging` | نعم | لوحة Render، ≥ 12 حرفاً | تُهشَّر عند أول إقلاع فارغ. لا تُحفظ في Git |

حسابات البذر الاصطناعية (البريد في الدليل، كلمة المرور فقط في Render):

- `admin@edoc-demo.example`
- `doctor.gp@edoc-demo.example`
- `doctor.cardio@edoc-demo.example`
- `doctor.derm@edoc-demo.example`
- `patient@edoc-demo.example`

لا تضبط `NOSHOW_URL` ولا `NOSHOW_TOKEN` ولا أي متغير لـ Feature 03 على Render.
