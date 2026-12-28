# راهنمای سرویس سرور روبیکا (RubikaWebService)

سرویس اتوماسیون وب روبیکا مبتنی بر Node.js، Playwright و SQLite (`better-sqlite3`) در بستر Docker.

---

## ۱. پیش‌نیازها و ساختار دایرکتوری

مسیرهای مانت‌شده در کانتینر:
- `/app/data`: پایگاه داده SQLite (`rubika.db`) و خروجی‌های دیباگ
- `/app/session`: نشست مرورگر Chromium (حفظ وضعیت لاگین)
- `/app/media`: فایل‌ها و تصاویر دانلودشده از پیام‌های ورودی
- `/app/logs`: فایل‌های `monitor.jsonl`، `container.jsonl` و پوشه `backups`

---

## ۲. پیکربندی و راه‌اندازی (Docker / Dokploy)

### متغیرهای محیطی (`.env`)
```env
PORT=3000
API_KEY=your-secret-api-key
WEBHOOK_URL=https://your-laravel-domain.ir/api/rubika/webhook
WEBHOOK_SECRET=your-webhook-secret
PUBLIC_BASE_URL=https://rubika-api.yourdomain.ir
ALLOWED_MEDIA_EXTENSIONS=.pdf,.jpg,.jpeg,.png,.zip,.dbf,.docx,.xlsx,.txt,.csv
LOG_ROTATE_HOURS=6
LOG_MAX_BACKUPS=28
```

### نمونه `docker-compose.yml` (محیط Production / Dokploy)
```yaml
services:
  rubika-web-api:
    container_name: rubika-web-api
    image: zot.fown.ir/webservice/rubika-web-api:v1.5.0
    restart: unless-stopped
    shm_size: 1gb
    extra_hosts:
      - "host.docker.internal:host-gateway"
    env_file:
      - .env
    environment:
      NODE_ENV: production
      ALLOWED_MEDIA_EXTENSIONS: ".pdf,.jpg,.jpeg,.png,.zip,.dbf,.docx,.xlsx,.txt,.csv"
      LOG_ROTATE_HOURS: "6"
      LOG_MAX_BACKUPS: "28"
    volumes:
      - /hosts/netcoffee/rubika:/app/data
      # اختیاری: برای اعمال پچ روی کدهای JS بدون بیلد مجدد ایمیج
      - /hosts/netcoffee/rubika/src:/app/src:ro
```

### تنظیمات Reverse Proxy (Nginx)
برای جلوگیری از تبدیل پاسخ‌های خطای JSON سرویس به صفحه HTML خطای ۵۰۰ و جلوگیری از تایم‌اوت عملیات Playwright:
```nginx
proxy_intercept_errors off;
proxy_read_timeout 120s;
proxy_connect_timeout 30s;
client_max_body_size 50M;
```

### نکات بیلد و اجرا
- نسخه `playwright` در `package.json` باید دقیقاً برابر با تگ ایمیج در `Dockerfile` باشد.
- هرگز کل مسیر `/app` را مانت نکنید (پوشه `node_modules` داخل ایمیج پوشانده می‌شود).
```bash
# بیلد ایمیج
HTTP_PROXY="" HTTPS_PROXY="" http_proxy="" https_proxy="" docker compose build --no-cache

# اجرا
docker compose up -d --force-recreate

# ری‌استارت پس از ویرایش فایل‌های Bind Mount شده در Production
docker restart rubika-web-api
```

---

## ۳. الگوی نام‌گذاری مخاطبین و دیتابیس SQLite

### الگوی استاندارد مخاطب
تمام مخاطبین با الگوی `[Name] C[ID]` (۴ رقمی) در روبیکا ذخیره می‌شوند (مثال: `حسن C0001`).
- جستجو در روبیکا با نام مخاطب انجام شده و نتیجه با تگ یکتای `C0001` فیلتر می‌شود.
- استخراج شناسه مخاطب از عنوان چت: `/\bC(\d+)$/i`.

### جداول SQLite (`rubika.db`)
- `contacts`: `id`, `phone_number`, `title`, `created_at`, `updated_at`
- `files`: `id`, `name`, `original_name`, `type`, `size`, `contact_id`, `sender`, `caption`, `created_at`
- `logs`: `id`, `time`, `level`, `action`, `message`, `meta`

---

## ۴. مستندات اندپوینت‌ها (REST API)

