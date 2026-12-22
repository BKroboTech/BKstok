[Türkçe](INSTALL.md) · [English](INSTALL.en.md) · [Deutsch](INSTALL.de.md)

# Kurulum


Bu adımlar boş bir **yerel deneme ortamı** içindir. Var olan kurulumda anahtar üretmeyin veya ortam dosyasını değiştirmeyin.

### 1 · Gereksinimler

| Araç | Önerilen deneme ortamı |
|---|---|
| PHP | 8.3, Composer 2 |
| Veritabanı | MariaDB 11.4, ayrı yerel kullanıcı |
| Arayüz | Node.js 26 ve npm |
| Dosya işleme | GD, ZIP AES-256 ve güncel ClamAV imzaları |

`php -m` ile pdo_mysql, pdo_sqlite, mbstring, intl, fileinfo, bcmath, sodium, zip, openssl, curl, dom, xmlreader, exif ve gd eklentilerini kontrol edin.

### 2 · Kaynakları alın

```sh
git clone https://github.com/BKroboTech/BKstok.git
cd BKstok
```

ZIP kullandıysanız arşivi açın ve `artisan` dosyasının bulunduğu dizine geçin. Aşağıdaki komutlar Bash ve PowerShell için ortaktır.

```sh
php -r "is_dir('storage/framework/cache/data') || mkdir('storage/framework/cache/data',0750,true);"
php -r "is_dir('storage/framework/sessions') || mkdir('storage/framework/sessions',0750,true);"
php -r "is_dir('storage/framework/views') || mkdir('storage/framework/views',0750,true);"
php -r "is_dir('storage/logs') || mkdir('storage/logs',0750,true);"
php -r "if (!file_exists('.env')) copy('.env.example','.env');"
composer install
npm ci --ignore-scripts
```

### 3 · Veritabanını bağlayın

Veritabanı yöneticinizde `bkstok` adlı boş bir veritabanı oluşturun. Yalnız bu veritabanına yetkili bir kullanıcı tanımlayın. Yerel `.env` içinde aşağıdaki değerleri düzenleyin. Kullanıcı ve parola satırlarını kendi bilgilerinizle doldurun.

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

### 4 · İlk açılış

```sh
php artisan key:generate
php artisan migrate
npm run check
npm run build
php artisan bkstok:demo --admin
php artisan serve --host=127.0.0.1
```

[Deneme sayfasını açın](http://127.0.0.1:8000). `demo-admin` ve terminalde bir kez gösterilen parolayla giriş yapın. [Örnek ürün akışını](../TANITIM.md) deneyin. Sunucuyu Ctrl+C ile durdurun.

### 5 · Sorun giderme

| Belirti | Önce kontrol edin |
|---|---|
| Veritabanı bağlantı hatası | MariaDB çalışıyor mu? Port ve kullanıcı yetkisi doğru mu? |
| Vite manifest hatası | `npm run build` tamamlandı mı? |
| Demo komutu reddedildi | Ortam local, sunucu yerel ve veritabanı adı bkstok olmalı. |
| Yükleme reddedildi | `BKSTOK_CLAMSCAN` mutlak yolu ve tarama izinlerini kontrol edin. |

### Testler

Ayrı `.env.testing` oluşturun. `APP_ENV=testing` ve `DB_DATABASE=bkstok_test` kullanın. Test hesabı yalnızca boş test veritabanına erişebilmeli. İlk seferde `php artisan key:generate --env=testing` çalıştırın. Ardından `php artisan migrate --env=testing` ve `php vendor/bin/phpunit` ile doğrulayın.

Windows üzerinde Edge, diğer sistemlerde Playwright Chromium kullanın. Giriş denemelerinin birbirini etkilememesi için [GitHub testlerindeki](.github/workflows/foundation.yml) iki grubu ayrı çalıştırın.

```sh
npx playwright test --workers=1 --grep-invert 'Kalıcı cihaz|F5 korunur|Envanter paneli|TR EN DE'
npx playwright test --workers=1 trust.spec.ts workspace.spec.ts languages.spec.ts
```

### Canlı ortama geçmeden önce

Web kökü değiştirilebiliyorsa yalnızca `public/` dizinine yönlendirin. HTTPS, üretim ortamı, kapalı hata gösterimi, ayrı erişim yetkileri ve güvenli çerezleri doğrulayın. Demo veritabanını taşımayın. `php artisan bkstok:preflight` sonucunu inceleyin. Dosya taramasını, zamanlanmış görevleri ve [yalıtılmış geri yüklemeyi](SYSTEM_RECOVERY.md) ayrıca sınayın.

## SFTP

Varsayılan olarak kapalıdır. Zamanlanmış envanter yedeklerini kopyalamak için yalnız ilgili harici plan kaydına `"remote": true` ekleyin. Ayrı bir SFTP hesabı kullanın. Anahtarı proje ve web kökü dışında saklayın. Sunucunun SHA256 parmak izini bağımsız bir kanaldan doğrulayın. Kopyalar otomatik silinmez. Uzak kopyayı indirip yalıtılmış ortamda geri yüklemeyi sınayın.

`BKSTOK_VAULT_PLAN_FILE`, `BKSTOK_SFTP_HOST`, `BKSTOK_SFTP_PORT`, `BKSTOK_SFTP_USER`, `BKSTOK_SFTP_KEY_FILE`, `BKSTOK_SFTP_FINGERPRINT`, `BKSTOK_SFTP_ROOT`

```sh
php artisan bkstok:vault-due
```

## Sabit web kökü

Her güncellemede uygulamayı doğrudan alan adı dizininde tutun. Sürüm klasörü oluşturmayın. Yalnız public_html/ web erişimine açık olmalıdır. public/ içeriğini gizli dosyalar ve derlenmiş varlıklarla birlikte public_html/ içine eşitleyin. index.php için yalnız deploy/public_html/index.php şablonunu kullanın. .env ve storage/ içeriğini ve izinlerini koruyun. Arşivleri ve yedekleri alan adı dizini dışında tutun.
