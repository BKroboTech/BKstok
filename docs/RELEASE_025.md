# BKstok v0.25 · Yayın hazırlığı

15 Aralık 2026 · feature/stock · 8f1042d üzerine yerel değişiklikler

**Karar önerisi — v1.0 canlı yayını beklemeli.** Hedef sunucu, gerçek telefonlar ve uzak CI için kabul kanıtı yok. Yerel değişiklikler henüz uzak depoda değil. [255 gereksinimin izleme tablosunda](TRACEABILITY.md) 187 uygulama veya kontrol kaydı, 58 kısmi, 9 planlanmış ve 1 açık satır var. TEC-026 güncel bağımlılık denetimiyle yerel kontrol grubuna alındı. Bunlar kabul yüzdesi değildir.

## Ana sayfa performansı

Ana sayfa artık GET /stock?overview=1 ile envanter kapsamındaki aktif ürünleri, stok toplamlarını, konum kimliklerini ve kapak bilgisini alır. Grafik için son altı takvim ayı veritabanında gruplanır. Viewer hareket sayılarını almaz. Diğer roller için aynı üyelik, kategori ve kaynak/hedef konum kısıtları uygulanır. Tam stok ekranı ve hareket geçmişi aynı kalır.

| Yerel ölçüm | Tam stok | Ana sayfa özeti |
|---|---:|---:|
| Sıkıştırılmamış yanıt | 1.326.373 bayt | 133.319 bayt |
| Medyan | 46,69 ms | 19,34 ms |
| En uzun istek | 48,54 ms | 20,83 ms |

500 sentetik ürün, 500 bakiye ve 2.000 hareket kullanıldı. Altı aylık aralığa giren 1.500 hareket doğrulandı. Her yol için ilk istek dışarıda bırakılarak 10 ardışık istek ölçüldü. Yanıt boyutu yaklaşık %89,9, medyan süre %58,6 azaldı. Süre PHP test süreci ile yerel MariaDB işlemini kapsar. Ağ, tarayıcı çizimi, eşzamanlı trafik ve fiziksel telefon yükü dahil değildir. Özet hâlâ tüm görünür ürünleri döndürür. Tam stok ekranı geniş geçmişler için ayrıca ölçülmelidir.

Tekrar ölçüm için yalnız bkstok_test üzerinde BKSTOK_BENCHMARK ortam değişkenini ilgili süreçte 1 yaparak StockTest::test_dashboard_payload_at_scale çalıştırın. SQL kayıtları test işlemi sonunda geri alınır. Süreye sabit kabul eşiği konmadı. Test, özetin tam yanıtın yarısından küçük olmasını da denetler.

## Yerel sonuçlar

- Git 2.56.1.windows.2, PHP 8.3.37, Laravel 13.46.0, Composer 2.11.4, Node 26.14.0, npm 11.21.3.
- MariaDB test grubunda GD ve EXIF açıkken 72 test ve 1.135 doğrulama geçti. Ayrı kalıcı kurtarma hedefi bu turda çalıştırılmadı. Kapanışta yerel MariaDB istemcisi sertifika doğrulamasının kapalı olduğunu bildirdi. Bağlantı yalnız 127.0.0.1 üzerindeydi.
- Geçici SQLite ve Edge üzerinde 12 genel senaryo geçti. TypeScript ve Vite derlemesi başarılı. Ayrı kurtarma tarayıcı senaryosu son olarak v0.24 aşamasında geçti.
- Composer strict doğrulama başarılı. Composer kilit denetimi ile npm audit bilinen açık bildirmedi. Bu sonuç denetim tarihine aittir. Git özel yol kontrolleri geçti. Tam geçmiş sır taraması yapılmadı.

## Ortam denetimi

Derlemeden sonra proje kökünde aşağıdaki komutlar çalıştırılabilir. Komutlar uygulama ayarlarını değiştirmez. Eksik kontrolde çıkış kodu 1 olur.

```text
php artisan bkstok:preflight
php artisan bkstok:preflight --release
```

İlk komut PHP, uzantılar, dizinler, Vite çıktısı ve PWA dosyalarını denetler. İkinci komut staging veya production ortamını, hata ayıklamayı, uygulama anahtarının varlığını, HTTPS adresini, oturum çerezlerini, veritabanı türünü ve özel dosya kökünü de denetler. Adres, anahtar ve parola değerlerini yazdırmaz. Veritabanı bağlantısını veya gerçek TLS sertifikasını sınamaz.

Yerel varsayılan CLI üzerinde EXIF ve GD WebP eksik. Geçici olarak php -d extension=gd -d extension=exif artisan bkstok:preflight geçti. Yayın denetiminde ayrıca yerel ortam, HTTP adresi ve güvenli çerez ayarı karşılanmadı. Yerel ayarlar değiştirilmedi. CLI bellek sınırı 128 MiB, dosya başına yükleme 2 MiB ve POST 8 MiB. 12 MiB medya ve 32 MiB arşiv yolları bu yapılandırmada tam kapasiteye ulaşamaz.

## Canlı yayın öncesi kontrol sırası

1. Yerel değişiklikleri inceleyin. GitHub private görünürlüğünü ve dal korumasını doğrulayın. Uzak CI sonuçları başarılı olmadan main birleştirmesi yapmayın.
2. Ayrı staging ortamında web kökünü yalnız public dizinine bağlayın. Web PHP ve CLI ayarlarını ayrı doğrulayın. InnoDB, yazılabilir özel depolama, disk ve inode, HTTPS, SMTP, cron, dış bağlantılar ve yedek anahtarlarının korunmasını test edin. Yükleme sınırını artırmadan önce disk, bellek ve istek limitlerini birlikte değerlendirin.
3. Aynı sürümle boş kurulum ve yükseltme deneyin. [Kurtarma](SYSTEM_RECOVERY.md) ve [yedek izleme](REPORTS_VAULT.md) adımlarını sınayın. Hedefte gerçek veri üzerine yazmayın. Uzak kopya, saklama ve kurtarma süreleri açık.
4. [Fiziksel cihaz listesini](PWA.md) sentetik verilerle tamamlayın. HEIC, QR, kamera ve uygulama geçişini raporlayın.
5. Kalan 68 satırı kanıt veya açık kapsam kararıyla değerlendirin. Ücretli sağlayıcı doğrulaması ve canlıya geçiş ayrı onay gerektirir.
