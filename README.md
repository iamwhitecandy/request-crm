# RequestCRM

[English](#english) | [Русский](#русский)

## English

> **Important note:** As the project evolved, it was migrated to an internal company repository and developed further there. This repository contains an early, completely anonymized snapshot of the codebase and is **by no means the final version of the project**.

A Laravel web application for client request intake, manager workflow processing, per-request messaging, work-time tracking, and Google Sheets synchronization.

### Interactive Demo & Screenshots

- **Live Demo (GitHub Pages):** [Open RequestCRM Demo](https://iamwhitecandy.github.io/request-crm/) *(standalone browser preview running on local sample data, no backend required)*.

#### Manager Dashboard (33 configurable columns, search, filters)
![Manager Dashboard](docs/screenshots/01-manager-table-en.png)

#### Request Card (work timer, Google Sheets sync, autosaving fields)
![Request Card](docs/screenshots/02-application-card-en.png)

#### Embedded Request Chat
![Request Chat](docs/screenshots/03-application-chat-en.png)

#### My Board (active manager requests)
![My Board](docs/screenshots/04-manager-board-en.png)

#### Admin Panel & Summary Analytics
![Admin Panel](docs/screenshots/05-admin-panel-en.png)

### Key Features

- **Role-Based Access Control** — separates permissions across clients, managers (`is_manager`), and administrators (`is_admin`) via middleware (`IsManager`, `IsAdmin`), with feature flags for registration, password reset, and profile settings (`config/features.php`).
- **Client Portal** — request submission with file attachments and phone number normalization, status visibility, and unread message counters.
- **Manager Workspace** — unified request table with status filtering, search (full name, phone, client code), sorting, pagination, and drag-and-drop column customization (visibility and ordering persisted in `localStorage`).
- **Request Card** — field editing with debounced AJAX autosave, local note templates for additional notes, and an embedded auto-refreshing chat supporting image uploads and clipboard image paste.
- **Work-Time Tracking** — per-request timer (`ManagerWorkSession`) with start/pause controls, automatic closing of active sessions when a request transitions to a final status, and a dedicated active-requests board (`/manager/board`).
- **Google Sheets Integration** — direct row export and updates over Google Sheets API v4 using lightweight RS256 service-account JWT authentication without heavy SDK dependencies, deduplication by `client_code`, empty-row reuse, and stop-list verification on request creation.
- **Admin Panel** — summary analytics grouped by day, month, and individual request (conversion rate, average handling time, per-manager breakdown) along with user account management.

### Tech Stack

- **Backend:** PHP 8.2+, Laravel 12, Laravel Breeze
- **Frontend:** Blade, Tailwind CSS, Alpine.js, Vite
- **Database:** MySQL 8.4 (recommended for admin panel analytics) or SQLite for quick local startup
- **Integrations & Infrastructure:** Google Sheets API v4, Docker / Laravel Sail, Pest (tests)

### Project Structure

```text
app/
  Http/
    Controllers/
      AdminController.php          # Manager request table
      AdminUserController.php      # Admin panel, analytics, and user management
      ApplicationController.php    # Request creation, card view, autosave, chat, Sheets export
      WorkSessionController.php    # Work timer and active-requests board
    Middleware/
      IsAdmin.php
      IsManager.php
  Models/
    Application.php
    ManagerWorkSession.php
    Message.php
    User.php
  Services/
    GoogleSheetsExporter.php       # Google Sheets API v4 client (JWT RS256)
config/
  features.php                     # Feature flags (registration, profile, password reset)
  google_sheets.php                # Spreadsheet parameters and column mapping
database/
  migrations/                      # DB schema (users, applications, messages, manager_work_sessions)
resources/views/
  admin/                           # Manager dashboard, admin panel, and users table
  application/                     # Request creation form, request card, and chat
  manager/                         # Manager active-requests board
routes/
  web.php
  auth.php
backup.sh                          # Database and storage backup script
compose.yaml                       # Docker / Laravel Sail configuration
```

### Environment Setup

1. Copy the environment template:

```bash
cp .env.example .env
```

2. Key `.env` variables:

- `APP_NAME`, `APP_URL`, `APP_TIMEZONE` — core application settings.
- `DB_*` — database connection. MySQL (included in `compose.yaml`) is recommended for full admin panel SQL aggregations (`DATE_FORMAT`, `TIMESTAMPDIFF`).
- `REGISTRATION_ENABLED`, `PROFILE_SETTINGS_ENABLED`, `PASSWORD_RESET_ENABLED` — toggle auth and profile routes.
- `GOOGLE_SERVICE_ACCOUNT_JSON` — path to the Google service account JSON key (defaults to `storage/app/private/google-credentials.json`, excluded via `.gitignore`).
- `GOOGLE_SHEETS_ID`, `GOOGLE_SHEETS_SHEET`, `GOOGLE_SHEETS_GID`, `GOOGLE_SHEETS_REJECTION_SHEET` — target spreadsheet ID, worksheet name, and stop-list sheet. Column mapping is configured in `config/google_sheets.php`.

### Local Setup

#### Option 1: Laravel Sail (Docker)

```bash
cp .env.example .env
composer install
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan storage:link
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

#### Option 2: Local without Docker

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
composer run dev
```

#### Assigning Roles (Manager / Admin)

After registering or running the seeder (`test@example.com`), grant roles via `artisan tinker`:

```bash
php artisan tinker
```

```php
\App\Models\User::where('email', 'test@example.com')->update([
    'is_manager' => true,
    'is_admin' => true,
]);
```

### Backups

`backup.sh` reads connection parameters from `.env` (no hardcoded credentials or paths) and writes a MySQL dump, `.env`, the Google credentials file, and a `storage/app` archive into `backups/`:

```bash
chmod +x backup.sh
./backup.sh
```

### Tests

```bash
php artisan test
```

---

## Русский

> **Важное примечание:** по ходу развития проект был перенесён во внутренний репозиторий компании и дорабатывался уже там. В этом репозитории опубликована ранняя, полностью обезличенная версия кодовой базы, которая **ни в коем случае не является финальной версией проекта**.

Веб-приложение на Laravel для приёма клиентских заявок, их обработки менеджерами, переписки внутри каждой заявки, учёта времени обработки и выгрузки данных в Google Sheets.

### Интерактивное демо и скриншоты

- **Интерактивное демо (GitHub Pages):** [Открыть демо RequestCRM](https://iamwhitecandy.github.io/request-crm/) *(автономный предпросмотр интерфейсов на локальных данных в браузере, без бэкенда; поддерживает переключение `EN / RU`)*.

#### Панель менеджера (33 настраиваемых столбца, поиск, фильтры)
![Панель менеджера](docs/screenshots/01-manager-table.png)

#### Карточка заявки (таймер, Google Sheets, поля с автосохранением)
![Карточка заявки](docs/screenshots/02-application-card.png)

#### Встроенный чат по заявке
![Чат по заявке](docs/screenshots/03-application-chat.png)

#### Моя доска (активные заявки менеджера)
![Моя доска](docs/screenshots/04-manager-board.png)

#### Админ-панель и сводная статистика
![Админ-панель](docs/screenshots/05-admin-panel.png)

### Основные возможности

- **Ролевая модель** — разделение прав на клиентов, менеджеров (`is_manager`) и администраторов (`is_admin`) через middleware (`IsManager`, `IsAdmin`), а также флаги включения/отключения регистрации, сброса пароля и настроек профиля (`config/features.php`).
- **Личный кабинет клиента** — подача заявок с вложениями и нормализацией номера телефона, просмотр статусов и счётчиков непрочитанных сообщений.
- **Кабинет менеджера** — единая таблица заявок с фильтрацией по статусу, поиском (ФИО, телефон, код клиента), сортировкой, пагинацией и пользовательской настройкой колонок (включение/скрытие и перестановка перетаскиванием с сохранением в `localStorage`).
- **Карточка заявки** — редактирование полей с отложенным AJAX-автосохранением, локальные шаблоны комментариев для поля дополнительной информации и встроенный чат с автообновлением, загрузкой изображений и вставкой картинок из буфера обмена.
- **Учёт рабочего времени** — таймер обработки заявки (`ManagerWorkSession`) с кнопками старта/паузы, автоматическим завершением активных сессий при переходе заявки в финальный статус и отдельной доской активных заявок менеджера (`/manager/board`).
- **Интеграция с Google Sheets** — экспорт и обновление строк напрямую через Google Sheets API v4 с JWT (RS256) авторизацией сервисного аккаунта без тяжёлых SDK, дедупликация по `client_code`, повторное использование пустых строк и проверка кода клиента по листу стоп-листа при создании заявки.
- **Панель администратора** — сводная статистика по дням, месяцам и отдельным заявкам (конверсия, среднее время обработки, разбивка по менеджерам) и управление учётными записями пользователей.

### Стек технологий

- **Backend:** PHP 8.2+, Laravel 12, Laravel Breeze
- **Frontend:** Blade, Tailwind CSS, Alpine.js, Vite
- **База данных:** MySQL 8.4 (рекомендуется для аналитики в админ-панели) или SQLite для быстрого локального старта
- **Интеграции и инфраструктура:** Google Sheets API v4, Docker / Laravel Sail, Pest (тесты)

### Структура проекта

```text
app/
  Http/
    Controllers/
      AdminController.php          # Таблица заявок для менеджеров
      AdminUserController.php      # Админ-панель, аналитика и управление пользователями
      ApplicationController.php    # Создание, просмотр, автосохранение, чат, экспорт в Sheets
      WorkSessionController.php    # Таймер обработки и доска активных заявок
    Middleware/
      IsAdmin.php
      IsManager.php
  Models/
    Application.php
    ManagerWorkSession.php
    Message.php
    User.php
  Services/
    GoogleSheetsExporter.php       # Интеграция с Google Sheets API v4 (JWT RS256)
config/
  features.php                     # Флаги функций (регистрация, профиль, сброс пароля)
  google_sheets.php                # Маппинг столбцов и параметры таблицы
database/
  migrations/                      # Схема БД (users, applications, messages, manager_work_sessions)
resources/views/
  admin/                           # Панель менеджера, админ-панель и список пользователей
  application/                     # Форма создания, карточка заявки и чат
  manager/                         # Доска активных заявок менеджера
routes/
  web.php
  auth.php
backup.sh                          # Скрипт резервного копирования БД и storage
compose.yaml                       # Конфигурация Docker / Laravel Sail
```

### Настройка окружения

1. Скопируйте шаблон переменных окружения:

```bash
cp .env.example .env
```

2. Основные параметры в `.env`:

- `APP_NAME`, `APP_URL`, `APP_TIMEZONE` — базовые настройки приложения.
- `DB_*` — подключение к БД. Для полноценной работы SQL-агрегаций в админ-панели (`DATE_FORMAT`, `TIMESTAMPDIFF`) рекомендуется MySQL (идёт в комплекте с `compose.yaml`).
- `REGISTRATION_ENABLED`, `PROFILE_SETTINGS_ENABLED`, `PASSWORD_RESET_ENABLED` — управление доступностью маршрутов аутентификации и профиля.
- `GOOGLE_SERVICE_ACCOUNT_JSON` — путь к JSON-ключу сервисного аккаунта Google (по умолчанию `storage/app/private/google-credentials.json`, сам файл исключён в `.gitignore`).
- `GOOGLE_SHEETS_ID`, `GOOGLE_SHEETS_SHEET`, `GOOGLE_SHEETS_GID`, `GOOGLE_SHEETS_REJECTION_SHEET` — идентификатор таблицы, рабочий лист и лист стоп-листа. Структура колонок настраивается в `config/google_sheets.php`.

### Локальный запуск

#### Вариант 1: через Laravel Sail (Docker)

```bash
cp .env.example .env
composer install
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan storage:link
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

#### Вариант 2: локально без Docker

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
composer run dev
```

#### Назначение ролей (менеджер / администратор)

После регистрации или запуска сидера (`test@example.com`) выдать права можно через `artisan tinker`:

```bash
php artisan tinker
```

```php
\App\Models\User::where('email', 'test@example.com')->update([
    'is_manager' => true,
    'is_admin' => true,
]);
```

### Резервное копирование

Скрипт `backup.sh` читает параметры подключения из `.env` (пароли и пути не захардкожены) и сохраняет дамп MySQL, `.env`, файл ключей Google и архив `storage/app` в каталог `backups/`:

```bash
chmod +x backup.sh
./backup.sh
```

### Тесты

```bash
php artisan test
```
