# v0.4.0 · Ürün kartları

## Yerel kullanım

Yerel MariaDB ve oturum için [kimlik kılavuzunu](IDENTITY.md) izleyin. Bağımlılıklar için `composer install`, `npm.cmd ci --ignore-scripts`, ardından `npm.cmd run build` çalıştırın. PHP 8.3, PDO MySQL ve BCMath gerekir. Geliştirme hesabında `php artisan migrate`, ayrı test hesabında `php artisan migrate --env=testing` kullanın. Mevcut geliştirme veritabanına 000004 migration'ı uygulandı.

1. Yöneticiyle oturum açın. Envanterde **Depolama** üzerinden bir kategori ve gerekirse konum oluşturun. [Kategori ve konum izinlerini](STORAGE_CATALOG.md) kontrol edin.
2. **Ürünler → Yeni ürün** ile ad, kategori, tür, takip tipi, birim ve durum seçin. Başlangıç durumu taslaktır. Demirbaş ve sarf seçimi takip tipinden bağımsızdır. Birim ve takip tipi ilk kayıttan sonra sabittir.
3. Kategori alanlarını doldurun. **Ürüne özel alanlar** bölümünde kendi anahtarınızı ve veri tipinizi ekleyin. Tanımlar değerlerle birlikte saklanır. Kategori şablonu değişirse mevcut kayıt kendiliğinden güncellenmez. Düzenlerken yeni şablon ve kaybolabilecek değerler kontrol edilmelidir. Dosya içeriği medya dilimini bekler.
4. Adet ve ölçü takibinde birden çok konum seçilebilir. Bireysel takipte **Cihazlar** sekmesinden seri numarası, tek konum, fiziksel ve çalışma durumu girin. Seri numarası aynı ürün içinde benzersizdir. Durum değişikliği konumu veya cihaz kimliğini değiştirmez.
5. **Satın alma** üzerinden tarih, tedarikçi, bağlantı, miktar, birim fiyat, para birimi, fatura referansı ve garanti bitişini kaydedin. Alımlar ayrı kayıtlar halinde tutulur. Fatura dosyası, kur ve değerleme bu dilime dahil değildir.
6. **Filtreler** ile durum, sayısal alan ve aralık seçin. Aynı teknik anahtarda mm/cm/m/km, mg/g/kg, mL/L, mV/V/kV, mA/A ve Ω/kΩ/MΩ kendi gruplarında karşılaştırılır. Diğer birimler birebir eşleşir. Türkçe virgül kabul edilir.

## Sayı girişi ve gösterimi

Miktarı ve fiyatı binlik ayırıcı olmadan girin. Örneğin 1250,75 değeri 1.250,75 olarak görünür. Ondalık ayırıcı olarak nokta da kabul edildiğinden 1.250 girişi 1,25 olarak yorumlanır. Bin iki yüz elli için 1250 yazın. Adet ve bireysel takipte yalnız rakam girin. Ölçü miktarı ve birim fiyat için en fazla 14 tam ve 4 kesir basamağı kullanılabilir. Hesaplanan toplamda anlamlı sekiz kesir basamağına kadar tüm rakamlar gösterilir. Sayısal teknik alanlarda da Türkçe biçim uygulanır. Barkodlar ve metin alanları aynen korunur.

## Kapsam ve bütünlük

- API kökü `/api/workspaces/{workspace}/inventories/{inventory}/products`. GET liste ve GET /{id} detay, POST yeni ürün, PATCH /{id} save, device, condition, purchase, archive, restore işlemleri içindir. Her yazma request_id UUID ister. PATCH ayrıca güncel version ister. Çakışmada 409 döner. Liste yetkili kartların tamamını tarayıcıda filtreler. Büyük kataloglarla yük testi yapılmadı.
- Kodlar envanter içinde U00001 ve ürün içinde U00001-001 biçiminde genişler. Ürün ve cihaz QR içeriği yalnızca kalıcı UUID URN değeridir. QR okuma ve kamera testi sonraki dilimlerdedir.
- Yönetici olmayan kullanıcılar kategoriye ve bağlı tüm konumlara, bunların üstleri dahil, erişebilmelidir. Bir konum eksikse kart gizlenir. Konumsuz ürünlerde kategori erişimi esas alınır. Viewer yalnız aktif ürünleri okuyabilir. Operatörün product.create ve product.edit izinleri ayrı kontrol edilir. Aktifleştirme, arşivleme, taslağa geri alma, özel notlar, geçmiş ve satın alma yöneticiye aittir.
- Kayıt ve hareket geçmişi ayrı kavramlardır. Bu dilimde ürün olayları kullanıcı, zaman, işlem ve değişen alan adlarını kaydeder. Konum bağlantısı, cihaz kaydı veya satın alma otomatik stok hareketi üretmez. Miktar bakiyesi, stoklu ürünü arşivleme engeli ve cihaz transferleri v0.5 ile bağlanmalıdır. Bağlı kategori ve konum silinemez veya arşivlenemez. Bağlı ürünler taşınmadan kaynak kategori birleştirilemez.
- Miktar ve birim fiyat DECIMAL(18,4), toplam DECIMAL(36,8). Sunucu ondalık değerleri dize olarak alır. Dörtten fazla kesir basamağı reddedilir. Adet ve bireysel alım miktarı tam sayı olmalıdır. BCMath sekiz basamaklı çarpımı üretir. Kesin hassasiyet testleri MariaDB üzerinde yapılır. SQLite yalnızca tarayıcı fixture'ı içindir.

## Doğrulama

`php vendor/bin/phpunit`, `npm.cmd run check`, `npm.cmd run build`, `npx playwright test`. ProductTest ve products.spec.ts sentetik veri kullanır. Migration geri alma ürün, cihaz, alım, bağlantı ve geçmiş tablolarını kaldırır. Veri barındıran ortamda yedeksiz kullanılmamalıdır. Production kurulumu yapılmadı.

Konum bağlantıları miktar oluşturmaz. Bakiyeler ve satın alma girişleri için [Stok yönetimi](STOCK.md) bölümüne bakın.
