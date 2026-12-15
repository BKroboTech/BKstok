# Kullanıcı yönetimi ve güvenlik olayları

## Güvenilir cihazlar · USR-012

000018_trusted_devices migration adımı uygulama güncellemesinden önce çalıştırılır. Güven kayıtları ve kapsam izinleri kurtarma arşivine girmez. Sunucuda sabit süre yoktur. HTTPS üzerinde yalnız ilgili sunucuya gönderilen HttpOnly çerez her açılışta yenilenir. Tarayıcının çerez saklama sınırı, profil değişimi, çıkış, parola veya iki adımlı doğrulama değişikliği yeniden giriş gerektirir. Ortak cihazda güveni açmayın. Güvenilen profili kullanan herkes hesaba girebilir.

Girişte Bu cihaza güven ve cihaz adı seçilir. İlk parola değişimi ve kurtarma akışında güven verilmez. Hesap güvenliği → Güvenilir cihazlar bölümünde mevcut parola ile kaldırılır. Kullanıcılar → ilgili üye üzerinden yalnız seçili envanterde cihaz erişimi kaldırılır. Yeni parolalı giriş hakkı korunur. Tam erişim kesmek için üyeyi kilitleyin. Oturumlar listesi tek oturumu yönetir, kalıcı güven için cihaz listesini kullanın.

Güvenilmeyen profilde F5 aynı sekmede geçerli oturum kanıtını kullanır. Yeni sekmede açma aynı tarayıcıdaki eski oturumu kapatır. Oturum süresi dolmuşsa parola gerekir. Tarayıcının açık sekmeyi bellekten sürdürmesi yeni açılış sayılmayabilir. Bilgisayarı başkasına bırakmadan önce Çıkış kullanın.

## v0.15 olay geçmişi

- Hesap güvenliği → Hesap olaylarım kişisel son 50 olayı gösterir. Oturum açma ve kapatma, parola, PIN, hızlı kilit, iki aşamalı doğrulama ve cihaz sonlandırma işlemlerinin sonucu kaydedilir. Oturum açmada mevcut bir kullanıcı bulunması gerekir. Bilinmeyen adlar, hız sınırına takılan istekler ve doğrulama öncesi reddedilen girişler hesap geçmişine yazılmaz.
- Kullanıcılar → Yetki matrisi yalnız seçili envanterin yöneticisine açıktır. Sunucunun hesapladığı üyelik izinleri gösterilir. Kategori ve konum kapsamı, geçerli oturum ve işleme özgü ek koşullar ayrıca uygulanır. Rapor indirmede rapor ve dışa aktarma birlikte gerekir.
- Kullanıcılar → Envanter güvenlik olayları son 50 envanter olayını gösterir. Üyelik değişiklikleri ayrı son 30 işlem panelindedir. Rapor, yedek, AI ayarı, orijinal medya isteği, tablo aktarımı, ad değişikliği ve geçerli üyeden gelen izin reddi kayıtlarının kapsamı envanterle sınırlıdır. Yalnız başarısız işlemler seçeneği görüntülenen kayıtları süzer.
- Hesap olayları kullanıcı kimliği, işlem, sonuç ve zaman içerir. Envanter yedeklerine girmez. Panelde istek içeriği, parola, PIN, anahtar, IP adresi veya oturum kimliği tutulmaz. Otomatik silme veya dış bildirim eklenmedi. Saklama politikası açık.
- 000012_account_events migration dosyası gereklidir. Geri alma hesap geçmişini siler. Yerel doğrulama IdentityTest, ProductTest, FoundationTest, MediaTest ve identity.spec.ts kapsamındadır.

## v0.2.0 kullanıcı yönetimi

## Yerel deneme

1. Kurulum rehberine göre yerel sunucuyu açın. Geliştirme için `php artisan migrate`, ayrı test hesabıyla `php artisan migrate --env=testing` kullanın.
2. Yerel boş örnek alan için `php artisan bkstok:demo --admin` çalıştırın. Komut yalnızca local ortamında, yerel bkstok veritabanında çalışır. demo-admin için parolayı bir kez gösterir. Mevcut hesabı değiştirmez. Parametresiz çağrı farklı bir çalışma alanında Viewer oluşturur.
3. `npm.cmd run build` ve `php artisan serve --host=127.0.0.1` sonrasında yöneticiyle giriş yapın. Envanter satırından Kullanıcılar bölümünü açın. Kendi alanınıza yeni bir kullanıcı ekleyin. Benzersiz kullanıcı adı ve e-posta gerekir. Geçici parolayı güvenli bir kanalla paylaşın.
4. Kullanıcı ilk oturumda parolasını değiştirmelidir. En az 12 karakter ve en fazla 72 bayt kabul edilir. Hesap güvenliği paneli üzerinden kendi parolasını, açık oturumlarını, PIN ve iki aşamalı doğrulamayı yönetebilir.

## Yetki sınırları

