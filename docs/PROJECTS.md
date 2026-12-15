# Proje, ödünç ve bakım · v0.8

Stok ekranından etkin bir ürün açın ve **Proje ve ödünç** sekmesini seçin. Bu sürümde yeni kayıtları yönetmek ve teslim alan kişiyi görüntülemek için envanter Admin rolü gerekir. Mevcut Operator izinleri bu işlemleri kapsamaz. Viewer yalnızca izinli ürünlerin toplamlarını görebilir.

## Proje malzemesi

1. İşlem türü olarak Yeni proje seçin ve adını girin. P0001 biçimindeki numara envanter içinde otomatik verilir. Aynı projeyi başka ürünlerde de seçebilirsiniz.
2. Proje rezervasyonu ile kaynak konumu, gerekiyorsa cihazı ve miktarı seçin. R00001 biçimindeki kayıt, kullanılabilir miktarı rezerve gruba geçirir. Projenin tüm malzemeleri bölümünde ürün bazında kalan miktarlar görünür.
3. Sarf malzemesini **Projede tüket** ile kısmen veya tamamen düşebilirsiniz. Kullanılmayan miktarı ve proje sonunda demirbaşları **Serbest bırak** ile kullanılabilire döndürün. Proje kapanışı otomatik işlem yapmaz.

## Ödünç ve iade

- Ödünç verme işleminde kaynak yalnızca kullanılabilir stoktur. Kişi, beklenen tarih ve not zorunludur. Varsa ürünün veya seçilen cihazın mevcut fotoğrafını bağlayabilirsiniz. Teslim zamanı sistem tarafından kaydedilir. Numaralar O00001 biçiminde başlar.
- Stok listesini açınca veya yenileyince İstanbul tarihine göre bugün beklenen ve geciken açık iadeler gösterilir. Eski tarih girişi gecikmiş kabul edilir. E-posta veya mobil bildirim gönderilmez.
- İade aynı konum ve cihaza yapılır. Arızalı ve sağlam kısımlar için ayrı iade girin. Kalan miktar sıfırsa kayıt kapanır. Başka konuma geçiş için iadeden sonra transfer kullanın.
- Bağlı hareketler bölümünde H numaraları görünür. Düzeltme Hareketler sekmesinden ters kayıtla yapılır. Açılış hareketini geri almadan önce ilişkili iadeleri, sarf veya serbest bırakma hareketlerini geri alın. Yetersiz bakiye işlemi engeller.

## Bakım ve kalibrasyon

İşlem tarihi, açıklama, isteğe bağlı belge referansı ve sonraki kontrol tarihi kaydedilir. Seri takipte cihaz zorunludur. Kayıt stok grubunu değiştirmez. Arıza ve onarım hareketleri İşlem sekmesindedir. Harici servis sevki açık karardır.

## Teknik doğrulama

- Stok API’sinde hareket, bakiye ve rezervasyon veya ödünç kaydı aynı veritabanı işlemi içindedir. Yeniden gönderilen aynı istek kimliği ikinci kez stok düşürmez. Proje, rezervasyon ve ödünç numaraları envanter kilidi altında üretilir.
- tests/Feature/StockTest.php, 100 birimden 20 rezerve, 10 ödünç ve 5 arızalı olduğunda 65 kullanılabilir, 90 fiziksel ve 100 sahip olunan birim kaldığını doğrular. Kısmi iade, fazla iade, yanlış konum, ters kayıt, seri takip, Viewer ve bakım kayıtları ayrıca sınanır.
- tests/browser/products.spec.ts, 320 pikselde proje rezervasyonu, sarf, gecikme uyarısı ve arızalı kısmi iadeyi SQLite örnekleriyle sınar. Teslim fotoğrafının uçtan uca doğrulaması ve gerçek telefon testi açıktır.
