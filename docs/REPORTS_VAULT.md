# Raporlar ve yerel yedekler · v0.9

## Raporlar

Envanter kartındaki Raporlar ekranı etkin ürünleri listeler. Kategori seçimi yalnızca doğrudan o kategorideki ürünleri gösterir. Admin tüm yetkili verileri görür. Operator için rapor izni ve ilgili kategori ile konum izinleri gerekir. Dosya indirmek için ayrıca dışa aktarma izni aranır. Viewer bu ekrana erişemez.

Admin değerlemesi, sahip olunan toplam miktarı son satın alma birim fiyatıyla çarpar. Ödünç ve arızalı miktarlar dahildir. Aynı gün yapılan alımlarda kayıt kimliği büyük olan kullanılır. Ürün başına son alımın para birimi esas alınır. Fiyatı eksik ürünler ayrıca sayılır ve toplamdan çıkarılır. Hesaplama sekiz ondalık basamakla yapılır. Kur dönüşümü yoktur.

CSV, XLSX ve JSON seçili raporun satırlarını içerir. CSV noktalı virgül kullanır. Formül olarak yorumlanabilecek metinlerin başına apostrof eklenir. XLSX hücreleri hassasiyeti korumak için metin olarak yazılır. Yazdır / PDF tarayıcının yazdırma penceresini açar. v0.14 ile [tablodan içe aktarma](TABLE_IMPORT.md) ürün taslakları için kullanılabilir. Doğrudan PDF üretimi açık.

## Şifreli yerel envanter arşivi

1. Admin hesabıyla Raporlar → Yedekler ekranını açın. Şifreli yedek oluştur seçeneğinde hesap parolanızı ve en az 16 karakterlik farklı bir yedek parolasını girin. Yedek parolasını arşivden ayrı bir parola yöneticisinde saklayın. Uygulamada kurtarma anahtarı yoktur.
2. Yerel yedeği sına ile tarih ve boyut üzerinden seçim yapın. Yeniden kimlik doğrulayın ve denemeyi onaylayın. Sonuç ürün, kayıt ve dosya sayılarını gösterir.
3. Şifreli yedeği indir ile .bksafe dosyasını alabilirsiniz. Dosyadan geri yüklemeyi sına aynı envantere ait arşivi denetler. Arşivin yüklenmesi kalıcı bir kopya oluşturmaz.
4. Başarısızlıkta yedek parolası, envanter, uygulama sürümü, dosya boyutu ve sunucu sınırlarını kontrol edin. Eksik arşivi saklayıp doğrulanmış başka bir kopyayı sınayın. Ekranda son 50 denetim kaydı ve yedeklerin kullandığı toplam alan görünür.

## Kapsam ve teknik sınırlar

- Envanter adı, envantere bağlı kayıtlar, erişim ilişkileri, hareketler, incelemeler, denetim geçmişi, medya orijinalleri ve türevleri dahildir. Kullanıcı hesapları, parola özetleri, OTP sırları, oturumlar, uygulama anahtarları, diğer envanterler ve sunucu yapılandırması dahil değildir.
- Yerel özel disk yolu backups/{workspace}/{inventory}/{uuid}.bksafe biçimindedir. Sodium Argon2id ile parola ve rastgele tuzdan anahtar türetilir. XChaCha20-Poly1305 secretstream kayıtları doğrular. Sürüm, tablo ve sütun listesi, envanter kimliği, son kayıt, sayılar ve orijinal medya SHA-256 özetleri kontrol edilir.
- Deneme bellekte geçici SQLite tablolarına verileri ve medya baytlarını yükler. Tablo değerleri metin olarak tutulur. SQLite bütünlüğü ve bakiyelerin ürün bağlantıları kontrol edilir. Geçici kopya istek sonunda bırakılır. Üretim şemasının tüm anahtarları ve ilişkileri yeniden kurulmaz. Bu deneme kalıcı felaket kurtarma sağlamaz.
- Arşiv üst sınırı 32 MiB, tek kayıt üst sınırı 12 MiB. PHP dosya yükleme ve POST sınırları ayrıca geçerlidir. Yerel varsayılan yükleme 2 MiB olduğundan daha büyük arşivler sunucudaki kopyadan sınanabilir. PHP Sodium, PDO SQLite ve ZIP gerekir. Büyük veri ve eşzamanlı yük testi yapılmadı.
- Otomatik silme, artımlı zincirler, bağımsız uzak kopya, 3-2-1, tüm sistem kurtarma, canlı veriye dönüş, RPO/RTO doğrulaması açık kalır. Bu sürümde mevcut kayıtların üzerine yazan bir uç nokta yoktur.

