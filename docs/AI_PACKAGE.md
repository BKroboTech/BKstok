# AI ve veri paketi
Manuel / harici AI Import / entegre AI API. Manuel tam çalışır. Sağlayıcı adaptörleri OpenAI, Gemini, Claude, DeepSeek, Ollama ve diğerleri; yetenek ve fiyatlar doğrulanmadan destek iddiası yok. Görev bazlı model: fotoğraf, OCR, tanıma, web, teknik alan, açıklama, kategori, görsel, doğrulama. Plus API ücretini kapsamaz. Kullanıcı bazlı izin, günlük/aylık limit, tahmin, kullanım geçmişi, hata/retry, uyarı; viewer ücretli işlem başlatamaz. Harici veri gönderimi onay/gizlilik kontrolü.
Akış: fotoğraf → OCR/marka/model → duplicate → üretici/web/datasheet → teknik alan/kategori/etiket/açıklama → katalog → kaynak doğrulama → kullanıcı miktar/konum/durum onayı → kod/QR → aktif kayıt. Toplu kutu analizi ayrı taslaklar, belirsizse ek fotoğraf. Doğrulanmış alan üzerine onaysız yazma yok. Kaynak durumları üretici, etiket, kullanıcı, üçüncü taraf, AI tahmini, çelişkili, bilinmiyor. Bilinmeyen null; seri, gerçek miktar/konum/durum kullanıcıdan. Duplicate MPN/marka/model/barkod/seri/özellik/görsel/ad; kullanıcı mevcut stoğa/konuma/cihaza ekle, ayrı ürün veya iptal seçer.
.bkstok ZIP: manifest.json, product.json, sources.json, images/, documents/. Sürüm ve hash kontrolü, dosya listesi, güvenli açma, şema doğrulama, önizleme, kullanıcı onayı, transaction, idempotency. Kodları uygulama atar. Harici kaynak dosyaları yalnız izinli ise paketlenir; aksi halde URL. Paket şemaları bu arşivde başlangıç önerisidir, uygulama öncesi onay ve test gerekir. Envanter paketi çoklu ürün için sonraki şema revizyonunda tanımlanır.

## v0.7 · Yerel harici paket incelemesi

Ürünler → AI Import ekranından bir veya birden fazla .bkstok seçin. Her dosya bir üründür. Yükleme kullanıcıya özel inceleme kaydı açar. Aynı kullanıcı aynı envanterde aynı içerikleri tekrar gönderirse önceki kayıt döner. İptal edilen kayıt yeniden yüklemede açılır. Geçmişte kaynaklar ve seçilen alanlar kalır. AI ve ürün oluşturma izinleri birlikte aranır. Viewer işlem yapamaz.

1. Ürün adını, varsa kategori önerisini, eşleşmeleri ve kaynakları inceleyin. Ad, MPN, barkod veya model eşleşirse yetkili ürünün kartını açabilirsiniz. Bu işlem mevcut ürünü değiştirmez.
2. Alanın kaynak beyanını kontrol edin. Üretici, etiket, kullanıcı veya referans beyanı bağımsız doğrulama anlamına gelmez. Onaylamak istediğiniz alanları işaretleyin. Tahmin, çelişki, bilinmeyen ve null değerler yalnız inceleme kaydında kalır.
3. Kategori, ürün ve takip türünü seçin. Seçilen anahtar ve birim kategori alanıyla eşleşiyorsa değer mevcut şablona yerleşir. Şablonda olmayan alanlar ürüne özel alan olur. Birim uyuşmazlığı kaydı engeller.
4. Açık onayla ayrı ürün taslağı oluşturun. Ürün ve inceleme sonucu tek işlemde yazılır. Aktifleştirme, cihaz, konum ve stok işlemleri mevcut ekranlarda ayrıca gerçekleştirilir.
5. Dışa aktarma yetkisi olan kullanıcı ürünün Genel sekmesinden paket indirebilir. Ad, marka, model, MPN, barkod ve dosya dışındaki teknik alanlar taşınır. Varsayılan indirmede alanlar unknown olarak çıkar. Konum, stok, seri, not, alım ve medya ayrıca eklenmez.

### Paket kuralları