تمام درخواست‌ها (بجز `/media/*` و `/debug/*`) نیازمند هدر زیر هستند:
```http
X-API-Key: <API_KEY>
```

### وضعیت و احراز هویت (OTP)
| متد | مسیر | ورودی | توضیح |
| :--- | :--- | :--- | :--- |
| `GET` | `/status` | - | بررسی `loggedIn` و `connected` |
| `POST` | `/auth/request-otp` | `{"phone": "09..."}` | ارسال کد تایید (شماره به فرمت `09...` نرمال‌سازی می‌شود؛ در صورت لاگین بودن `already_logged_in` برمی‌گرداند) |
| `POST` | `/auth/submit-otp` | `{"code": "12345"}` | ثبت کد تایید و ورود |

### مخاطبین و مدیریت گفتگو
| متد | مسیر | ورودی | توضیح |
| :--- | :--- | :--- | :--- |
| `GET` | `/contacts` | - | لیست مخاطبین از SQLite |
| `POST` | `/contacts/add` | `{"phone": "09...", "name": "حسن"}` | ثبت در SQLite و افزودن در روبیکا با الگوی `C####` |
| `POST` | `/contacts/search` | `{"phone": "09..."}` | جستجوی مخاطب در روبیکا |
| `POST` | `/contacts/rename` | `{"contact_id": 1, "name": "نام جدید"}` | تغییر نام در روبیکا و SQLite |
| `POST` | `/contacts/delete` | `{"contact_id": 1}` | حذف مخاطب از روبیکا و SQLite |
| `GET` | `/chats` | - | لیست گفتگوهای فعال |
| `GET` | `/chats/unread` | - | لیست گفتگوهای دارای پیام خوانده‌نشده |
| `POST` | `/chats/open` | `{"phone": "09..."}` | باز کردن صفحه چت مخاطب |
| `POST` | `/chats/messages` | `{"phone": "09...", "limit": 20}` | دریافت آخرین پیام‌های چت |
| `POST` | `/chats/clean-input` | `{"phone": "09..."}` | پاک‌سازی متن کادر تایپ |
| `POST` | `/chats/send-drafted` | `{"phone": "09..."}` | ارسال متن پیش‌نویس باقی‌مانده در کادر تایپ |
| `POST` | `/chats/clear-history` | `{"contact_id": 1}` | پاک کردن تاریخچه پیام‌های چت |
| `POST` | `/chats/clear-conversion` | `{"contact_id": 1}` | حذف کامل مکالمه |

### ارسال پیام و فایل
| متد | مسیر | ورودی | توضیح |
| :--- | :--- | :--- | :--- |
| `POST` | `/send-message` | `{"phone": "09...", "text": "..."}` | ارسال پیام متنی ساده |
| `POST` | `/messages/send-with-id` | `{"phone": "09...", "text": "...", "trackingId": null}` | ارسال پیام همراه با شناسه رهگیری |
| `POST` | `/messages/status` | `{"phone": "09...", "id": "A1B2C3D4"}` | بررسی وضعیت تحویل (`sent`, `read`, `sending`, `error`, `not_found`) |
| `POST` | `/send-file` | `multipart/form-data` (`phone`, `file`, `caption`) | ارسال فایل یا تصویر |
| `POST` | `/files/send-with-id` | `multipart/form-data` (`phone`, `file`, `caption`, `trackingId`) | ارسال فایل همراه با شناسه رهگیری |

### مدیریت فایل‌های دریافتی
| متد | مسیر | ورودی | توضیح |
| :--- | :--- | :--- | :--- |
| `GET` | `/files` | `?page=1&count=20` | لیست صفحه‌بندی‌شده فایل‌ها (`status`, `base_url`, `files_list`, `count`, `total`, `error`) |
| `GET` | `/files/download/:id` | - | دانلود مستقیم فایل با شناسه SQLite |
| `POST` | `/files/delete` | `{"ids": [1, 2]}` | حذف فایل‌ها از SQLite و دیسک |

### لاگ‌ها و دیباگ
| متد | مسیر | ورودی | توضیح |
| :--- | :--- | :--- | :--- |
| `GET` | `/logs` | `?minutes=10&type=all&limit=500` | دریافت لاگ‌های فایل (`all`, `monitor`, `container`) |
| `GET` | `/logs/system` | `?min=10&limit=500` | دریافت لاگ‌های سیستمی از SQLite |
| `GET` | `/logs/monitor` | `?min=10&limit=500` | دریافت لاگ‌های `monitor.jsonl` |
| `POST` | `/logs/clear` | `{"just_backup": true}` | حذف بکاپ‌ها (در حالت `false` کل لاگ‌ها و جدول `logs` پاک می‌شود) |
| `GET` | `/debug/screenshot` | - | دریافت اسکرین‌شات PNG از وضعیت فعلی مرورگر |

