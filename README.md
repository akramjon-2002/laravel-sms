# SMS Gateway API (Laravel 10, PostgreSQL)

Тестовый проект: единая точка отправки SMS для разных внешних систем через один API endpoint.

## Что реализовано

- CRUD проектов (`projects`) с выбором SMS-провайдера.
- Генерация уникального `api_key` при создании проекта.
- Хранение ключа в безопасном виде (`api_key_hash`, SHA-256).
- Единая отправка SMS через `POST /api/sms/send`.
- Поддержка массовой отправки (`phones` массив, максимум 100 номеров за запрос).
- Валидация номеров в формате Узбекистана: `+998XXXXXXXXX`.
- Очередь отправки через Laravel Jobs (`SendSmsJob`).
- История SMS с фильтрами и пагинацией.
- Фейковый провайдер `FakeSmsProvider` (без реального внешнего API).
- Тесты feature/unit для ключевых сценариев.

## Бизнес-логика

1. Клиент создает проект и получает `api_key` (показывается один раз).
2. При отправке SMS клиент передает `X-API-Key` (или `api_key` в body как fallback).
3. Gateway определяет проект и его провайдера.
4. Записывает SMS в таблицу `sms_messages` со статусом `pending`.
5. Ставит задачу в очередь.
6. Queue worker отправляет сообщение через configured provider.
7. Результат фиксируется в БД (`sent` / `failed`, ответ провайдера, ошибка, время отправки).

## Архитектура и SOLID

- `SmsProviderInterface` + `SmsProviderFactory`:
  - легко добавить новый драйвер без изменения контроллеров.
- Тонкие контроллеры:
  - бизнес-логика вынесена в сервисы (`ProjectProvisioningService`, `SmsMessageCreator`, `SmsDispatchService`).
- `FormRequest` для валидации:
  - правила вынесены из контроллеров.
- `JsonResource` для единообразных API-ответов.
- Очереди и retry-логика в `SendSmsJob`.

## Структура таблиц

- `projects`:
  - `id`, `name`, `description`, `provider`, `api_key_hash`, `is_active`, timestamps.
- `sms_messages`:
  - `id`, `project_id`, `phone`, `message`, `status`, `provider`, `provider_message_id`, `provider_response(jsonb)`, `error_message`, `sent_at`, timestamps.

Индексы добавлены под фильтры истории:
- `(project_id, created_at)`
- `(project_id, status, created_at)`
- `(project_id, phone, created_at)`

## Статусы SMS

- `pending` - сообщение создано и ожидает отправки в очереди.
- `sent` - провайдер принял сообщение.
- `delivered` - зарезервирован для сценариев с callback/webhook от провайдера.
- `failed` - отправка не удалась.

## Fake Provider

Используется `FakeSmsProvider`.

- Если номер заканчивается на `0000`, сообщение помечается как `failed`.
- Иначе сообщение считается успешно отправленным (`sent`).

Это упрощает демонстрацию retry/ошибок без подключения реального SMS API.

## API endpoints

### 1) Создать проект

`POST /api/projects`

```json
{
  "name": "E-commerce",
  "description": "Main online store",
  "provider": "fake"
}
```

Ответ `201`:

```json
{
  "data": {
    "id": 1,
    "name": "E-commerce",
    "description": "Main online store",
    "provider": "fake",
    "is_active": true,
    "created_at": "2026-03-10T10:00:00+00:00",
    "updated_at": "2026-03-10T10:00:00+00:00"
  },
  "meta": {
    "api_key": "sms_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
  }
}
```

### 2) Обновить проект (в том числе смена провайдера)

`PATCH /api/projects/{id}`

### 3) Отправить SMS

`POST /api/sms/send`

Заголовок:
- `X-API-Key: <api_key>`

Body:

```json
{
  "phones": ["+998901112233", "+998991234567"],
  "message": "Ваш код: 1234"
}
```

Ответ `202`:

```json
{
  "message": "SMS messages queued.",
  "data": {
    "project_id": 1,
    "provider": "fake",
    "queued_count": 2,
    "sms_ids": [1, 2]
  }
}
```

### 4) История SMS

`GET /api/sms/history`

Фильтры:
- `date_from`
- `date_to`
- `status` (`pending|sent|delivered|failed`)
- `phone`
- `per_page`

Пример:

`GET /api/sms/history?status=sent&phone=%2B998901112233&date_from=2026-03-01&date_to=2026-03-10`

### 5) Детали одного SMS

`GET /api/sms/history/{smsMessage}`

## Установка и запуск

### Требования

- PHP 8.1+
- Composer
- PostgreSQL

### Шаги

1. Установить зависимости:

```bash
composer install
```

2. Создать `.env` из примера:

```bash
cp .env.example .env
```

3. Настроить БД PostgreSQL в `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=laravel_sms
DB_USERNAME=postgres
DB_PASSWORD=your_password

QUEUE_CONNECTION=database
```

4. Сгенерировать ключ приложения:

```bash
php artisan key:generate
```

5. Выполнить миграции:

```bash
php artisan migrate
```

6. Запустить API:

```bash
php artisan serve
```

7. Запустить worker очереди (в отдельном терминале):

```bash
php artisan queue:work
```

## Тесты

```bash
php artisan test
```

Важно: для тестов должна быть настроена рабочая БД в окружении `testing` (или подключен `pdo_sqlite`, если хотите запускать на SQLite in-memory).

## Как добавить реальный провайдер

1. Создать класс, реализующий `App\Contracts\SmsProviderInterface`.
2. Добавить его в `config/sms.php` (`providers`).
3. Указать соответствующий `provider` для проекта.

Контроллеры и сервисы менять не нужно.
