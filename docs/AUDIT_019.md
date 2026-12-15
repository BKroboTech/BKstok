# BKstok v0.19 kabul değerlendirmesi

14 Aralık 2026 · feature/stock · 8f1042d ve henüz commit edilmemiş v0.16–18 değişiklikleri

**Öneri — v1.0 canlı kullanımını erteleyin.** Önce hesap kurtarma, kalıcı veri kurtarma ve hedef ortam kanıtları gerekiyor. Bu öncelik sırası bir çalışma önerisidir. Onaylı kapsam değişmedi.

## 255 gereksinimin dağılımı

[Onaylı katalog](REQUIREMENTS.md) ile [izleme tablosu](TRACEABILITY.md) kimlik ve başlık düzeyinde karşılaştırıldı. Son sütundaki durumun başında Kısmi, Planlandı veya Açık yazmayan satırlar kayıt sütununa alındı. Bu sütun uygulama, test, sürüm ve ortam kontrollerini birlikte sayar. Her özellik için ayrı kabul yapılmadı.

| Grup | Toplam | Kayıt | Kısmi | Planlandı | Açık |
|---|---:|---:|---:|---:|---:|
| FR | 19 | 19 | 0 | 0 | 0 |
| USR | 18 | 18 | 0 | 0 | 0 |
| CAT | 18 | 17 | 1 | 0 | 0 |
| PRD | 24 | 24 | 0 | 0 | 0 |
| MED | 28 | 21 | 6 | 0 | 1 |
| AI | 38 | 13 | 25 | 0 | 0 |
| STK | 44 | 44 | 0 | 0 | 0 |
| BAK | 36 | 16 | 11 | 9 | 0 |
| TEC | 30 | 14 | 13 | 3 | 0 |
| **Toplam** | **255** | **186** | **56** | **12** | **1** |

GitHub depo bilgisi BKroboTech/BKstok görünürlüğünü private olarak döndürdü. TEC-016 bu nedenle planlananlardan kontrol kaydına taşındı. v0.18 toplamına göre tek değişiklik budur. 69 satırın ek çalışma veya doğrulamaya ihtiyacı var. Bunlar eşit büyüklükte işler değildir. İlk sayımda 17 satırda doğrudan PHPUnit metodu adı vardı. TraceabilityTest tablo yapısını ve açık metot başvurularını denetler. İşlevsel kapsamı tek başına ölçmez.

## Canlı kullanım öncesi öncelikler

1. **Yönetici hesabına erişim.** USR-015 için TOTP mevcut. [Kimlik belgesi](IDENTITY.md) cihaz kaybı durumunda kurtarma kodu ve doğrulanmış destek akışının eksik olduğunu kaydediyor. Kodda ve testlerde kurtarma kodu akışı bulunamadı. USR-013 parola sıfırlama bu riski kapatmıyor. Önerilen kabul senaryosu tek kullanımlık kurtarma, tekrarın reddi, eski oturumların iptali ve güvenlik kaydıdır. Yöntem kullanıcı kararı bekler.
2. **Veri kurtarma.** BAK-001, 002, 008, 014, 015, 018, 029–031. InventoryVault şifreli arşivi bellekte SQLite ile sınar. Hesaplar, uygulama anahtarları ve tam sistem yapılandırması dışarıda kalır. İkinci bir yalıtılmış MariaDB ortamında şema, medya özetleri, stok, ilişkiler ve diğer envanterin değişmediği doğrulanmalı. Güncelleme öncesi kopya, bakım ve geri dönüş sınanmalı. 24 saat veri kaybı ve 4 saat kurtarma hedefleri ölçülmedi.
3. **Yedek işletimi.** BAK-004, 007, 009–012, 019, 021. [Yerel zamanlama](REPORTS_VAULT.md) varsayılan kapalı. Arşiv sınırı 32 MiB. Saklama tarihi silme uygulamıyor. Yazım sonrası hata geçmişte görünmeyen dosya bırakabilir. Yönetim paneli başarılı kayıtları topladığı için disk kotası ayrıca izlenmeli. Artımlı medya, zincir koruması, bağımsız uzak hedef, anahtar kurtarma ve uyarı kanalı doğrulanmalı. Hedef ve anahtar yönetimi kararı gerekiyor.
4. **Ortam ve erişim.** BAK-032, TEC-010, 012, 017, 021, 022, 024–026, 028. Hedef PHP uzantıları, HTTPS, cron, özel depolama, yükleme ve bellek limitleri, temiz MariaDB kurulumu, veri içeren yükseltme, bağımlılık denetimi ve uzak CI sonucu bekliyor. Yerel varsayılan PHP CLI içinde GD, EXIF ve Imagick yüklü görünmedi. Testler GD ve EXIF açık çalıştı. MediaImage::render WebP ister. İşlem ve dosya yetkileriyle birlikte farklı envanterde zamanlanmış görev, dışa aktarma ve cache erişimi sınanmalı. CI başarılı olmadan main birleşimi yapılmamalı.
5. **Cihaz ve dosya güvenliği.** MED-007, 017, 026, 027 ve TEC-007. Gerçek iPhone ve Android üzerinde kamera, HEIC dönüşümü, PDF çizimi, PWA kurulumu, oturum kilidi ve çıkış sonrası gizlilik doğrulanmalı. Zararlı dosya kontrolünün kapsamı açık. [PWA kabul listesi](PWA.md) ve [medya sınırları](MEDIA.md) kullanılmalı.

