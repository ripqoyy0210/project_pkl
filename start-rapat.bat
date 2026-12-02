@echo off
cd /d "%~dp0"
if not exist vendor\autoload.php (
    echo Dependensi belum tersedia. Menjalankan composer install...
    composer install
    if errorlevel 1 (
        echo Gagal memasang dependensi Composer.
        pause
        exit /b 1
    )
)
if not exist .env copy .env.example .env
if not exist database mkdir database
if not exist database\database.sqlite type nul > database\database.sqlite
findstr /b "APP_KEY=base64:" .env >nul
if errorlevel 1 (
    php artisan key:generate
    if errorlevel 1 (
        echo Gagal membuat APP_KEY.
        pause
        exit /b 1
    )
)
php artisan migrate --force
if errorlevel 1 (
    echo Gagal menyiapkan struktur database.
    pause
    exit /b 1
)
php artisan dashboard:meeting --port=8000
pause
