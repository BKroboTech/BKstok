# v0.3.0 · Depolama ve kategoriler

## Başlangıç

Yerel MariaDB çalışırken geliştirme hesabında `php artisan migrate`, ayrı test hesabında `php artisan migrate --env=testing` çalıştırın. Ön yüzü `npm.cmd run build` ile derleyin. [Yönetici denemesi](IDENTITY.md) için mevcut yerel yönetici hesabını veya ilk kez `php artisan bkstok:demo --admin` komutunu kullanın. Envanter satırındaki **Depolama** düğmesi her iki ağacı açar.

## Kullanım

- **Depolama → Ekle** ile bir konum oluşturun. Konum türünü yazabilir veya önerilerden seçebilirsiniz. Bir kaydı açıp **Alt kayıt** ile yeni seviye ekleyin. **Düzenle ve taşı** ile üst kaydı değiştirin. Tam yol her okumada mevcut ilişkilerden hesaplanır. Bu dilimde kutu içeriği alt konumlarla sınanır. Ürün ve stok modülleri henüz yoktur.
- Kutu türü otomatik K01, K02, …, K99, K100 kodu alır. Sayaç envantere özeldir. Arşiv ve mantıksal silme numarayı serbest bırakmaz. Kutu türüne sonradan dönüşüm kapalıdır. İsteğe bağlı fiziksel kod ayrı tutulur. Konum türü serbest metindir. Kişisel harita veya konum verisi otomatik yüklenmez.
- **Kategoriler → Ekle** ile renk, simge, sıra, virgülle ayrılmış etiketler ve yerel teknik alanlar belirlenir. Alan anahtarında İngilizce küçük harf, rakam ve alt çizgi kullanılır. İlk karakter harftir. Üst kategorinin alan anahtarı alt seviyede tekrar edemez. Taşımada devralınan alanlar yeni yola göre değişir.
- Alan türleri metin, tam sayı, ondalık, birimli sayı, evet/hayır, tek/çoklu seçim, tarih, aralık, URL ve dosyadır. Dosya türü alan tanımlar. Medya yükleme v0.6 kapsamındadır. Arama kategori yolunu, etiketleri, teknik alan adını, anahtarını, türünü ve birimini tarar. Ürün değerleri, birim dönüşümlü aralık filtresi ve ürün etiketleri ürün modeline bağlıdır.
- **Yerel alanları indir** yalnızca seçilen kategorinin kendi alanlarını JSON olarak aktarır. **Şablon al** v1 şablonunu taslağa ekler. Kaydetmeden önce inceleyin. Üst sınırlar 256.000 bayt ve 100 yerel alandır. Kaynak ve hedefi aynı envanterden seçtiğinizde **Birleştir** alt kayıtları taşır ve yerel alanlarla etiketleri birleştirir. Hedefin izinleri korunur. Kaynak arşivlenir ve geri açılmaz. Şablon çakışması veya döngü tüm işlemi geri alır.
- Alt kaydı olan düğüm arşivlenemez ve silinemez. Arşivden çıkarma ve mantıksal silme farklı işlemlerdir. Arşiv izinleri saklar. Silinen kayıtlar normal listeden gizlenir. Gerçek ürün veya stok bağlantıları eklendiğinde doluluk denetimleri genişletilmelidir.

## Yetki ve işlem bütünlüğü

Yalnız Admin kayıt ve izin yönetebilir. Operatör ve Viewer için varsayılan görünürlük kapalıdır. **İzinler** bölümünden üyeleri seçin. Bir kaydın ve tüm üstlerinin izni ayrı ayrı gereklidir. Yeni alt kayıt otomatik görünmez. Taşımadan sonra yeni yolun tüm izinleri yeniden değerlendirilir. Erişim kapsamı workspace, inventory ve üyelikle doğrulanır.

API kökü `/api/workspaces/{workspace}/inventories/{inventory}`. Alt kaynaklar `locations` ve `categories`. GET ağaç listesi, POST yeni kayıt, GET /{node} yönetici izin görünümü, PATCH /{node} save, access, merge, archive, restore ve remove işlemlerini destekler. Her yazmada UUID request_id gereklidir. Aynı gövde ve kimlik tekrarlandığında aynı sonuç döner. Farklı içerikle tekrar 409 döndürür. Envanter satır kilidi, birleşik yabancı anahtarlar ve structure_events kaydı aynı transaction içindedir.

## Test ve geri dönüş

`php vendor/bin/phpunit`, `npm.cmd run check`, `npm.cmd run build`, `npx playwright test`. MariaDB testleri sentetik iki kapsamla, tarayıcı testleri ayrı SQLite fixture ile çalışır. Migration 000003 için geri alma tabloları kaldırır. Veri içeren ortamda önce doğrulanmış yedek gerekir. Canlı ortamda işlem yapılmadı.
