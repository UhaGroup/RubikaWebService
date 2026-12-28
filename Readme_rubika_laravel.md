# راهنمای پکیج لاراول روبیکا (RubikaWS v2.2)

پکیج Composer برای اتصال Laravel 13 (PHP 8.4+) به سرویس `RubikaWebService`.

---

## ۱. نصب و پیکربندی

### افزودن مخزن محلی در `composer.json`
```json
"repositories": [
    {
        "type": "path",
        "url": "packages/RubikaWS"
    }
],
"require": {
    "uha/rubika-ws": "*"
}
```

### نصب و انتشار تنظیمات
```bash
composer update uha/rubika-ws
php artisan vendor:publish --tag=rubika-ws-config
php artisan config:clear
```

### متغیرهای محیطی (`.env`)
```env
RUBIKA_WS_URL=https://rubika-api.yourdomain.ir
RUBIKA_WS_API_KEY=your-secret-api-key
RUBIKA_WS_TIMEOUT=120
RUBIKA_WS_CONNECT_TIMEOUT=10
RUBIKA_WS_RETRY_TIMES=0
RUBIKA_WS_RETRY_SLEEP_MS=500

RUBIKA_WS_WEBHOOK_ENABLED=true
RUBIKA_WS_WEBHOOK_PATH=api/rubika/webhook
RUBIKA_WS_WEBHOOK_SECRET=your-webhook-secret
```

---

## ۲. ورود به حساب روبیکا (Login / OTP)

### دستور تعاملی Artisan
```bash
php artisan rubika:login 09160412752
```
در صورت عدم ارسال شماره به عنوان آرگومان، دستور به صورت تعاملی شماره موبایل و سپس کد تایید (OTP) را دریافت می‌کند.

### ورود از طریق Facade
```php
use RubikaWS\Facades\RubikaWS;

// مرحله ۱: درخواست کد تایید (در صورت لاگین بودن already_logged_in برمی‌گرداند)
RubikaWS::login(phone: '09160412752');

// مرحله ۲: ثبت کد تایید
RubikaWS::login(code: '12345');

// یا استفاده مستقیم از متدهای جداگانه:
RubikaWS::requestOtp('09160412752');
RubikaWS::submitOtp('12345');
```

---

## ۳. متدهای Facade (`RubikaWS\Facades\RubikaWS`)

```php
use RubikaWS\Facades\RubikaWS;
use RubikaWS\Enums\LogType;
```

### وضعیت اتصال
```php
RubikaWS::status();      // ['loggedIn' => bool, 'connected' => bool]
RubikaWS::isLoggedIn();  // bool
RubikaWS::isConnected(); // bool
```

### مدیریت مخاطبین (SQLite + روبیکا)
متدهای دارای `$contactId` هر دو فرمت عددی (`1`) و متنی (`'C0001'`) را می‌پذیرند.
```php
RubikaWS::addContact('09160412752', 'حسن'); // افزودن با الگوی حسن C0001
RubikaWS::contacts();                       // لیست تمام مخاطبین SQLite
RubikaWS::contacts('09160412752');          // جستجوی مخاطب در روبیکا
RubikaWS::searchContact('09160412752');     // جستجوی مستقیم
RubikaWS::renameContact(1, 'مشتری جدید');   // یا 'C0001'
RubikaWS::deleteContact(1);                 // حذف از روبیکا و SQLite (یا 'C0001')
```

### ارسال پیام، فایل و رهگیری وضعیت
```php
// ارسال پیام متنی (پیش‌فرض withId: true)
$res = RubikaWS::sendMsg('09160412752', 'سلام', withId: true, trackingId: null);

// بررسی وضعیت تحویل پیام
RubikaWS::msgStatus('09160412752', $res['trackingId']);

// ارسال فایل و تصویر
RubikaWS::sendFile('09160412752', storage_path('app/doc.pdf'), 'توضیحات', withId: true);
RubikaWS::sendImage('09160412752', storage_path('app/img.jpg'), 'تصویر', withId: true);
```

### مدیریت گفتگوها
```php
RubikaWS::chats();                       // لیست چت‌ها
RubikaWS::unread();                      // چت‌های خوانده‌نشده
RubikaWS::openChat('09160412752');       // باز کردن چت
RubikaWS::messages('09160412752', 20);   // دریافت آخرین پیام‌ها
RubikaWS::cleanInput('09160412752');     // پاک‌سازی کادر تایپ
RubikaWS::sendDrafted('09160412752');    // ارسال متن پیش‌نویس
RubikaWS::clearChatHistory('C0001');     // پاک کردن تاریخچه پیام‌ها (یا 1)
RubikaWS::clearConversion('C0001');      // حذف کامل گفتگو (نام مستعار: clearConversation)
```

