# Değişiklik geçmişi

Biçim [Keep a Changelog](https://keepachangelog.com/tr-TR/1.1.0/) esas alınır; proje [Semantik Sürümleme](https://semver.org/lang/tr/) kullanır. 0.33.1 ve öncesi sade madde listesidir.

## [0.34.1] - 2026-12-22

### Değişti
- README tek dosyada toplandı: üç dilde aynı bölümler, iki açık ve iki koyu ekran görüntüsü.
- Git iş akışı belgelerine son sürüm, README ve ikon standartları eklendi.

## [0.34.0] - 2026-12-22

### Eklendi
- Türkçe, İngilizce ve Almanca JSON sözlükleri, anahtar ve yer tutucu denetimi, çevrimdışı ekran testleri ve PHPStan analizi eklendi.
- Zamanlanmış envanter yedekleri için isteğe bağlı, bütünlüğü doğrulanan SFTP kopyası eklendi.

### Değişti
- Arayüz renkleri ve ölçüleri ortak CSS değişkenlerine taşındı. CSV ve XLSX raporları seçilen dilde başlıklarla indirilebilir.

### Güvenlik
- league/commonmark 2.11.1 sürümüne güncellendi.

### Düzeltildi
- Yayın işinde açıklamalı etiketin yerel kopyasının commit ile değiştirilmesi önlendi. Etiket hedefi ve main ucu ayrıca doğrulanır.

## [0.33.3] - 2026-12-20

### Eklendi
- Üç dilde kurulum ve kullanım kılavuzları ile etiket doğrulamalı kaynak ZIP, SHA-256 ve sürüm notu otomasyonu eklendi.

### Değişti
- Arayüz sürümü kökteki `VERSION` dosyasından alınır. README aynı dosyaya bağlanır.

### Düzeltildi
- Git iş akışı belgelerindeki ikinci sürüm kaynağı kaldırıldı.

### Güvenlik
- Tüm Git geçmişi denetlenir. Test istisnası tek bir eski sahte parola bulgusuyla sınırlandı.
- Yerel ayarlar Git kapsamı dışında tutulur. İletişim adresi arayüzden ve testten kaldırıldı.

## [0.33.2] — 2026-12-20

### Güvenlik
- `guzzlehttp/guzzle` 8.8.1 ve `guzzlehttp/psr7` 3.7.0'a güncellendi (GHSA-jxpx-53gf-mvvw). Kurulumda `composer.lock` ile bağımlılıkları yenileyin.

### Düzeltildi
- İzlenebilirlik belgesi, v0.33.0'da yeniden adlandırılan `AiTest` testine işaret edecek şekilde güncellendi (CI'daki `TraceabilityTest` hatası).

### Eklendi
- `docs/GIT_WORKFLOW.md` (+ `.en.md`, `.de.md`): BKroboTech projeleri için ortak dal, commit, sürüm ve release notu düzeni.
- `VERSION` dosyası (`package.json` ile aynı sürüm), `.gitleaks.toml` ve tam geçmişi tarayan gizli bilgi taraması iş akışı.

## [0.33.1] — 2026-12-17

- 10 dosya seçim alanına ikonlu, mobil uyumlu ortak düğme ve seçilen dosya adı eklendi. Kamera ve çoklu seçim korundu. Yetki veya şema değişikliği yok.

## [0.33.0] — 2026-12-17

- Ücretsiz ürün asistanı. Yerel barkod ve fotoğraf analizi, ISBN sorgusu, JSON ve paket oluşturma. Ücretli çağrılar ve Ollama kapalı. Şema değişmedi.

## [0.32.1] — 2026-12-17

- Envanterde uzun kategori adlarının üst üste binmesi düzeltildi.

## [0.32.0] — 2026-12-17

- Kitaplık ve elektronik şablonları, toplu kategori yolları, Excel ve JSON aktarımı, değişiklik önizlemesi ve isteğe bağlı arşiv eşitlemesi.
- Envanterde hiyerarşik konum ve kategori, ürün etiketi ve ad filtreleri. Yeni veritabanı şeması gerekmiyor.

## [0.31.0] — 2026-12-16

- Altı Symfony bileşeni 7.4.27 güvenlik sürümüne güncellendi. Kurulumda composer.lock ile bağımlılıkları yenileyin.

- Depolama için çok seviyeli toplu oluşturma, üç şablon, kod önizlemesi ve çakışmada tüm işlemi geri alma. Veritabanı değişikliği yok.

## [0.30.2] — 2026-12-16

- iPhone durum çubuğundaki sabit koyu katman kaldırıldı. Giriş ve envanter başlıkları güvenli alanın 24 px altında başlar.

## [0.30.1] — 2026-12-16

- iPhone ana ekranı için yeni simge adresi ve bağımsız uygulamada koyu durum çubuğu zemini.