- Yönetim adresi `/api/workspaces/{workspace}/inventories/{inventory}/members`. GET listeyi ve son 30 yönetim olayını döndürür. POST yeni kullanıcı, workspace üyeliği ve envanter rolünü tek transaction içinde oluşturur. PATCH /{member} için edit, revoke ve reset tanımlıdır. Mevcut başka bir hesaba otomatik üyelik verilmez.
- Envanter yöneticisi kendine işlem yapamaz. Pasifleştirme, kilitleme ve oturum iptali bu envanterle sınırlıdır. İptal edilen oturum diğer envanterlerde devam eder. Rol veya durum değişikliği sonrası yeni oturum gerekir. Son giriş alanı aktif üyelikle yapılan son hesap girişini gösterir.
- Viewer ve Operator üye yönetemez. Viewer kendi kimlik güvenliği ve oturumları dışında yazamaz. Operatör için açıkça seçilen işlem kodları saklanır. Henüz mevcut olmayan ürün, stok, rapor ve AI servislerinde ilgili kontrol her işlemde ayrıca uygulanmalıdır. Konum ve kategori kısıtları v0.3 veri modeline bağlıdır. Sistem yöneticisine örtük envanter erişimi yoktur.
- Parola sıfırlama işlemi kullanıcı hesabı genelindedir. Yönetici parola belirleyemez. SMTP yapılandırılmadıysa API 503 döner. Gönderimden önce MAIL_MAILER=smtp, SMTP bağlantısı, gönderen ve doğru HTTPS APP_URL doğrulanmalıdır. Bağlantı 60 dakika içinde bir kez kullanılabilir. Parola değişikliği diğer oturumları geçersiz kılar. Sıfırlama iki aşamalı doğrulamayı kaldırmaz.
- Altı haneli PIN mevcut oturumun manuel kilidini açar. Parola yerine kullanılamaz. Cihaz listesi için SESSION_DRIVER=database gereklidir. TOTP kurulumu için doğrulama uygulamasına gizli anahtarı elle girin. Kurulum 10 dakika geçerlidir. Kabul edilen 30 saniyelik kod yeniden kullanılamaz. Cihaz kaybında aşağıdaki tek kullanımlık kurtarma kodları kullanılabilir. Cihazı ve kodları birlikte kaybedenler için doğrulanmış destek akışı henüz yoktur.

## v0.20 · Cihaz kaybı ve kurtarma

- Yeni 2FA kurulumunda sekiz kod yalnızca bir kez görünür. Kodları doğrulama cihazından ayrı güvenli bir yerde saklayın. Önceden 2FA açılmış hesaplar için kendiliğinden kod üretilmez. Cihaz halen erişilebilirken Hesap güvenliği bölümünde mevcut parola ve yeni uygulama koduyla Kurtarma kodlarını yenile seçeneğini kullanın. Aynı 30 saniyelik uygulama kodunu tekrar kullanamazsınız.
- Yenileme eski listeyi ve diğer oturumları iptal eder. 2FA kapatılınca bütün kodlar silinir. 000015 migration ile users.recovery_hashes yalnızca 128 bit rastgele kodların SHA-256 özetlerini tutar. Hesap durumu yalnız kalan sayıyı gösterir. Migration geri alınırsa mevcut kurtarma kodları kaybolur.
- Girişte Doğrulama cihazımı kaybettim seçeneğini açın. Kullanıcı adı, parola ve bir kurtarma kodu girin. Gösterilen yeni anahtarı uygulamaya ekleyin. Aynı tarayıcıda 10 dakika içinde yeni cihazın altı haneli kodunu girin. Süre dolarsa işlemi yeniden başlatın. İlk adım oturum açmaz.
- Son onayda kullanıcı satırı kilitlenir. Kullanılan kod, eski cihaz anahtarı, bekleyen parola sıfırlama bağlantısı ve diğer oturumlar geçersiz olur. Diğer kurtarma kodları kullanılabilir. Kurulum, yenileme ve kurtarma olayları hesap geçmişinde görünür. Parola sıfırlama 2FA yerine geçmez.
- Tarayıcı doğrulaması için ayrı test veritabanı kullanan npx playwright test --config=playwright.recovery.config.ts --workers=1 komutunu genel tarayıcı testinden ayrı çalıştırın.

## Doğrulama

MariaDB üzerinde ileri, geri ve ileri migration. `php vendor/bin/phpunit` ile 12 test ve 113 doğrulama. `npm.cmd run check`, `npm.cmd run build`, Composer ve npm denetimleri. Edge üzerinde `npx playwright test` ile üç test. Tarayıcı testleri her seferinde .tools altında bağımsız SQLite fixture oluşturur. SMTP teslimatı, gerçek cihaz ve GitHub Actions çalışması doğrulanmadı.

Migration geri alındığında ikinci faktör sırları, oturum sürümleri, erişim kısıtları ve üyelik olayları silinir. Canlı veride tek başına geri almayın. Tutarlı veritabanı yedeği ve uyumlu sürümle geri dönülmelidir.
