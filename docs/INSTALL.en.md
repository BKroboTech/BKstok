[Türkçe](INSTALL.md) · [English](INSTALL.en.md) · [Deutsch](INSTALL.de.md)

# Installation

Use a fresh local trial only. Never regenerate an existing key. Use PHP 8.3, Composer 2, MariaDB 11.4 and Node 26. Extract the ZIP, open the project root and run

```sh
php -r "is_dir('storage/framework/cache/data') || mkdir('storage/framework/cache/data',0750,true);"
php -r "is_dir('storage/framework/sessions') || mkdir('storage/framework/sessions',0750,true);"
php -r "is_dir('storage/framework/views') || mkdir('storage/framework/views',0750,true);"
php -r "is_dir('storage/logs') || mkdir('storage/logs',0750,true);"
php -r "if (!file_exists('.env')) copy('.env.example','.env');"
composer install
npm ci --ignore-scripts
```

Create an empty database and a dedicated user. Fill in the credentials in the local .env before running migrations.

```dotenv
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bkstok
DB_USERNAME=
DB_PASSWORD=
```

```sh
php artisan key:generate
php artisan migrate
npm run check
npm run build
php artisan bkstok:demo --admin
php artisan serve --host=127.0.0.1
```

Sign in at http://127.0.0.1:8000 as demo-admin with the generated password. Keep demo data out of production.

## SFTP

Off by default. Add `"remote": true` only to selected entries in the external inventory backup plan. Use a dedicated SFTP account. Store the key outside the project and web root. Verify the SHA256 host fingerprint independently. Copies are never pruned automatically. Download and test restores in isolation.

`BKSTOK_VAULT_PLAN_FILE`, `BKSTOK_SFTP_HOST`, `BKSTOK_SFTP_PORT`, `BKSTOK_SFTP_USER`, `BKSTOK_SFTP_KEY_FILE`, `BKSTOK_SFTP_FINGERPRINT`, `BKSTOK_SFTP_ROOT`

```sh
php artisan bkstok:vault-due
```

## Fixed web root

Keep the application directly in the domain directory across updates without a version subdirectory. Expose only public_html/ to the web. Mirror public/ into public_html/ including hidden files and built assets, using deploy/public_html/index.php as the sole replacement for index.php. Preserve .env and storage/ contents and permissions. Keep archives and backups outside the domain directory.