## [0.30.0] — 2026-12-16
- Giriş ekranı, masaüstü menüsü ve mobil Diğer menüsüne üç dilli Hakkında penceresi eklendi. Sürüm, geliştirici, iletişim, depo, sürüm notları ve lisans bağlantıları gösterilir.
- Yalnızca arayüz derlemesi gerekir. Veritabanı geçişi ve yeni izin gerekmez.

## 2026-12-16 · Lisans
- BKstok, MIT lisansıyla yayımlandı. Telif sahibi BKroboTech.

## 2026-12-16 · Belgeler
- İletişim tablosu ve geliştirici imzası BKtiroid ile aynı düzene getirildi.
- Üç dilde tanıtım, örnek stok hareketleri, test komutları ve özel güvenlik bildirimi bağlantısı güncellendi.

## [0.29.0] — 2026-12-15
- TR, EN ve DE arasında geçiş, tarayıcıda dil tercihi, yerel sayı gösterimi ve mobil oturum testleri eklendi.
- Dil seçimi sayfayı yeniler. Kullanıcı kayıtları ve izinler değişmez. Veritabanı geçişi gerekmez.
## [0.28.0] · Ön sürüm — 2026-12-15
- Üç dilde tanıtım, örnek atölye, kurulum ve güvenlik rehberleri eklendi.
- BKstok simgesi ve menü yazısı BKmail ve BKtiroid renkleriyle yenilendi. Poppins ExtraBold harfleri, SVG ana dosya ve küçük boyutlara özel favicon eklendi.
- Cihaz güveni isteğe bağlıdır. Güvenilmeyen yeni açılışlarda parola, aynı sekmede yenilemede sunucu doğrulaması gerekir. Hesap sahibi cihazı, yönetici yalnız envanter erişimini kaldırabilir. [Kurulum ve sınırlar](docs/IDENTITY.md)
- v0.26 yerel sistem yedeğine --pre-update seçeneği eklendi. Son beş güncelleme öncesi arşivin SHA-256 özetleri kontrol edilir. Eski arşivler korunur.
- v0.26 medya ve .bkstok yüklemeleri için yerel ClamAV kontrolü eklendi. Hazırlık ve yayın ortamlarında tarayıcı yoksa yükleme durur.
- v0.26 tam sistem kurtarma testi yabancı anahtar denetimi kapalı hedefin reddini, kurtarma kaydının arşivle eşleşmesini ve konum hiyerarşisini doğruluyor.
- v0.26 yalıtılmış geri yükleme denemesi, arşivde bulunmayan stok konumlarını, ürünle eşleşmeyen cihazları ve negatif stok miktarlarını reddeder.
- v0.26 yayın denetiminde uygulama anahtarı ve HTTPS adresi kontrolleri güçlendirildi. [68 maddenin öncelik sırası](docs/PRIORITIES_026.md)
- v0.25 ana sayfa stok özeti, aylık hareket sayıları, sentetik performans karşılaştırması ve bkstok:preflight komutu eklendi. [Yayın değerlendirmesi](docs/RELEASE_025.md)
- v0.24 arka plandan dönüşte oturum ve üyelik kontrolü, kurtarma kodlarının gizlenmesi ve mobil görünüm testleri eklendi. [Cihaz kabulü](docs/PWA.md)
- v0.23 ürün paketine seçili görsel veya PDF ekleme, onaylı taslağa ek aktarımı, eşleşen kaynakları koruma ve birebir görsel eşleşmesi eklendi. [Kapsam](docs/AI_PACKAGE.md)
- v0.22 otomatik yedek duraklatma, alan eşiği, süre takibi ve yönetici raporuna yedek uyarıları eklendi. [Kapsam ve geçiş](docs/REPORTS_VAULT.md)