1.0-draft için manifest.json kendi dışındaki tüm dosyaları tam bir kez ve küçük harfli SHA-256 ile listeler. product.json ve sources.json zorunludur. URL yalnız HTTP veya HTTPS olabilir. URL yoksa label veya user türü ile açıklama zorunludur. Kaynak kimlikleri benzersizdir. Hassas ondalık değerleri metin olarak gönderin. Şema dosyalarına ek olarak sunucu biçim, boyut, ilişki ve erişim denetimi yapar.

En fazla 35 dosya, açılmış toplam 8 MiB, JSON başına 256 KiB, ek başına 2 MiB, sıkıştırma oranı en çok 150. PHP yükleme sınırı ayrıca geçerlidir. Şifreli arşiv, bağlantı, beklenmeyen yol, tekrar eden dosya adı, eksik liste veya bozuk özet reddedilir. İlk incelemede eklerin yalnız adları ve özetleri tutulur. Onay sonrası aktarım ayrı adımdır. SHA-256 kaynak kimliğini kanıtlamaz.

### v0.23 · Onaylı ekler ve kaynaklar

1. AI Import üzerinden tek ürünlü 1.0-draft paketini inceleyin. Admin kullanıcıları aynı envanterde erişebildikleri fotoğraf, üretici veya AI türündeki orijinallerle birebir SHA-256 eşleşmelerini de görür. Türev veya yeniden sıkıştırılmış görüntü aynı özeti vermeyebilir.
2. Ürün taslağını onaylayın. Paketi yükleyen Admin hesabıyla AI Import geçmişinde aynı incelemeyi açın. Ürün taslak durumundayken aynı paketi tekrar seçin, bir eki seçip türünü kontrol edin ve aktarımı onaylayın. Ürün zaten etkinse bu seçenek kapalıdır.
3. Sunucu tüm manifesti yeniden doğrular. Kullanıcı, envanter, ürün, onay kaydı ve paket özeti eşleşmelidir. Bir ek yalnız bir kez alınır. Dosya özel medya alanına kaydedilir. JPEG yönü için işlem süresince geçici dosya kullanılabilir. Aktarım kimliği mevcut inceleme kaydının payload.transferred alanına yazılır. İptal edilmiş veya bekleyen incelemeden ek alınmaz.
4. Ürün → Medya bölümünde yönetici, uygun tek bir ekle ürün paketi indirebilir. Fotoğraf, üretici ve AI görselleri 1024 piksel WebP olarak, kılavuz, veri sayfası, çizim ve şema PDF dosyaları orijinal haliyle taşınır. Fatura, garanti, cihaz, konum, seri ve satın almaya bağlı dosyalar eklenmez. PDF içeriğini ve görselde görünür özel bilgileri paylaşmadan önce kontrol edin. Arşiv şifrelenmez.
5. Görsel için images/photo.webp ve images/manufacturer.webp adları ilgili türü belirtir. Diğer görseller AI temsili olarak işaretlenir. documents altında manual, datasheet, drawing ve diagram adlı PDF dosyaları ilgili türde, diğerleri Diğer PDF olarak alınır. Adlandırma bağımsız bir doğrulama sağlamaz.
6. Onay geçmişindeki kaynaklı indirme bağlantısı yalnız kendi incelemenizde seçtiğiniz, anahtarı veya içe aktarma sıra numarası ve etiketi, değeri ve birimi eşleşen alanların kaynaklarını taşır. Kaynak açıklaması ve URL kişisel bilgi içerebilir. Dönüştürülen veya güncel değerle eşleşmeyen alanlar unknown olarak kalır. Kaynaklı ve medya ekli indirme arayüzde ayrı seçeneklerdir.

### Kabul kapsamı

tests/Feature/ImportTest.php ve tests/browser/products.spec.ts yerel yapay örnekleri kullanır. Harici AI çağrısı, web araştırması veya otomatik OCR yapılmaz. Paketin ocr_text alanı varsa görüntülenir. Görsel benzerliği, seri eşleştirme, kutu fotoğrafından toplu analiz ve çoklu ek dışa aktarımı açık kalır. Kullanıcı belirtilen URL'leri açmadıkça uygulama bu adreslere istek göndermez.

[v0.10 sağlayıcı bağlantıları ve inceleme akışı](AI_API.md)
