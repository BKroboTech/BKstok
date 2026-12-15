# Yerel sistem arşivi ve kalıcı kurtarma · v0.21

## Yetki ve kapsam

Bu komut yalnız yerel sistem yöneticisinin kabuk erişimi içindir. Web uç noktası yoktur. Envanter Admin rolü sistem yetkisi vermez. Kabuk ve özel disk izinleri işletim sisteminde sınırlandırılmalıdır. İşlem tüm çalışma alanlarını birlikte kapsar. Tek envanter için [envanter kasasını](REPORTS_VAULT.md) kullanın.

Sistem arşivi kullanıcıları, parola özetlerini, şifreli TOTP sırlarını, kurtarma kodu özetlerini, üyelikleri, envanter kayıtlarını, stok geçmişini, yüklenen medya ve türevlerini, içe aktarma incelemelerini, AI ayarlarını ve şifreli sağlayıcı anahtarlarını, olayları ve dönem kayıtlarını kapsar. Uygulama anahtarını, önceki şifreleme anahtarlarını ve arşiv parolasını ayrı güvenli kasada koruyun. Kaybolan anahtar bu arşivden çıkarılamaz.

Oturumlar, parola sıfırlama bağlantıları, cache, kuyruklar ve başarısız işler taşınmaz. Hedefte hatırlama belirteçleri temizlenir ve oturum sürümü artırılır. Önceki yedek dosyaları, sistem işlem günlüğü, harici zamanlama dosyası, sunucu, kaynak kodu ve .env dahil değildir. Yedek geçmişi taşındığı için eski dosyalar ayrıca korunmazsa panelde eksik görünebilir. Bu kapsam sunucunun tamamını yeniden kurmaya yetmez.

## Yedekleme

1. Yerel MariaDB bağlantısı 127.0.0.1 üzerinden olmalı. APP_ENV local, bağlantı mysql, DB_URL ve socket boş olmalı. PHP Sodium, BCMath ve PDO MySQL gerekir. Kaynak ve hedef migration sürümleri eşleşmelidir. v0.21 için 000016 restore_receipts, v0.22 için ayrıca 000017 vault_monitors gerekir.
2. Bakım penceresinde yazan süreçleri, kuyrukları ve zamanlayıcıyı durdurun. Laravel bakım moduna geçin. Komut bakım modunu kontrol eder. Ayrı çalışan süreçleri kendisi durdurmaz.
3. Etkileşimli kabukta `php artisan bkstok:system backup` çalıştırın. Kapsamı doğrulayıp bağımsız, rastgele 24–256 bayt arşiv parolasını gizli istemde iki kez girin. Komut satırına veya Git dosyalarına yazmayın.
4. Başarılı çıktıda arşiv kimliği, satır ve dosya sayısını kaydedin. Dosya özel diskte `system/{id}.bksafe` konumundadır. BKSYSTEM v1 biçimi envanter arşivinden ayrıdır. Argon2id ve XChaCha20-Poly1305 kullanılır. Tek kayıt veya medya parçası sınırı 16 MiB. Her aktarım son doğrulama kaydı gerektirir.
5. İşlem sonucunu özel diskte system/events.jsonl üzerinden kontrol edin. Bakım penceresini kapatmadan önce diğer işlemlerin durumunu kontrol edin. Otomatik açma veya dağıtım yapılmaz.

## Güncelleme öncesi kopyalar · v0.26

Yukarıdaki bakım ve yetki adımlarından sonra normal yedek komutu yerine `php artisan bkstok:system backup --pre-update` çalıştırın. İşlemleri sırayla yürütün. Bu komut güncelleme başlatmaz. Otomatik dağıtım bağlantısı yoktur.

Yeni arşivin kimliği, kayıt zamanı ve SHA-256 özeti özel diskte system/pre-update.jsonl dosyasına eklenir. Komut son beş kaydı (henüz beş yoksa mevcut kayıtları) yeniden okuyarak arşivlerin özetlerini doğrular. verified_archives en yeniden eskiye kimlikleri gösterir. Eski kopyalar silinmez. Kayıt dosyasını arşivlerle birlikte koruyun. Yerel özet kontrolü kayıt dosyasının kaybını veya arşivle birlikte değiştirilmesini tespit edemez. Yalıtılmış kurtarma denemesini ayrıca yapın.

Başarısız çıkışta güncellemeyi durdurun. Yeni arşiv oluşturulmuş olsa bile önceki kopyaları ve kayıt dosyasını inceleyin. Mevcut yerel sistem yöneticisi yetkisi ve bakım koşulu korunur. Veritabanı şeması değişmez. UpdateBackupsTest sahte diskle pencereyi, eksik ve değiştirilmiş dosyaları ve restore seçeneğinin reddini sınar.

