# AI araştırması · v0.17

Ürünler → AI Import → AI araştırması ve sağlayıcı ayarları bölümünde görev seçilir. Manuel kayıt ve dosyadan içe aktarma sağlayıcı olmadan kullanılabilir. Bu sürümde gerçek sağlayıcıya bağlanılmadı. Sıfırdan görsel üretimi ve arka plan düzenleme açık kalır.

## Katalog fotoğrafı

catalog görevi için görsel okuyabilen bir model seçin. Model yalnızca tam sayı parlaklık (−30…30) ve kontrast (−15…15) önerir. GD ve WebP desteği gerekir. Sunucu orijinal fotoğraftan kırpmadan 1024 × 1024 WebP üretir. Sonuç tarayıcıda geçicidir. Onayla ve indir ile kaydedin ve ürün medyasına AI temsili türüyle ayrıca ekleyin. Renk ve etiket okunurluğunu kontrol edin.

000013 migration ile ai_runs.catalog_settings alanında yalnızca iki ayar saklanır. Aynı kullanıcı, envanter, istek kimliği ve aynı içerikle tekrar gönderimde fotoğraftan yeniden oluşturulur. Geçmişten fotoğraf indirilemez. Yeni gönderim yeni maliyet doğurabilir.

OCR için boş etiket metni reddedilir. Web araştırmasında her teknik özellik, arama sonucunda bulunan en az bir kaynak kimliğine bağlanmalıdır. Kaynak kimlikleri benzersiz olmalıdır.

## Etkinleştirme ve yetki

- Sunucuda BKSTOK_OPENAI_ENABLED ve BKSTOK_OLLAMA_ENABLED varsayılan olarak kapalıdır. Görev ayarı tek başına bağlantı açmaz. Model adı ve fiyat otomatik seçilmez. Sağlayıcı, model yeteneği, tarifesi ve veri paylaşım koşulları kontrol edilmeden canlı kullanım önerilmez.
- Envanter Admin rolü hesap parolasını doğrulayarak görev, model, sağlayıcı, günlük ve aylık istek sınırı ile maliyet tahminini kaydeder. OpenAI anahtarı Laravel Crypt ile şifrelenir. Uygulama anahtarını ayrı koruyun. Arayüz kaydedilmiş anahtarı döndürmez. Görevi kapatmak veya Ollama seçmek o görevdeki anahtarı kaldırır.
- Operator için ai ve product.create yetkileri birlikte gerekir. Viewer erişemez. Geçmiş yalnız çağrıyı yapan kullanıcının aynı envanterdeki son 40 işlemidir. Sağlayıcı ayarları ve çağrı geçmişi v0.9 arşivinin dışındadır. İnceleme kayıtları arşive dahildir.
- Ollama isteği sunucunun 127.0.0.1:11434 adresine yapılır. Sunucuda yerel model ve çevrimdışı kullanım koşulları ayrıca doğrulanmalıdır. OpenAI için veri paylaşımı ve ücret onayı ayrı ayrı alınır. Web araştırması arama sorgusu paylaşabilir. Her görev için ayrı profil kullanılır.

## Veri ve sonuç

Katalog, fotoğraf tanıma ve OCR için JPEG, PNG veya WebP seçilir. Sunucu 1024 piksel WebP türevini ve kullanıcının yazdığı metni gönderir. EXIF kopyalanmaz. Görseldeki kişisel bilgiler otomatik karartılmaz. Ürün tablosu, stok, konum ve dosya adı isteğe ayrıca eklenmez. İstek metni ve fotoğrafı çağrı geçmişine kaydedilmez. Model yanıtı bu bilgileri içerebilir.

Teknik özellik, açıklama, kategori, etiket ve araştırma önerileri AI Import incelemesine düşer. Modelin teknik doğrulama iddiası ai_estimate olarak saklanır. Teknik değerler seçilemez. Doğrulanan değerleri kullanıcı ürün kartında ayrıca girer. Açıklama ve etiketler öneri olarak gösterilir. Onay ayrı ürün taslağı oluşturur. Mevcut kart, stok ve görseller otomatik değişmez.

Web araştırmasında en az bir HTTPS kaynağı ve başarılı arama kaydı aranır. Önerilen bağlantılar arama kaynağı veya alıntı listesinde bulunmalıdır. Eşleşme, üretici kimliğinin veya teknik iddianın doğruluğunu kanıtlamaz. Bağlantılar kullanıcı tarafından incelenmelidir.

## Maliyet ve hata davranışı

Sınırlar envanter, kullanıcı ve görev başına İstanbul takvimine göre uygulanır. OpenAI için tahmini çağrı tutarı ve aylık bütçe tam ABD senti cinsindendir. Örneğin 10 sentlik tahmin ve 100 sentlik bütçe, çağrı sayısı sınırları da izin verirse ayda on denemeye izin verir. Bu tahmini tutar sağlayıcı faturası için kesin üst sınır oluşturmaz. Gerçek token sayıları sağlayıcı döndürürse gösterilir. Başarısız ve yarıda kalan denemeler de kotaya dahildir.

Çağrı öncesi envanter kilidi altında kota ayrılır. Aynı istek kimliğinin tekrarı yeni istek göndermez. Hata durumunda otomatik yeniden çağrı yapılmaz. Geçmişi kontrol edin. Yeni onay ayrı maliyet doğurabilir. İstek eşzamanlıdır ve 55 saniyelik HTTP zaman aşımı kullanır. Süreç kesilirse işlem geçmişte işleniyor olarak kalabilir.

## Doğrulama ve başvuru

tests/Feature/AiTest.php dış HTTP isteklerini engelleyerek sahte sağlayıcı yanıtlarıyla izin, şifreleme, kota, tekrar, fotoğraf, kaynak ve hata kontrollerini çalıştırır. tests/browser/products.spec.ts kapalı görev ayarını ve paket akışını denetler. Gerçek model yanıtı, OCR doğruluğu, erişilebilirlik ve faturalama doğrulanmadı.

İstek biçimleri için [OpenAI görsel girdileri](https://developers.openai.com/api/docs/guides/images-vision), [JSON çıktısı](https://developers.openai.com/api/docs/guides/structured-outputs), [web araması](https://developers.openai.com/api/docs/guides/tools-web-search) ve [Ollama Generate](https://docs.ollama.com/api/generate) belgelerine bakıldı.
