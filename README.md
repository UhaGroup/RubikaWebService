# RubikaWS v2.0 (Laravel 13 + PHP 8.4)

پکیج Composer برای اتصال لاراول ۱۳ به سرویس Node.js/Playwright/SQLite روبیکا وب (`RubikaWebService`).

## نصب محلی (Path Repository)

محتویات فایل فشرده را در مسیر `packages/RubikaWS` جایگزین کرده و در پروژه لاراول اجرا کنید:

```bash
composer update uha/rubika-ws
php artisan config:clear
```

## متدهای Static (`RubikaWS\Facades\RubikaWS`)

### پیام و مدیا
```php
RubikaWS::sendMsg('09160412752', 'متن پیام', withId: true);
RubikaWS::sendFile('09160412752', storage_path('app/file.pdf'), 'توضیحات', withId: true);
RubikaWS::sendImage('09160412752', storage_path('app/img.jpg'), 'تصویر', withId: true);
RubikaWS::msgStatus('09160412752', 'A1B2C3D4');
```

### مخاطبین و چت‌ها (SQLite + الگوی `name-#{contact_id}`)
```php
RubikaWS::contacts();                       // GET /contacts (لیست SQLite)
RubikaWS::contacts('09160412752');          // POST /contacts/search
RubikaWS::addContact('09160412752');        // POST /contacts/add
RubikaWS::renameContact(1, 'نام جدید');     // POST /contacts/rename
RubikaWS::deleteContact(1);                 // POST /contacts/delete
RubikaWS::clearChatHistory(1);              // POST /chats/clear-history
RubikaWS::clearConversion(1);               // POST /chats/clear-conversion
RubikaWS::chats();                          // GET /chats
RubikaWS::unread();                         // GET /chats/unread
RubikaWS::messages('09160412752', 20);      // POST /chats/messages
RubikaWS::cleanInput('09160412752');        // POST /chats/clean-input
RubikaWS::sendDrafted('09160412752');       // POST /chats/send-drafted
```

### مدیریت فایل‌ها (SQLite + دیسک)
```php
RubikaWS::getListFiles(page: 1, count: 20); // GET /files
RubikaWS::deleteFiles([1, 2, 3]);           // POST /files/delete
RubikaWS::downloadFile(1, storage_path('app/file.pdf')); // GET /files/download/1
RubikaWS::downloadMedia($url, storage_path('app/media.jpg'));
```

### لاگ‌ها و دیباگ
```php
RubikaWS::getLogs(min: 10, limit: 500);        // GET /logs/system (SQLite)
RubikaWS::getMonitorLogs(min: 10, limit: 500); // GET /logs/monitor (monitor.jsonl)
RubikaWS::logs(h: 6, type: LogType::All);      // GET /logs
RubikaWS::clearLogs(justBackup: true);         // POST /logs/clear
RubikaWS::screenshot(storage_path('app/debug.png'));
```
