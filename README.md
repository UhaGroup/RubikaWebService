# RubikaWS (Laravel 13 + PHP 8.4)

پکیج Composer برای اتصال لاراول ۱۳ به سرویس Node.js/Playwright روبیکا وب (`RubikaWebService`).

## نصب محلی (Path Repository)

فایل فشرده را در مسیر `packages/RubikaWS` پروژه لاراول استخراج کرده و بخش زیر را به `composer.json` پروژه اضافه کنید:

```json
"repositories": [
    {
        "type": "path",
        "url": "packages/RubikaWS"
    }
]
```

سپس نصب و انتشار کانفیگ:

```bash
composer require uha/rubika-ws:@dev
php artisan vendor:publish --tag=rubika-ws-config
```

## تنظیمات `.env`

```env
RUBIKA_WS_URL=http://rubika-web-api:3000
RUBIKA_WS_API_KEY=your-secret-api-key
RUBIKA_WS_TIMEOUT=60
RUBIKA_WS_WEBHOOK_ENABLED=true
RUBIKA_WS_WEBHOOK_PATH=api/rubika/webhook
RUBIKA_WS_WEBHOOK_SECRET=
```

## متدهای Static (`RubikaWS` Facade)

```php
use RubikaWS\Facades\RubikaWS;
use RubikaWS\Enums\LogType;

// ارسال پیام (پیش‌فرض با شناسه رهگیری یکتا)
$res = RubikaWS::sendMsg('09160412752', 'سفارش شما ثبت شد', withId: true);
$trackingId = $res['trackingId'];

// استعلام وضعیت ارسال پیام با شناسه
$status = RubikaWS::msgStatus('09160412752', $trackingId);

// ارسال فایل و تصویر
RubikaWS::sendFile('09160412752', storage_path('app/invoice.pdf'), 'فاکتور سفارش', withId: true);
RubikaWS::sendImage('09160412752', storage_path('app/receipt.jpg'), 'رسید پرداخت', withId: true);

// دریافت لاگ‌ها (بر حسب ساعت یا دقیقه)
$logs = RubikaWS::logs(h: 6, type: LogType::All, limit: 500);
$recent = RubikaWS::logsByMinutes(minutes: 10, type: LogType::Container);

// چت‌ها، پیام‌های خوانده‌نشده و تاریخچه پیام‌ها
$chats = RubikaWS::chats();
$unread = RubikaWS::unread();
$messages = RubikaWS::messages('09160412752', limit: 30);

// مدیریت کادر تایپ و پیش‌نویس
RubikaWS::cleanInput('09160412752');
RubikaWS::sendDrafted('09160412752');

// مخاطبین (در صورت ارسال شماره، جستجو می‌کند؛ در غیر این صورت لیست چت‌ها را برمی‌گرداند)
$found = RubikaWS::contacts('09160412752');
$all = RubikaWS::contacts();
RubikaWS::addContact('09160412752');

// وضعیت اتصال، احراز هویت، اسکرین‌شات و دانلود مدیا
$state = RubikaWS::status();
RubikaWS::requestOtp('09160412752');
RubikaWS::submitOtp('12345');
RubikaWS::screenshot(storage_path('app/rubika-debug.png'));
RubikaWS::downloadMedia($downloadUrl, storage_path('app/incoming.pdf'));
```

## دریافت پیام ورودی (Webhook Event)

با دریافت هر پیام در مسیر `POST /api/rubika/webhook`، رویداد `RubikaWS\Events\RubikaMessageReceived` با DTO تایپ‌شده `IncomingMessage` فراخوانی می‌شود:

```php
use Illuminate\Support\Facades\Event;
use RubikaWS\Events\RubikaMessageReceived;

Event::listen(RubikaMessageReceived::class, function (RubikaMessageReceived $event) {
    $msg = $event->message;
    // $msg->sender, $msg->text, $msg->media?->downloadUrl
});
```
