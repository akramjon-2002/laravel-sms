# SMS Gateway API

Bu repo'da Laravel 10 da yozilgan oddiy SMS Gateway API bor.

Maqsad oddiy: tashqi tizimlar SMS yuborish uchun har xil provider bilan alohida ishlamasin. Ular bitta API endpoint ga murojaat qiladi, gateway esa qaysi project ekanini aniqlaydi, provider ni tanlaydi, SMS ni queue ga qo'yadi va natijani tarixda saqlaydi.

Loyiha kichik, lekin ichida asosiy flow toza bo'lishiga harakat qilingan: project ni ajratish, API key bilan ishlash, queue, history va provider ni keyin almashtira olish.

## Loyiha nimalarni qila oladi

- project larni yaratish, ro'yxatini ko'rish va yangilash;
- har bir project uchun unique `api_key` yaratish;
- `api_key` ni bazada plain holda emas, `api_key_hash` ko'rinishida saqlash;
- bitta endpoint orqali SMS yuborish;
- bulk yuborish (`phones` array, maksimum 100 ta raqam);
- O'zbekiston formatidagi raqamlarni tekshirish: `+998XXXXXXXXX`;
- SMS ni background da queue orqali yuborish;
- yuborilgan SMS lar tarixini filter va pagination bilan ko'rish;
- fake provider orqali success/failure scenario larni ko'rsatish;
- asosiy flow lar uchun feature va unit testlar.

## Asosiy ishlash oqimi

1. Client uchun `Project` yaratiladi.
2. Project yaratilganda unga `api_key` beriladi.
3. Client `POST /api/sms/send` ga so'rov yuboradi.
4. Middleware `X-API-Key` orqali project ni topadi.
5. Request validatsiya qilinadi.
6. Har bir phone uchun alohida `sms_messages` yozuvi `pending` holatda yaratiladi.
7. Har bir yozuv uchun queue ga `SendSmsJob` yuboriladi.
8. Worker provider orqali SMS yuborishga urinadi.
9. Natija bazaga `sent` yoki `failed` sifatida yoziladi.

## Nega shunday qilingan

Bu yerda maqsad faqat SMS yuborish emas, balki shu jarayonni bitta joyga yig'ish:

- tashqi client faqat bitta API bilan ishlaydi;
- provider ni keyin o'zgartirish oson bo'ladi;
- yuborish request ichida emas, background da bo'ladi;
- history va debugging qulaylashadi;
- yangi provider qo'shish uchun controller larni qayta yozish shart bo'lmaydi.

## Asosiy endpoint lar

### Project lar

- `GET /api/projects` — project lar ro'yxati
- `POST /api/projects` — yangi project yaratish
- `PATCH /api/projects/{project}` — project ni yangilash

### SMS

- `POST /api/sms/send` — SMS yuborish
- `GET /api/sms/history` — SMS tarixini ko'rish
- `GET /api/sms/history/{smsMessage}` — bitta SMS detali

## SMS yuborish misoli

Header:

- `X-API-Key: <api_key>`

Request body:

```json
{
  "phones": ["+998901112233", "+998991234567"],
  "message": "Tasdiqlash kodi: 1234"
}
```

Bu endpoint `202 Accepted` qaytaradi, chunki real yuborish queue worker tomonidan bajariladi.

## Arxitektura qisqacha

Loyiha ichida klasslar vazifasi aniq ajratilgan:

- **Controller** — request qabul qiladi va kerakli service ga topshiradi;
- **FormRequest** — validatsiya qoidalarini ushlab turadi;
- **Service** — asosiy business logic shu yerda;
- **Job** — background yuborishni boshqaradi;
- **Provider interface + factory** — provider layer ni abstract qiladi;
- **Resource** — API response ni bir xil formatda qaytaradi.

Muhim qismlar:

- `ResolveProjectFromApiKey` — incoming key orqali project ni topadi;
- `ProjectProvisioningService` — project yaratadi va `api_key` generatsiya qiladi;
- `SmsMessageCreator` — bulk request dan `pending` yozuvlar yaratadi;
- `SendSmsJob` — queue dagi job;
- `SmsDispatchService` — provider ni tanlaydi va yuborish natijasini saqlaydi;
- `SmsProviderFactory` — provider nomidan real provider class ni yaratadi;
- `FakeSmsProvider` — demo provider.

