# افزونه چت بات هوشمند ووکامرس

افزونه‌ای قدرتمند برای ایجاد چت بات هوشمند در وبسایت‌های ووکامرس با استفاده از هوش مصنوعی Grok.

## ویژگی‌های کلیدی

### 🤖 هوش مصنوعی پیشرفته
- استفاده از API هوش مصنوعی Grok
- پاسخ‌های هوشمند و دقیق
- درک زبان فارسی

### 📚 پایگاه دانش انعطاف‌پذیر
- **پایگاه دانش دستی**: امکان افزودن مطالب سفارشی
- **پایگاه دانش خودکار**: sync اتوماتیک با محصولات ووکامرس
- مدیریت آسان از طریق پنل ادمین

### 💬 رابط کاربری مدرن
- طراحی زیبا و واکنش‌گرا
- انیمیشن‌های جذاب
- قابلیت تنظیم موقعیت آیکن (چپ یا راست)
- سازگار با موبایل

### 📊 داشبورد مدیریت
- آمار کامل چت‌ها
- تاریخچه مکالمات
- گزارش‌های عملکرد
- نمودار فعالیت روزانه

## نصب و راه‌اندازی

### پیش‌نیازها
- WordPress 5.0 یا بالاتر
- WooCommerce 3.0 یا بالاتر
- PHP 7.4 یا بالاتر
- کلید API از Grok

### مراحل نصب

1. **آپلود افزونه**
   ```
   wp-content/plugins/woocommerce-chatbot/
   ```

2. **فعال‌سازی**
   - به بخش افزونه‌های وردپرس بروید
   - افزونه "WooCommerce AI Chatbot" را فعال کنید

3. **تنظیمات اولیه**
   - به منوی "چت بات" > "تنظیمات" بروید
   - کلید API گروک خود را وارد کنید
   - سایر تنظیمات را بر اساس نیاز خود تنظیم کنید

## ساختار فایل‌ها

```
woocommerce-chatbot/
├── woocommerce-chatbot.php          # فایل اصلی افزونه
├── includes/
│   ├── class-database.php           # مدیریت دیتابیس
│   ├── class-admin.php              # پنل مدیریت
│   ├── class-frontend.php           # نمایش فرانت‌اند
│   ├── class-ajax-handler.php       # پردازش درخواست‌های AJAX
│   ├── class-api-handler.php        # ارتباط با API گروک
│   └── class-knowledge-base.php     # مدیریت پایگاه دانش
├── assets/
│   ├── css/
│   │   ├── frontend.css             # استایل فرانت‌اند
│   │   └── admin.css                # استایل پنل ادمین
│   └── js/
│       ├── frontend.js              # جاوااسکریپت فرانت‌اند
│       └── admin.js                 # جاوااسکریپت پنل ادمین
└── README.md                        # راهنمای افزونه
```

## نحوه استفاده