## v0.18 yerel zamanlama

Varsayılan kapalıdır. 000014 migration sonrasında BKSTOK_VAULT_PLAN_FILE yalnız proje ve web kökü dışındaki korumalı bir JSON dosyasının mutlak yolunu belirtir. Dosyayı yalnız zamanlayıcı hizmet hesabı okuyabilmelidir. Uygulama proje içindeki yolu reddeder. İşletim sistemi izinlerini kurulum sorumlusu doğrular. Anahtarı Git, komut satırı ve loglardan uzak tutun. Eski anahtarları ilgili arşivlerin ömrü boyunca ayrı parola kasasında saklayın.

JSON dizisinde envanter başına tek nesne bulunur. workspace_id, inventory_id ve actor_id pozitif tamsayılardır. actor_id o envanterde etkin bir Admin olmalıdır. password alanı her envanter için bağımsız, rastgele üretilmiş 32–128 ASCII harf, rakam, alt çizgi veya tireden oluşur. Hesap parolası kabul edilmez.

Laravel zamanlayıcısı için her dakika php artisan schedule:run çalışmalıdır. bkstok:vault-due İstanbul saatinde 03.00 ve 04.00 için kayıtlıdır. Günlük arşiv 03.00 itibarıyla 30 gün, pazar arşivi 04.00 itibarıyla 8 hafta, ayın ilk günü 04.00 itibarıyla 12 ay saklama hedefi taşır. Yönetici paneli hedef tarihi gösterir. Süre dolunca dosya silinmez. Disk kullanımını izleyin. Her dönem bağımsız ve medya dahil tam envanter arşividir. 03.15 artımlı medya görevi henüz yoktur.

Komut aynı gün tekrar çağrıldığında tamamlanmış dönemleri atlar. Geçmiş tarihlere dönük arşiv üretmez. Aynı gün birden fazla dönem çakışabilir. Yedek yazıldıktan sonra diskten okunur ve bellekte geri yüklenir. Satır ve dosya sayıları doğrulanınca işlem başarılı kaydedilir. Bir plan başarısızsa komut 1 döndürür ve diğer planları dener. Zamanlayıcı çıkış kodunu izleyin. Başlatılan başarısız işlemler denetim geçmişine düşer. Geçersiz dosya ve yetki hataları yalnız komut düzeyinde bildirilir. Kesintide geçmişe eklenmemiş şifreli dosya kalabilir. Gerçek cron ve harici bildirim kurulmadı.

## v0.22 · Yönetim ve uygulama içi uyarılar

Raporlar → Yedekler → Otomatik yedek yönetimi altında envanter Admin kullanıcısı mevcut parolası ile otomatik çalışmayı duraklatabilir, sürdürebilir ve isteğe bağlı 1–1.048.576 MiB alan uyarısı belirleyebilir. Eşik boş bırakılırsa alan uyarısı kapanır. Manuel yedek çalışmaya devam eder. Değişiklikler denetim geçmişine yazılır. Bir işlem başlamışsa duraklatma envanter kilidini bekler.