## Kalan işlerin tamamlayıcı grupları

- **AI ve katalog** — CAT-011, MED-011–013, AI-003–017, 024, 027, 028, 030, 032, 034, 036. [AI entegrasyonu](AI_API.md) sahte yanıtlarla sınandı. Katalog işlemi ışık ve kontrastla sınırlı. Model doğruluğu, maliyet, kaynak kalitesi, görsel üretimi, kutu analizi, tekrar eşleştirme ve yeniden araştırma açık. Gerçek sağlayıcı için ayrı onay gerekir. CAT-012 paket eşlemesiyle sınırlı. Imports.vue tahmin, belirsizlik ve çelişki içeren değerleri seçime kapatıyor.
- **Taşınabilirlik** — AI-018–020, BAK-025, 035. Tek ürünlü taslak paket ve ek dosya sınırları için [paket belgesine](AI_PACKAGE.md) bakın. PDF çıktısı tarayıcı yazdırmasına dayanıyor. Ek dosyalı içe ve dışa aktarmanın kayıpsız dönüş testi bekliyor.
- **Mimari ve sürüm** — TEC-006, 009, 015, 018, 027, 029. API sözleşmeleri, modül sınırları, sağlayıcı ayrımı, sürüm etiketleri ve yayın kanıtı gözden geçirilmeli. Yerel Git etiketi görülmedi. Onaylı yol haritası v1.0 öncesi sabit sayıda ek sürüm belirtmiyor.

## Kanıt ve sınırlar

- Bu denetimde yerel MariaDB bkstok_test üzerinde PHP 8.3.37, GD ve EXIF ile 63 test ve 996 doğrulama geçti. StockConcurrencyTest iki operatörün son birimi iki kez harcamasını, ReportTest dönem tekrarını ve yalıtılmış doğrulamayı sınıyor. MariaDB kapanışında yerel istemci sertifika doğrulaması uyarısı verdi.
- Son v0.18 turunda 11 Edge testi, TypeScript ve üretim derlemesi geçti. v0.19 yalnız belge değişikliği içerdiğinden bu üç kontrol tekrarlanmadı. Gerçek cihaz, ücretli API, canlı sunucu ve uzak CI çalıştırılmadı.
- Git dizininde .env, private-local, .bksafe veya SQLite dosyası görülmedi. Örnek özel yollar ignore kontrolünü geçti. Tüm Git geçmişi için sır taraması yapılmadı. v0.16–18 yerel değişiklikleri GitHub görünürlük kontrolüyle yedeklenmiş sayılmaz.
- [Yol haritasındaki](ROADMAP_TEST.md) eski açık kararlar listesinde değerleme hâlâ yer alıyordu. Son satın alma fiyatı, sahip olunan miktar ve ayrı para birimi toplamları [rapor belgesinde](REPORTS_VAULT.md) kayıtlı. Kur dönüşümü uygulanmıyor.
