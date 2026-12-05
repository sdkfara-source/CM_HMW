# رسوماتي — متجر منتجات رقمية (OpenCart 4.1.0.4)

متجر «رسوماتي» لبيع المنتجات الرقمية القابلة للتنزيل فقط (رسومات رقمية، قصص رقمية، كتب رقمية)،
مبني على OpenCart 4.1.0.4 مع دعم العربية والإنجليزية وعملتي USD وSYP.

## المحتويات
- `store/` — كود المتجر (OpenCart).
- `storage/` — مجلد التخزين خارج جذر الويب (cache, logs, download, ...).
- `docs/` — التقرير النهائي، قائمة الاختبار، نسخ PDF، وسكربتات إعداد قاعدة البيانات.
- `screenshots/` — لقطات شاشة `2560x1600` للاختبارات.
- `run-local.ps1` — تشغيل MariaDB + خادم PHP المحلي.
- `capture-screen.ps1` — أداة التقاط الشاشة.

## التشغيل المحلي
```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\run-local.ps1 start
```
ثم افتح: `http://127.0.0.1:8080/` (الإدارة: `/admin/`).

## النشر (نسخة حية)

المتجر منشور على استضافة مجانية (InfinityFree): **https://mchmw.gt.tc/**

| العنصر | القيمة |
|---|---|
| PHP | 8.4.28 |
| MySQL | 8 (InfinityFree) |
| جذر الموقع | `htdocs/` = محتوى `store/` |
| التخزين | `htdocs/storage/` محمي بـ `.htaccess` |
| البريد الصادر | معطّل (`config_mail_engine = ''`) لأن الاستضافة المجانية تحجب الإرسال؛ تُسجَّل الطلبات دون إشعارات بريدية |
| PayPal | إضافة **PayPal Checkout Integration 3.2.9** مثبّتة على النسخة الحية (ملفات + جداول + أحداث + صلاحيات)، لكنها **غير مُهيّأة** بعد: لا مفاتيح Client ID/Secret ولم تُفعّل كطريقة دفع |

لإعادة توليد ملفَي الإعداد على أي خادم دون وضع الأسرار في Git:

```bash
APP_URL=https://example.com DB_HOSTNAME=host DB_DATABASE=rasmati \
DB_USERNAME=user DB_PASSWORD=secret php deploy/gen_config_portable.php
```

> إن كان مجلد `storage/` شقيقاً لـ`store/` وليس بداخله (كما في التشغيل المحلي)، مرّر `STORAGE_PATH=/absolute/path/to/storage` مع الأمر نفسه.

> ملاحظة: ملفات Railway (`Dockerfile` و`railway.json`) جاهزة لكنها تحتاج خطة مدفوعة؛ لم تُستخدم في النسخة الحية.

## ملاحظات
- ملفا `store/config.php` و`store/admin/config.php` غير متضمنين في المستودع لأنهما يحويان بيانات اتصال قاعدة البيانات؛ يجب إنشاؤهما على بيئة التشغيل.
- بوابة الدفع المعروضة تجريبية محلية (Sandbox Simulation) وليست تكاملاً حقيقياً مع Stripe/PayPal. إضافة PayPal الرسمية (`paypal.ocmod.zip` 3.2.9) مثبّتة على النسخة الحية لكنها غير مُهيّأة بمفاتيح ولم تُفعّل؛ عند إدخال مفاتيح PayPal من لوحة الإدارة يمكن تفعيلها.
- اسم الإضافة في «Extensions → Installer» هو **PayPal Checkout Integration** بلا رابط خارجي؛ كان `install.json` يعرض «PayPal» ويربط بـ `https://dreamvention.com/`، فكان الضغط على الاسم يخرج من المتجر. صفحة الإعدادات تُفتح من زر التعديل في «Extensions → Payments».
- التنزيل متاح فقط بعد تأكيد الدفع (حالة الطلب `Paid - Download Ready`).