Panel sunucu planını oluşturmaz ve harici parola dosyasını okumaz. Etkin hesap ve etkin Admin üyeliği gereken komut, duraklatılan envanteri atlar. Zaman takibi ayar kaydıyla başlar. Önceden başarılı otomatik yedeği bulunan envanterlerde ilk başarılı günün sonundan itibaren takip yapılır. Duraklatma kaldırıldığında beklenti o andan başlar. Kaçırılan günler geriye dönük doldurulmaz.

Rapor açıldığında veya Yenile seçildiğinde son otomatik işlem hatası, eksik dosyalar ve her dönem için son beklenen yedeğin yokluğu gösterilir. İstanbul saatine göre günlük 03.00, pazar ve ay başı 04.00 görevleri için 15 dakika beklenir. Uyarı, dosyanın varlığı ile boyutuna dayanır. Bütünlük için ayrıca arşivi sınayın. Süresi bitmiş otomatik arşivlerin sayısı ve boyutu gösterilir. Otomatik silme yoktur.

Alan hesabı yalnız o envanterin yerel yedek klasörünü kapsar. Başarı geçmişinde görünmeyen .bksafe dosyaları da sayılır ve adları gösterilmez. Eşik yazmayı engellemez ve disk boş alanını ölçmez. Harici mesaj veya arka plan bildirimi gönderilmez. Plan okuma ve yetki hataları için komut çıkış kodunu izleyin.

000017 migration ile vault_monitors eklenir. Sistem arşivine dahildir. Geri alma izleme ayarlarını ve duraklatmaları kaldırır. Önce sunucudaki zamanlayıcıyı durdurun. Eski sistem arşivleri kendi şema sürümünde açılmalıdır.

## Doğrulama

v0.26 ile yalıtılmış deneme her stok bakiyesi için aynı arşivde ürün ve konum arar. Cihaz belirtilmişse ürünle eşleşmelidir. Dört stok grubunun her birinde sonlu, sayısal ve sıfır veya pozitif miktar gerekir. İhlal halinde deneme başarısız olur. Kaynak envantere geri yazılmaz. Mevcut yönetici yetkisi ve parola kontrolleri değişmedi. Şema değişmediği için migration gerekmez.

VaultIntegrityTest sınırlı bir SQLite şemasıyla şifreli arşiv üretir. Geçerli yedeği, başka envanterdeki konumu, farklı ürüne bağlı cihazı ve negatif miktarı sınar. Bu test tam sistem kurtarmasını kapsamaz.

tests/Feature/ReportTest.php para birimi ayrımı, fiyat seçimi, dosya biçimleri, yetkiler ve geri yüklemeyi sınar. tests/browser/products.spec.ts kategori filtresi, arşiv oluşturma ve yalıtılmış denemeyi yerel Edge üzerinde yapay verilerle çalıştırır.

## Şifreli SFTP kopyası

[Kurulum ayarlarını](INSTALL.md#sftp) yalnız bağımsız ve erişimi kısıtlanmış bir sunucu için tanımlayın. Uzak kopya varsayılan olarak kapalıdır. Zamanlayıcı ilgili plan için etkin yönetici üyeliğini ve duraklatma durumunu yeniden kontrol eder. Saklama süresi dolmamış otomatik envanter arşivlerini çalışma alanı ve envanter bazında ayrı dizinlere kopyalar. Anahtar ve parola gönderilmez. Geçici dosya geri okunarak SHA-256 doğrulanır ve ardından son adına taşınır. Mevcut dosya farklıysa üzerine yazılmaz. Komut hata döndürür. Sonraki çalıştırma eksik kopyaları yeniden dener. Süresi geçen uzak dosyaların yönetimi sunucu yöneticisine aittir.

Bu işlem tam sistem arşivi oluşturmaz. Veri hacmi ve zamanlama için tüm etkin arşivlerin geri okunacağı hesaba katılmalıdır. Uzak geri yükleme tatbikatı yapılmadan bağımsız yedek doğrulanmış sayılmaz.