- v0.21 tüm çalışma alanları için yerel şifreli sistem veri arşivi, boş MariaDB hedefine dönüş ve medya doğrulaması eklendi. [Kapsam ve işletim](docs/SYSTEM_RECOVERY.md)
- v0.20 tek kullanımlık 2FA kurtarma kodları, yeni cihaz doğrulaması, oturum iptali ve hesap olayları eklendi. [Geçiş ve kullanım](docs/IDENTITY.md)
- v0.19 [255 gereksinimin kabul değerlendirmesi](docs/AUDIT_019.md) ve öncelik sırası eklendi. Uygulama davranışı değişmedi.
- v0.18 yerel envanter yedekleri için isteğe bağlı zamanlama, yalıtılmış doğrulama ve saklama tarihi eklendi. [Kurulum ve sınırlar](docs/REPORTS_VAULT.md)
- v0.17 AI destekli katalog önizlemesi ve WebP indirme eklendi. OCR ve teknik araştırma yanıtlarının doğrulaması sıkılaştırıldı. [Kapsam ve migration](docs/AI_API.md)
- v0.16 panodan görsel seçimi, yöneticilere özel TXT ve STEP belgeleri, envanter içi kopya sayısı ve şifreli medya ZIP aktarımı eklendi. [Kapsam](docs/MEDIA.md)
- v0.15 üyelik yetki matrisi, kişisel giriş geçmişi ve envantere özel güvenlik olayları eklendi. [Kapsam ve sınırlar](docs/IDENTITY.md)
- v0.14 CSV, JSON ve XLSX ürün taslakları için sütun eşleştirme, hata listesi, tekrar kontrolü ve onaylı toplu kayıt eklendi. [Kullanım ve kapsam](docs/TABLE_IMPORT.md)
- v0.13 satın alma belgesi bağlantısı, eski arşiv uyumluluğu, yedek kapasitesi ve kayıp dosya uyarıları eklendi. Dolu kutu ve alım girişleri birlikte sınandı. [255 gereksinim karşılaştırması](docs/AUDIT_013.md) güncellendi.
- v0.12.1 panelde kart ve liste seçimi, konum ve durum filtreleri, sayfalama ve klavye kısayolu eklendi. Yan menü, mobil menü, formlar ve rapor baskı görünümü güncellendi.
- v0.12 envanter paneli, daraltılabilir yan menü, mobil alt menü, stok özeti, hareket grafiği, konum kısayolları, daraltılabilir depolama ağacı, kategori filtreleri, ürün önizlemeleri ve ürün galerisi eklendi. Açık tema yüzey renkleri düzeltildi.
- v0.11.1 kapsamında v0.5–v0.11 çalışmaları yerel Git kaydında birleştirildi. Uygulama davranışı ve veritabanı şeması bu adımda değişmedi.
- v0.11 PWA manifesti, kurulum düğmesi, çevrimdışı uyarı, mobil güvenli alanlar, sekmeler arası çıkış ve yerel kabul testleri eklendi.
- v0.10 görev bazlı AI ayarları, kapalı OpenAI ve Ollama bağlantıları, açık onay, kota, kullanım geçmişi ve AI Import incelemesi eklendi. Testler sahte yanıtlarla yapıldı.
- v0.9 kategori raporu, para birimine göre son fiyat değerlemesi, CSV/XLSX/JSON çıktıları, şifreli yerel envanter yedeği, yalıtılmış deneme ve denetim geçmişi eklendi.
- v0.8 proje rezervasyonu, sarf ve iptal, ödünç, kısmi veya tam iade, gecikme uyarıları, bakım ve kalibrasyon kayıtları eklendi.
- v0.7 çalışma sürümünde tek ürünlü .bkstok okuma ve yazma, kaynak inceleme, eşleşme uyarısı ve açık onayla ayrı taslak oluşturma eklendi.
- v0.6.0 çalışma sürümüne ürün, cihaz ve konum medyası, özel orijinal, WebP türevleri, ana görsel, sürüm, SHA-256 kontrolü ve PDF önizleme ekranı eklendi. Açık sınırlar docs/MEDIA.md içinde.
- v0.5.0 stok bakiyeleri, toplu transfer, eşikler, ihtiyaç listesi, sayım onayı, ters kayıt ve eş zamanlı çıkış testi eklendi.
- Satın alma ve sayısal teknik alanlarda Türkçe biçim ve gereksiz kesir sıfırlarını gizleme eklendi. Adet ve bireysel takip formlarında kesirli miktar engellendi. Veritabanı hassasiyeti korundu.
- v0.4.0 ürün kartları, cihaz kimlikleri, yerel QR, teknik alanlar ve filtreler, satın alma geçmişi, dört basamaklı ondalık kontrolleri ve sekmeli ürün ekranı eklendi.
- v0.3.0 için konum ve kategori ağaçları, kutu taşıma, kayıt izinleri, kategori birleştirme, devralınan teknik alanlar, şablon aktarımı ve yönetim ekranları eklendi.
- v0.2.0 için envanter bazlı yönetim paneli, rol ve işlem izinleri, üyelik geçmişi, parola sıfırlama, cihaz oturumları, PIN ve TOTP eklendi.
- v0.1.0 altyapısında Laravel/Vue, tenant üyelikleri, oturum, izleyici yazma engeli, açık/koyu/sistem tema seçimi ve CI eklendi.
- Aşama 0 için Git dışlama kuralları genişletildi. Yerel MariaDB ve Composer doğrulaması, açık kararlar, v0.1.0 önerisi ve 255 gereksinimin test planı eklendi.
- Gereksinimler, mimari kararlar, görsel referanslar ve geliştirme başlangıç paketi.
- Başlangıç paketi sonrasında yerel migration ve testler çalıştırıldı. Canlı kurulum yapılmadı.