---

## ۵. مکانیزم Webhook

سرویس هر ۳ ثانیه چت‌های خوانده‌نشده را بررسی کرده و در صورت دریافت پیام جدید، درخواست `POST` به `WEBHOOK_URL` با هدر `X-Webhook-Secret` ارسال می‌کند:
```json
{
  "peerId": "حسن C0001",
  "sender": "حسن C0001",
  "text": "متن پیام یا کپشن",
  "media": {
    "fileId": 12,
    "mime": "application/pdf",
    "originalName": "doc.pdf",
    "size": 102400,
    "filename": "uuid.pdf",
    "downloadUrl": "https://rubika-api.yourdomain.ir/media/uuid.pdf"
  },
  "timestamp": "2026-12-28T05:50:00.000Z"
}
```
فایل‌های اجرایی و اسکریپتی (`.exe`, `.sh`, `.php`, `.js`, `.html`, `.svg` و ...) توسط `BLOCKED_EXTENSIONS` مسدود می‌شوند.

---

## ۶. مدیریت خطاها (Error Handling)

- **کد `401 Unauthorized`**: کلید `X-API-Key` نامعتبر است.
- **کد `400 Bad Request`**: پارامترهای اجباری (مانند `phone`، `name` یا `file`) ارسال نشده‌اند.
- **کد `404 Not Found`**: فایل درخواستی در دیتابیس یا دیسک وجود ندارد.
- **کد `500 Internal Server Error`**: خطای اجرایی در Playwright یا دیتابیس؛ متن خطا در فیلد `error` برگردانده می‌شود.
- **دریافت HTML خطای ۵۰۰ به جای JSON**: ناشی از `proxy_intercept_errors on` در Nginx است. برای دیدن خطای واقعی مستقیماً داخل کانتینر تست کنید:
```bash
docker exec rubika-web-api curl -i -X POST http://127.0.0.1:3000/auth/request-otp   -H "Content-Type: application/json"   -H "X-API-Key: <API_KEY>"   -d '{"phone":"09..."}'
```
- **خطای `locator.waitFor: Timeout`**: المان هدف در DOM یافت نشده یا فیلد مخفی (مانند `input[name="phone_country"]`) انتخاب شده است. از `:visible` و `:not([disabled]):not([readonly])` استفاده کنید.
- **خطای `Not logged in` / `Browser is offline`**: نشست روبیکا منقضی شده یا ارتباط سوکت قطع است.

---

## ۷. راهنمای بروزرسانی سرور در صورت تغییر رابط کاربری (UI) روبیکا

در صورت تغییر ساختار DOM یا کلاس‌های CSS در وب‌اپلیکیشن روبیکا:

1. **گرفتن اسکرین‌شات از وضعیت فعلی مرورگر**:
```bash
docker exec rubika-web-api curl -s http://127.0.0.1:3000/debug/screenshot -o /app/data/debug.png
```
2. **اتصال به مرورگر کانتینر با Chrome DevTools** (در محیط توسعه):
   - از طریق `chrome://inspect` به پورت دیباگ کروم متصل شده و DOM زنده را بررسی کنید.
3. **بروزرسانی سلکتورها در `src/rubika.js`**:
   - سلکتورهای عمومی در آبجکت `SELECTORS` ابتدای `src/rubika.js` قرار دارند.
   - سلکتورهای اختصاصی مودال‌ها (`#modal-contact-edit`، `app-confirm-custom`، `div.btn-menu.active`) و صفحه ورود (`requestOtp` / `submitOtp`) داخل متدهای مربوطه قرار دارند.
   - از شناسه‌های داینامیک (مانند `#confirm1000`) پرهیز کرده و از سلکتورهای معنایی و `:visible` استفاده کنید.
4. **اعمال تغییرات بدون بیلد مجدد ایمیج**:
   - فایل‌های پوشه `src` را از طریق Bind Mount (`/hosts/.../src:/app/src:ro`) به کانتینر متصل کنید، فایل `rubika.js` را ویرایش کرده و کانتینر را ری‌استارت کنید:
```bash
docker restart rubika-web-api
```