## Yalıtılmış geri yükleme

- Aynı uygulama sürümü ve aynı uygulama anahtarı ile ayrı, boş bir MariaDB hedefi hazırlayın. Adı bkstok_restore_ ardından 16 küçük onaltılık karakterden oluşur. Hedefe özel hesap kullanın. Temiz migration çalıştırılmış olmalı. migrations dışında herhangi bir dolu tablo, farklı şema veya beklenmeyen tablo kabul edilmez.
- `php artisan bkstok:system restore --archive=<UUID> --target=<hedef>` komutunda yer tutucuları değiştirin. Kapsamı onaylayın, arşiv parolasını ve hedefe özel MariaDB kimlik bilgilerini etkileşimli girin. Komut kaynak bağlantısını hedefe çevirmeden ayrı bağlantı açar.
- MariaDB yabancı anahtar denetimi açık kalır. Hiyerarşi bağlantıları düğümlerden sonra kurulur. Negatif stok, satır sayısı, medya sahibi, orijinal SHA-256, yazılan dosyaların özeti, şifreli TOTP ve AI alanları denetlenir. Şema kontrolü otomatik sayaç değerlerini ve 000005 geri alımından kalabilen tek bir ek purchases_product_lookup indeksini dikkate almaz. Silinmiş kayıtların en yüksek sayaç değeri korunmayabilir.
- Başarıda hedefin restore_receipts kaydıyla işlem kimliğini, arşivin SHA-256 özetini, satır ve dosya sayısını karşılaştırın. Kurtarılan dosyalar özel diskte `restores/{receipt}/media` altındadır. Veritabanı düz metin uygulama kayıtları ve dosyalar hassastır. İzole özel depoyu koruyun.
- Doğrulama hatasında hedef işlemi geri alınır ve yalnız o denemenin medya klasörü temizlenir. Süreç çökmesi, disk hatası veya commit sırasında bağlantı kesilmesi halinde kalan klasör ve hedef birlikte incelenmelidir. Belirsiz durumda hedefi kullanmayın. Yeni boş hedefle tekrar deneyin. Kaynağa geri yazım yoktur.
- Uygulamayı hedefe yönlendirme, gerçek verinin üzerine yazma, uzak kopya ve canlıya geçiş burada yapılmaz. Gerçek yükte süre, kapasite, RPO ve RTO doğrulanmadı.

## Doğrulama

### v0.26 · 15 Aralık 2026

MariaDB 11.4.14 üzerinde yalnızca yerel erişime açık yeni bir örnekte kaynak ve hedef için ayrı kullanıcılar ve iki temiz şema kullanıldı. ReportTest::test_system_archive_and_isolated_mariadb_restore ayrı hedefle çalıştı. Yabancı anahtar denetimi kapalı hedef reddedildi. Kullanıcı, kurtarma kaydı ve geri yüklenen dosya oluşmadı. Denetim yeniden açıldıktan sonra bozuk arşiv denemeleri ve geçerli arşivden kurtarma başarılı şekilde sınandı.

Yeniden bağlantıdan sonra kurtarma kaydındaki arşiv kimliği, SHA-256, satır ve dosya sayıları kaynakla eşleşti. Üst konum ilişkisi korundu. Dolu hedefe ikinci yükleme reddedildi. Tüm PHP paketi 74 test ve 1.202 doğrulamayla geçti. Ayrı hedef değişkenleri verilmediğinde testin yalnızca ilk bölümü çalışır.

Bu aşama mevcut yetki ve şemayı kullanır. Migration gerekmez. Uzak kopyadan kurtarma, anahtar erişimi, hizmetin yeniden açılması ve gerçek yükte veri kaybı ile kesinti süreleri henüz doğrulanmadı.

### Önceki deneme

ReportTest::test_system_archive_and_isolated_mariadb_restore normal koşuda arşiv oluşturmayı ve kaynak hedefinin reddini sınar. Ayrı hedef bölümü yalnız BKSTOK_TEST_RESTORE_DB, BKSTOK_TEST_RESTORE_USER ve BKSTOK_TEST_RESTORE_PASSWORD geçici test ortamına sağlanınca çalışır. Kaynak bkstok_test ve sahte özel disk kullanılır. v0.21 denemesinde MariaDB 11.4.14 üzerinde yeni hedefte migration çalıştırıldı. Yanlış parola, farklı APP_KEY, son baytı değiştirilmiş ve kesilmiş arşiv, dolu hedef, yeniden bağlantı, ikinci envanter, stok, 2FA sırrı ve dört medya parçası sınandı. Test sonunda yalnız deneme için oluşturulan kullanıcı ve veritabanı kaldırıldı. Etkileşimli operatör akışı gerçek veriyle çalıştırılmadı.
