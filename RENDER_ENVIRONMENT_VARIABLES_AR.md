# متغيرات بيئة Render Staging — eDoc

لا تضع القيم السرية في Git أو في هذا الملف. أدخل الأسرار في لوحة Render فقط.

بعد إنشاء الخدمات انسخي روابط HTTPS الظاهرة في اللوحة إلى `AI_SERVICE_URL` و`ASSISTANT_URL` (بدون شرطة مائلة أخيرة).

| المتغير | الخدمة | سري؟ | مصدر القيمة | متى يُدخل | تطابق |
|---|---|---|---|---|---|
| `PORT` | الثلاث خدمات | لا | Render يضبطه عادة على `10000` | تلقائي / Blueprint | — |
| `DB_HOST` | `edoc-web-staging` | نعم نسبياً | لوحة مزود MySQL/MariaDB لـ Staging | بعد إنشاء القاعدة | — |
| `DB_PORT` | `edoc-web-staging` | لا | مزود القاعدة (غالباً 3306 أو 4000 لـ TiDB) | مع القاعدة | — |
| `DB_NAME` | `edoc-web-staging` | لا | اسم قاعدة Staging الجديدة | مع القاعدة | ليست `SQL_Database_edoc_demo` وليست إنتاج Aiven |
| `DB_USER` | `edoc-web-staging` | نعم نسبياً | مزود القاعدة | مع القاعدة | ليس `edoc_demo` |
| `DB_PASSWORD` | `edoc-web-staging` | نعم | مزود القاعدة | مع القاعدة | — |
| `DB_SSL` | `edoc-web-staging` | لا | القيمة `true` | مع Blueprint | — |
| `SESSION_COOKIE_SECURE` | `edoc-web-staging` | لا | القيمة `1` | مع Blueprint | — |
| `AI_SERVICE_URL` | `edoc-web-staging` | لا | أصل HTTPS لـ `edoc-specialty-staging` | بعد أول Deploy لـ F01 | ليس localhost |
| `AI_SERVICE_TIMEOUT` | `edoc-web-staging` | لا | `6` | Blueprint | — |
| `AI_SERVICE_TOKEN` | `edoc-web-staging` و`edoc-specialty-staging` | نعم | ولّدي سلسلة طويلة عشوائية محلياً | قبل اختبار `/recommend` | **نفس القيمة في الخدمتين** |
| `ASSISTANT_URL` | `edoc-web-staging` | لا | أصل HTTPS لـ `edoc-assistant-staging` | بعد أول Deploy لـ F02 | ليس localhost |
| `ASSISTANT_TOKEN` | `edoc-web-staging` | نعم | سلسلة عشوائية مستقلة عن توكن F01 | قبل اختبار المساعد | يساوي `ASSISTANT_SERVICE_TOKEN` |
| `ASSISTANT_SERVICE_TOKEN` | `edoc-assistant-staging` | نعم | نفس قيمة `ASSISTANT_TOKEN` | مع F02 | يساوي `ASSISTANT_TOKEN` |
| `STAGING_ADMIN_EMAIL` | غير مخزَّن في Render للتشغيل اليومي | نعم | اختيارك | فقط عند تشغيل bootstrap عبر Shell | — |
| `STAGING_ADMIN_PASSWORD` | غير مخزَّن دائماً | نعم | كلمة مرور قوية ≥ 12 حرفاً | فقط أثناء bootstrap | ليست كلمة مرور Demo المحلية |

لا تضبط `NOSHOW_URL` ولا `NOSHOW_TOKEN` على Render.

توليد توكن محلي (لا تلصقيه في Git):

```powershell
[Convert]::ToBase64String((1..32 | ForEach-Object { Get-Random -Maximum 256 }) -as [byte[]])
```