### 1. تنظیم کلید API
- حساب کاربری در [x.ai](https://x.ai) ایجاد کنید
- کلید API دریافت کنید
- در پنل تنظیمات افزونه وارد کنید

### 2. مدیریت پایگاه دانش

#### پایگاه دانش دستی
- به "چت بات" > "پایگاه دانش" بروید
- روی "افزودن مورد جدید" کلیک کنید
- فیلدهای زیر را پر کنید:
  - **نام**: عنوان مطلب
  - **توضیحات**: شرح کامل
  - **لینک**: آدرس مرتبط (اختیاری)

#### پایگاه دانش خودکار
- در تنظیمات، گزینه "محصولات ووکامرس" را فعال کنید
- تمام محصولات به‌طور خودکار به پایگاه دانش اضافه می‌شوند

### 3. تنظیمات نمایش
- **موقعیت آیکن**: پایین راست یا پایین چپ
- **پیام خوشآمدگویی**: متن اولیه چت بات
- **متن پاورقی**: نمایش در پایین چت

## API و توسعه

### Hook های موجود

```php
// قبل از ارسال پیام به هوش مصنوعی
do_action('wc_chatbot_before_ai_request', $message, $session_id);

// بعد از دریافت پاسخ از هوش مصنوعی
do_action('wc_chatbot_after_ai_response', $response, $message, $session_id);

// هنگام ایجاد جلسه جدید
do_action('wc_chatbot_session_created', $session_id);
```

### Filter های موجود

```php
// تغییر prompt سیستم
$system_prompt = apply_filters('wc_chatbot_system_prompt', $system_prompt, $context);

// تغییر پیام پاسخ
$response = apply_filters('wc_chatbot_ai_response', $response, $message);

// تغییر تنظیمات پیش‌فرض
$settings = apply_filters('wc_chatbot_default_settings', $settings);
```

## عیب‌یابی

### مشکلات رایج

1. **چت بات نمایش داده نمی‌شود**
   - بررسی کنید ووکامرس فعال باشد
   - کلید API را بررسی کنید
   - کنسول مرورگر را برای خطاها چک کنید

2. **پاسخ نمی‌دهد**
   - اتصال اینترنت را بررسی کنید
   - صحت کلید API را تایید کنید
   - لاگ خطاهای وردپرس را بررسی کنید

3. **محصولات sync نمی‌شوند**
   - گزینه "محصولات ووکامرس" را در تنظیمات فعال کنید
   - یک محصول را ویرایش و ذخیره کنید تا sync شود
   - جدول پایگاه دانش را بررسی کنید

### فعال‌سازی Debug Mode

```php
// در wp-config.php اضافه کنید
define('WC_CHATBOT_DEBUG', true);
```

### بررسی لاگ‌ها

لاگ‌های خطا در مسیر زیر ذخیره می‌شوند:
```
wp-content/debug.log
```

## بهینه‌سازی عملکرد

### کش کردن پاسخ‌ها
```php
// اضافه کردن کش برای پاسخ‌های مشابه
add_filter('wc_chatbot_enable_cache', '__return_true');
```

### محدود کردن طول پاسخ
```php
// در functions.php تم
function custom_chatbot_response_limit($response) {
    return wp_trim_words($response, 150);
}
add_filter('wc_chatbot_ai_response', 'custom_chatbot_response_limit');
```

## امنیت

### تنظیمات امنیتی پیشنهادی

1. **محدود کردن دسترسی به API**
   - تنها از IP های مجاز استفاده کنید
   - کلید API را در محیط امن نگهداری کنید

2. **فیلتر کردن ورودی‌ها**
   ```php
   // فیلتر کلمات نامناسب
   function filter_chatbot_input($message) {
       $banned_words = array('spam', 'hack');
       foreach($banned_words as $word) {
           $message = str_replace($word, '***', $message);
       }
       return $message;
   }
   add_filter('wc_chatbot_user_message', 'filter_chatbot_input');
   ```

3. **Rate Limiting**
   - حداکثر 10 پیام در دقیقه برای هر IP
   - محدودیت طول پیام (500 کاراکتر)

## سفارشی‌سازی

### تغییر ظاهر چت بات

```css
/* در فایل CSS تم خود */
.wc-chatbot-widget .chatbot-icon {
    background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
}

.wc-chatbot-widget .chatbot-header {
    background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
}
```

### اضافه کردن دکمه‌های سریع

```javascript
// در فایل JS تم
jQuery(document).ready(function($) {
    const quickButtons = [
        'قیمت محصولات',
        'روش‌های پرداخت', 
        'ارسال رایگان'
    ];
    
    quickButtons.forEach(function(text) {
        $('#wc-chatbot-messages').append(`
            <button class="quick-reply-btn">${text}</button>
        `);
    });
});
```

## پشتیبانی و بروزرسانی

### دریافت بروزرسانی‌ها
- بروزرسانی‌ها از طریق پنل وردپرس ارائه می‌شوند
- همیشه قبل از بروزرسانی، backup تهیه کنید

### پشتیبانی فنی
- ایمیل: support@yoursite.com
- تلگرام: @yoursupport
- سایت: https://yoursite.com/support

### گزارش باگ
لطفاً باگ‌ها را با اطلاعات زیر گزارش دهید:
- نسخه وردپرس
- نسخه ووکامرس  
- نسخه PHP
- متن خطا
- مراحل تکرار مشکل

## مجوز

این افزونه تحت مجوز GPL v2 منتشر شده است.

## تشکر ویژه

- تیم توسعه Grok برای API قدرتمند
- جامعه وردپرس برای پشتیبانی
- کاربرانی که بازخورد ارسال کرده‌اند

---

**نسخه:** 1.0.0  
**تاریخ آخرین بروزرسانی:** فروردین 1403  
**سازگار با:** WordPress 5.0+, WooCommerce 3.0+  
**زبان:** فارسی