### مدیریت فایل‌های دریافتی
```php
// لیست صفحه‌بندی‌شده فایل‌ها
$files = RubikaWS::getListFiles(page: 1, count: 20); // نام مستعار: files()

// دانلود فایل با شناسه SQLite (بازگرداندن باینری و ذخیره اختیاری روی دیسک)
RubikaWS::downloadFile(1, storage_path('app/file.pdf'));

// دانلود مستقیم از URL یا نام فایل
RubikaWS::downloadMedia($url, storage_path('app/media.jpg'));

// حذف فایل‌ها از دیتابیس و دیسک
RubikaWS::deleteFiles([1, 2, 3]);
```

### لاگ‌ها و دیباگ
```php
RubikaWS::getLogs(min: 10, limit: 500);          // لاگ‌های سیستمی SQLite
RubikaWS::getMonitorLogs(min: 10, limit: 500);   // لاگ‌های monitor.jsonl
RubikaWS::logs(h: 6, type: LogType::All);        // لاگ‌های ساعتی فایل‌ها
RubikaWS::logsByMinutes(15, LogType::Container); // لاگ‌های دقیقه‌ای فایل‌ها
RubikaWS::clearLogs(justBackup: true);           // پاک‌سازی بکاپ‌ها یا کل لاگ‌ها
RubikaWS::screenshot(storage_path('app/debug.png'));
```

---

## ۴. صف‌ها (Queued Jobs)

```php
use RubikaWS\Jobs\SendRubikaMessageJob;
use RubikaWS\Jobs\SendRubikaFileJob;

SendRubikaMessageJob::dispatch('09160412752', 'پیام در صف', withId: true);
SendRubikaFileJob::dispatch('09160412752', storage_path('app/file.pdf'), 'کپشن', withId: true);
```

---

## ۵. دریافت Webhook و رویدادها (Events)

روت `POST /api/rubika/webhook` به صورت خودکار توسط `RubikaWSServiceProvider` ثبت شده و هدر `X-Webhook-Secret` را با `hash_equals` اعتبارسنجی می‌کند. پس از دریافت پیام، رویداد `RubikaWS\Events\RubikaMessageReceived` دیسپچ می‌شود.

### نمونه Listener
```php
use RubikaWS\Events\RubikaMessageReceived;

class HandleRubikaMessage
{
    public function handle(RubikaMessageReceived $event): void
    {
        $msg = $event->message;                // DTO: IncomingMessage
        $contactId = $msg->extractContactId(); // استخراج شناسه از الگوی C####
        $text = $msg->text;

        if ($msg->hasMedia()) {
            $fileId = $msg->media->fileId;
            $url = $msg->media->downloadUrl;
        }
    }
}
```

---

## ۶. مدیریت خطاها (Error Handling)

پکیج دو کلاس استثنا ارائه می‌دهد:
- `RubikaWS\Exceptions\RubikaWSException`: خطاهای ارتباطی، HTTP (`4xx`/`5xx`)، کلید نامعتبر، تایم‌اوت سرور، نبود شماره/کد در `login()` و شناسه مخاطب نامعتبر (`Invalid contact ID`).
- `RubikaWS\Exceptions\InvalidMediaException` (زیرکلاس `RubikaWSException`): نبود فایل روی دیسک، عدم دسترسی خواندن، یا پسوند غیرمجاز در `sendImage`.

### نحوه مدیریت در کد
```php
use RubikaWS\Exceptions\InvalidMediaException;
use RubikaWS\Exceptions\RubikaWSException;
use RubikaWS\Facades\RubikaWS;

try {
    RubikaWS::sendImage('09160412752', storage_path('app/img.png'), 'تست');
} catch (InvalidMediaException $e) {
    // خطای فایل محلی پیش از ارسال به سرور
    logger()->warning($e->getMessage());
} catch (RubikaWSException $e) {
    // خطای بازگشتی از سرویس Node.js
    logger()->error($e->getMessage(), [
        'status_code' => $e->statusCode,
        'response' => $e->responseBody,
    ]);
}
```

---

## ۷. نکته درباره تغییرات UI روبیکا

در صورت تغییر رابط کاربری وب‌اپلیکیشن روبیکا، پکیج لاراول نیازی به تغییر کد ندارد و تمام اصلاحات سلکتورها در سمت سرور (`src/rubika.js`) انجام می‌شود. برای عیب‌یابی سریع از سمت لاراول:
- `RubikaWS::screenshot(storage_path('app/ui-debug.png'))`: مشاهده دقیق صفحه مرورگر در لحظه بروز خطای `Timeout`.
- `RubikaWS::getMonitorLogs(min: 10)` و `RubikaWS::getLogs(min: 10)`: بررسی آخرین تعاملات DOM و خطاهای ثبت‌شده در سرور.
