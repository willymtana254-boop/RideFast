# RideFast KE — Laravel 11 + Livewire 3

Boda boda rider directory for Kenya. This folder is an **overlay**: copy it over a fresh Laravel install.

## Install

```bash
composer create-project laravel/laravel ridefast
cd ridefast
composer require livewire/livewire

# copy everything from this folder into the project (overwrite when asked):
#   app/  config/ridefast.php  database/  resources/  routes/  public/css/
# NOTE: this replaces the default users migration, AppServiceProvider and routes.

# .env
#   APP_NAME=RideFast
#   APP_TIMEZONE=Africa/Nairobi        (set in config/app.php or APP_TIMEZONE)
#   DB_CONNECTION=mysql  (or sqlite for quick tests)
#   ADMIN_PHONE=07XXXXXXXX
#   ADMIN_PASSWORD=choose-a-strong-one

php artisan migrate --seed
php artisan serve
```

Set `'timezone' => 'Africa/Nairobi'` in `config/app.php`.
Production: add the scheduler cron `* * * * * php /path/artisan schedule:run` (expires stale "available" riders).

Demo riders (non-production only): phones 0712111222, 0723333444, 0733555666, 0745777888, password `password`.
Admin login: `ADMIN_PHONE` / `ADMIN_PASSWORD` -> /admin/riders.

## Structure

| Piece | Where |
|---|---|
| Public directory + ride request | `app/Livewire/Directory.php` |
| Register / login (phone based) | `app/Livewire/Auth/*` |
| Rider dashboard (status, requests, profile) | `app/Livewire/Dashboard.php` |
| Admin verification | `app/Livewire/Admin/Riders.php` |
| Kenyan phone + plate helpers | `app/Support/Phone.php` |
| Counties, services, stale hours | `config/ridefast.php` |