## Provider abstraction

Hozircha loyiha `FakeSmsProvider` bilan ishlaydi.

U test va demo uchun qulay:

- agar raqam `0000` bilan tugasa, yuborish `failed` bo'ladi;
- aks holda `sent` bo'ladi.

Shu yo'l bilan real SMS API ulamasdan ham asosiy yuborish oqimini tekshirish mumkin.

## SMS status lar

- `pending` — yozuv yaratildi, hali worker yubormagan;
- `sent` — provider qabul qildi;
- `delivered` — kelajakdagi webhook/callback flow uchun reserve holat;
- `failed` — yuborish muvaffaqiyatsiz tugadi.

## Ma'lumotlar bazasi

### `projects`

Asosiy maydonlar:

- `name`
- `description`
- `provider`
- `api_key_hash`
- `is_active`

### `sms_messages`

Asosiy maydonlar:

- `project_id`
- `phone`
- `message`
- `status`
- `provider`
- `provider_message_id`
- `provider_response`
- `error_message`
- `sent_at`

Tarix query lari uchun kerakli index lar qo'shilgan:

- `(project_id, created_at)`
- `(project_id, status, created_at)`
- `(project_id, phone, created_at)`

Bu joy PostgreSQL ga bog'liq, chunki `jsonb` va ayrim constraint lar ishlatilgan.

## Validatsiya qoidalari

### Project yaratish/yangilash

- `name` majburiy yoki string;
- `description` optional;
- `provider` config dagi provider lar ichida bo'lishi kerak;
- `is_active` boolean.

### SMS yuborish

- `phones` array bo'lishi kerak;
- minimum 1 ta, maksimum 100 ta;
- har bir phone unique bo'lishi kerak;
- format `+998XXXXXXXXX`;
- `message` bo'sh bo'lmasligi kerak.

### History filter

- `date_from`
- `date_to`
- `status`
- `phone`
- `per_page`

## O'rnatish va ishga tushirish

### Talablar

- PHP 8.1+
- Composer
- PostgreSQL

### 1. Dependency larni o'rnatish

```bash
composer install
```

### 2. `.env` fayl yaratish

```bash
cp .env.example .env
```

### 3. Database sozlash

`.env` ichida quyidagiga o'xshash sozlamalarni kiriting:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=laravel_sms
DB_USERNAME=postgres
DB_PASSWORD=your_password

QUEUE_CONNECTION=database
```

### 4. Application key yaratish

```bash
php artisan key:generate
```

### 5. Migration larni ishga tushirish

```bash
php artisan migrate
```

### 6. Local server ni ishga tushirish

```bash
php artisan serve
```

### 7. Queue worker ni ishga tushirish

Alohida terminalda:

```bash
php artisan queue:work
```

## Testlar

Testlarni ishga tushirish:

```bash
php artisan test
```

Quyidagilar test bilan tekshirilgan:

- project yaratish;
- project update;
- noto'g'ri provider ni rad etish;
- API key orqali SMS yuborish;
- validation va bulk limit;
- history filtering;
- boshqa project yozuvini yashirish;
- job success/failure holatlari.

## Keyin real provider qo'shish kerak bo'lsa

Yangi SMS provider qo'shish uchun:

1. `App\Contracts\SmsProviderInterface` ni implement qiladigan class yoziladi;
2. u `config/sms.php` ichidagi `providers` ga qo'shiladi;
3. kerakli project ga shu provider biriktiriladi.

Shundan keyin controller yoki asosiy yuborish flow ga tegish shart bo'lmaydi.

## Hozircha yo'q yoki soddaroq qolgan joylar

Hozircha quyidagi narsalar yo'q yoki minimal holatda qolgan:

- admin authentication / authorization;
- real SMS provider integratsiyasi;
- webhook yoki delivery callback flow;
- project-level rate limiting;
- idempotency;
- kengroq monitoring va metrics.

## Qisqacha

Bu yerda asosiy e'tibor quyidagi narsalarda:

- thin controller + service layer;
- queue orqali asinxron yuborish;
- provider abstraction;
- API key orqali project isolation;
- history va filtering;
- test bilan yopilgan muhim scenario lar.
