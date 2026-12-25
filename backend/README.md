# Wish in Layers: الموقع والداشبورد (Laravel)

نفس ديزاين الموقع، بس كل المحتوى من قاعدة البيانات وبيتعدّل من `/admin`.

## تشغيل محلي

بدك PHP 8.3 أو أحدث و Composer. ما في داعي لـ Node.

```bash
cd backend
composer setup
php artisan site:admin
php artisan serve
```

- الموقع: http://localhost:8000
- الداشبورد: http://localhost:8000/admin

`composer setup` بينشئ الداتابيز (SQLite) وبيعبّيها بكل محتوى الموقع. `site:admin` بيعمل حساب الدخول، أو بيغيّر كلمة سره.

## المحتوى (Seeder)

كل شي موجود بـ `database/seeders/data/content.json`: الأقسام، الأصناف، المواسم، الفريق، وكل النصوص عربي وإنكليزي وفرنسي.
إعادة `php artisan db:seed` ما بتمسح تعديلات العميل. `migrate:fresh --seed` بتمسح كل شي وبترجع من الأول.

### الصور والآراء التجريبية

على جهازك (`APP_ENV=local`)، `db:seed` بيعبّي كمان صور تجريبية للأقسام والأصناف اللي بلا صورة، و3 آراء مكتوب عليها "تجريبي". بيصير هالشي مرة وحدة، وما بيلمس اللي حطه العميل.
على الاستضافة ما بينضافوا. قبل ما تنقل داتابيز جهازك للاستضافة، شيلهم:

```bash
php artisan site:clear-demo
```

الصور رخصتها CC BY 2.0، وأسامي المصوّرين بـ `public/img/demo/CREDITS.md`.

## تحديث نسخة شغّالة

بعد ما تنزّل الكود الجديد، وبلا ما تخسر تعديلات العميل:

```bash
composer install --no-dev
php artisan migrate --seed --force
php artisan optimize:clear
```

## اللغات

الموقع عربي وإنكليزي وفرنسي (`?l=ar` و `?l=en` و `?l=fr`). العربي إجباري بالداشبورد، وإذا فضي الفرنسي بيبين الإنكليزي بداله.

## كيف بيتحدد «متوفر»

الصنف بينطلب إذا: الصنف متوفر، وقسمه متوفر، والموسم مضوّى (إذا إله موسم أو قسمه إله موسم).
إذا إله أكتر من موسم، بيكفي واحد منهم يكون مضوّى.

## على الاستضافة

1. وجّه الدومين على مجلد `backend/public`.
2. بملف `.env`: `APP_ENV=production` و `APP_DEBUG=false` و `APP_URL` و بيانات MySQL (`DB_CONNECTION=mysql`...).
3. `composer install --no-dev` ثم `php artisan key:generate` ثم `php artisan migrate --seed --force` ثم `php artisan site:admin`.
4. لازم السيرفر يقدر يكتب على `storage` و `bootstrap/cache` و `public/uploads`.

الصور المرفوعة بتنحفظ بـ `public/uploads` ومش جزء من git، فخود منها نسخة احتياطية مع الداتابيز.
صور الزباين وطلباتهم بـ `storage/app/private/customers`: ما بتنفتح إلا من الداشبورد بعد الدخول، وكمان بدها نسخة احتياطية.

## الاختبارات

```bash
php artisan test
```
