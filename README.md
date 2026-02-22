# 💬 DevAndish Chat
**A High-Performance, Zero-Dependency Single-File PHP Chat Application**

[![PHP Version](https://img.shields.io/badge/php-%3E%3D%207.4-8892BF.svg)](https://php.net/)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![PRs Welcome](https://img.shields.io/badge/PRs-welcome-brightgreen.svg)](http://makeapullrequest.com)
[![Maintenance](https://img.shields.io/badge/Maintained%3F-yes-green.svg)](https://GitHub.com/Naereen/StrapDown.js/graphs/commit-activity)

اسکریپت DevAndish یک سیستم چت‌روم بلادرنگ (Real-time)، سبک و کاملاً مستقل است که تمام منطق بک‌اند (Backend) و فرانت‌اند (Frontend) آن در **یک فایل واحد** پیاده‌سازی شده است. این پروژه بدون نیاز به پایگاه داده‌های سنتی (مثل MySQL) کار می‌کند و با استفاده از معماری مبتنی بر فایل (File-based JSON DB) و قفل‌گذاری هوشمند (flock)، بالاترین سطح یکپارچگی را برای استقرار سریع (Rapid Deployment) فراهم می‌کند.

![Screenshot Placeholder](https://via.placeholder.com/800x400.png?text=DevAndish+Chat+UI+Screenshot) *(نکته: در گیت‌هاب لینک اسکرین‌شات واقعی پروژه خود را اینجا قرار دهید)*

---

## 📑 فهرست مطالب
- [ویژگی‌های برجسته](#-ویژگیهای-برجسته)
- [معماری و نحوه کارکرد](#-معماری-و-نحوه-کارکرد)
- [پیش‌نیازها](#-پیشنیازها)
- [نصب و راه‌اندازی سریع](#-نصب-و-راهاندازی-سریع)
- [ملاحظات امنیتی](#-ملاحظات-امنیتی)
- [نقشه راه (Roadmap)](#-نقشه-راه-roadmap)
- [مشارکت در توسعه](#-مشارکت-در-توسعه)
- [لایسنس](#-لایسنس)

---

## ✨ ویژگی‌های برجسته

### 🎨 رابط کاربری (UI/UX)
* **طراحی Glassmorphism:** استفاده از افکت‌های شیشه‌ای، پس‌زمینه پویا با ذرات معلق (Particles) و پالت رنگی نئونی.
* **کاملاً واکنش‌گرا (Mobile-First):** طراحی بهینه‌سازی شده برای تمامی دیوایس‌ها با پشتیبانی از Safe-Area در موبایل.
* **تجربه کاربری نرم (Smooth UX):** اسکرول هوشمند، آپدیت‌های Optimistic UI برای ارسال پیام، و انیمیشن‌های روان.

### ⚙️ هسته و بک‌اند (Backend)
* **Zero-Dependency:** بدون نیاز به هیچ‌گونه پکیج خارجی، Composer یا دیتابیس.
* **مدیریت حافظه خودکار (Garbage Collection):** حذف خودکار پیام‌ها و فایل‌های پیوست قدیمی (بیش از ۵۰۰۰ رکورد) جهت جلوگیری از پر شدن I/O و فضای ذخیره‌سازی سرور.
* **سیستم Polling بهینه:** دریافت پیام‌های جدید بدون رفرش صفحه از طریق AJAX.

### 🚀 امکانات تعاملی
* **پشتیبانی از فایل‌ها:** آپلود امن تصاویر، اسناد (PDF, TXT) و فایل‌های فشرده با تولید خودکار پیش‌نمایش.
* **Reactions (واکنش‌ها):** سیستم ثبت ایموجی روی پیام‌ها با معماری داده‌ای بهینه.
* **Reply & Copy:** امکان پاسخ‌دهی مستقیم (Thread-like) به پیام‌ها و کپی با یک کلیک.
* **Push Notifications:** ارسال اعلان در سطح سیستم‌عامل در صورت مینیمایز بودن تب مرورگر.

---

## 🏗 معماری و نحوه کارکرد

این سیستم از یک فایل `data.json` به عنوان پایگاه داده استفاده می‌کند. برای جلوگیری از پدیده Race Condition هنگام نوشتن همزمان چندین کاربر، از مکانیزم قفل انحصاری `flock($fp, LOCK_EX)` در PHP استفاده شده است.
در فرانت‌اند، کلاینت هر ۲ ثانیه یک درخواست سبکِ `GET` برای دریافت وضعیت جدید پیام‌ها ارسال می‌کند (Long-Polling/Short-Polling) که به لطف Caching هوشمند مرورگر، کمترین فشار را به سرور وارد می‌کند.

---

## 🛠 پیش‌نیازها

* سرور لینوکسی یا ویندوزی (Apache/Nginx/LiteSpeed)
* PHP نسخه 7.4 به بالا (پیشنهاد: PHP 8.x)
* افزونه‌های فعال PHP: `json`

---

## 📦 نصب و راه‌اندازی سریع

نصب این سیستم کمتر از ۱۰ ثانیه زمان می‌برد:

1. ریپازیتوری را کلون کنید یا فایل `index.php` را دانلود کنید:
   ```bash
   git clone [git remote add origin https://github.com/rezabaghery/devandish-chat.git](git remote add origin https://github.com/rezabaghery/devandish-chat.git)