# Medya · v0.16

## Teknik belgeler ve pano

Medya alanına odaklanıp Ctrl+V veya ⌘+V ile JPEG, PNG ve WebP görsellerini seçin. Yükleme ayrıca başlatılır. Pano otomatik okunmaz. Orijinal dosyalar EXIF konumu içerebilir.

Yönetici UTF-8 TXT ve STEP (.step, .stp) belgelerini ekleyebilir. Sunucu tür, uzantı, metin ve STEP bölüm işaretlerini kontrol eder. Bu denetimler CAD geometrisini doğrulamaz. Dosyalar özel diskte tutulur, yalnız yöneticiye ek olarak indirilir ve tarayıcıda çalıştırılmaz. Diğer roller bu belgeleri listeleyemez. Aynı içerikle birden çok dosya serisi varsa yönetici seçili envanterdeki seri sayısını görür. Aynı serinin sürümleri tek sayılır.

## Şifreli medya dışa aktarımı

Yönetici olarak Raporlar → Yedekler → Şifreli medya ZIP dosyasını indir seçeneğini açın. Hesap parolanızı, farklı bir arşiv parolasını ve tekrarını girip aktarımı onaylayın. Arşiv parolası en az 16 karakterdir. Parolayı arşivden ayrı tutun. AES-256 ZIP desteği olan bir okuyucu gerekir.

Seçili envanterin tüm orijinalleri ve sürümleri, faturalar ve garanti belgeleri dahil edilir. Önizlemeler eklenmez. En fazla 1.000 kayıt ve toplam 32 MiB orijinal desteklenir. Dosyalar ve manifest.json AES-256 ile şifrelenir. ZIP dizininde UUID, uzantı ve boyut bilgileri görünür. Özgün adlar, SHA-256 değerleri ve kayıt ilişkileri şifreli manifestte tutulur. Tek bir eksik veya bozuk orijinal tüm aktarımı durdurur. Aktarım sonucu envanter geçmişine yazılır. Bu çıktı veritabanı geri yüklemesi sağlamaz.

## Medya yönetimi

Ürün kartında Medya sekmesini açın. Seri takibinde ürün veya cihaz seçin. Konum kartında Konum medyası bölümünü kullanın. Birden fazla aynı tür dosyayı seçebilir veya bırakabilirsiniz. Yükleme sırayla ilerler. Hata durumunda önceki başarılı kayıtlar kalır. Yeni sürüm için son sürümü seçip tek dosya yükleyin. Düzenleme için aynı orijinali yeni ayarlarla yeniden seçin.

- JPEG, PNG ve WebP görselleri beyaz zeminde, oranları korunarak 1024, 512 ve 256 piksel kare WebP biçimine çevrilir. Döndürme, ortadan kare kırpma, parlaklık ve kontrast isteğe bağlıdır. Orijinal özel diskte değişmeden korunur. Türevlere EXIF kopyalanmaz.
- Admin orijinali indirebilir. Orijinal konum verisi içerebilir. Kategori ve konum izinleri ürün ve cihaz medyasında da geçerlidir. Viewer yazamaz. Ürün düzenleme izinli Operator ürün ve cihaz medyası yönetebilir. Konumlara yazma, fatura ve garanti belgeleri Admin ile sınırlıdır.
- PDF önizlemesi tarayıcı desteğine bağlıdır. Önizleme orijinal PDF içeriğini iletir. Kaynak adresi yalnızca metin olarak saklanır. Sunucu bu adresi ziyaret etmez.
- Her kaydın SHA-256 özeti yüklemede hesaplanır, orijinal okunurken doğrulanır. Aynı kayıt içinde tekrar yükleme reddedilir. Farklı kayıtlarda aynı dosya ayrıca depolanabilir.
- Depolama Laravel local diski üzerinden workspace, inventory, kayıt türü, kayıt ve UUID ile ayrılır. Dosyalar public dışında kalır. Tarayıcı testleri ayrı SQLite ve disk dizini kullanır.

## Yerel çalıştırma ve sınırlar

Yerel PHP 8.3.37 varsayılanında GD ve EXIF kapalı. Windows test sürecinde php -d extension=gd -d extension=exif vendor/bin/phpunit kullanıldı. Web sürecinde de GD ve WebP gereklidir. Yerel PHP dosya sınırı 2 MiB, POST sınırı 8 MiB. Uygulama üst sınırı dosya başına 12 MiB, görsellerde 16 MP ve kenar başına 10.000 piksel. En düşük sınır geçerlidir. HEIC yalnızca uyumlu Imagick çözücüsüyle kullanılabilir. Bu makinede doğrulanmadı.

Tür, boyut, içerik ve bazı etkin PDF öğeleri denetlenir. PDF görüntüleyici uyumluluğu, gerçek mobil kamera, envanter genelinde fiziksel tekilleştirme ve canlı hosting testi açıktır.

## v0.26 yükleme taraması

Doğrudan medya, içe aktarılan .bkstok arşivi ve aktarım için seçilen ek yerel clamscan işlemine standart girdiden gönderilir. Dosya adı ve envanter kimliği komuta eklenmez. Mevcut yetki ve envanter sınırları korunur. Şema değişikliği gerekmez. Mevcut kayıtlar, yedekler ve başka yükleme yolları bu kontrolün kapsamı dışındadır.

Tarama başına 15 saniye sınırı vardır. Çıkış kodu 1 ise işlem 422 ile reddedilir. Çalıştırma hatası, zaman aşımı veya beklenmeyen yanıt 503 ile sonuçlanır. Yalnızca sıfır çıkış kodu ve standart çıktıda tek başına stdin: OK kabul edilir. Yerel ve test ortamlarında yol boşsa tarama atlanır. Diğer ortamlarda eksik ayar yüklemeyi engeller.

MediaTest ve ImportTest yapay tarayıcı yanıtları kullanır. Gerçek motor, imza güncelliği, arşiv sınırları ve sunucu yükü ayrıca doğrulanmalıdır. [clamscan seçenekleri](https://manpages.debian.org/bookworm/clamav/clamscan.1.en.html)

Testler tests/Feature/MediaTest.php ve tests/browser/products.spec.ts içinde yer alır.
