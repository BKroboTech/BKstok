# Stok yönetimi · v0.5.0

Envanterler ekranında **Stok** ile etkin ürünü açın. Bakiyeler konuma ve bireysel takipte cihaza ayrılır. Ürün kartına konum eklemek tek başına miktar oluşturmaz.

## İşlem

- İşlem sekmesinde konum, miktar ve neden girin. Satın alma girişi ilgili alımın tamamını bir kez bağlar. Çok sayıda seri numarasına bölünen tek bir alım için dağıtım ekranı bulunmuyor.
- Transferde kaynak ve hedef aynı envanterdedir. Tümünü seç düğmesi seçili grubun bakiyesini getirir. Birden fazla satır için Toplu transfere ekle ile listeyi hazırlayın. Tümünü aktar ile tek işlemde kaydedin. Bir satır reddedilirse hiçbiri işlenmez.
- Kutu taşınırken konum kimliği korunur. Gösterilen adres güncel hiyerarşiden gelir. Eski adres için konum olaylarına bakılır.
- Adet tam sayıdır. Ölçüde temel birime dönüşüm en çok dört ondalık basamakla tam sonuç vermelidir. Paket sayısı tam olmalıdır. Arızalı grup stok hareketiyle değişir. Cihaz kartındaki teknik durum ayrı tutulur.

## Sayım ve geçmiş

Konumun fiziksel miktarını girin. Ürün hareketleri değiştiyse ekranı yenileyip tekrar sayın. Farkı yönetici reddedebilir veya ilgili gruba uygulayabilir. Örneğin 10 yerine 8 sayıldıktan sonra 5 giriş yapılırsa onay sonrası bakiye 13 olur. Hatalı hareket için yönetici Hareketler sekmesinden gerekçeli ters kayıt oluşturur. Uygulama geçmişi düzenlemez veya silmez. Veritabanı yöneticisinin doğrudan müdahalesini engelleyen tetikleyici yoktur.

## Eşikler

Sahip olunan miktar tüm grupların toplamıdır. Fiziksel miktardan ödünç verilenler hariçtir. Kullanılabilir miktar sıfırsa tükendi, kritik değere eşit veya altındaysa kritik, minimumun altındaysa düşük, maksimumu geçiyorsa fazla gösterilir. İhtiyaç listesi ilk üç durumda hedef ile kullanılabilir miktar arasındaki pozitif farkı gösterir. Hedef ayarlanmamışsa öneri oluşmaz. [Rezervasyon ve ödünç işlemleri](PROJECTS.md) v0.8 kapsamında eklendi.

## Doğrulama

- tests/Feature/StockTest.php ile bakiye, hatalı toplu işlem, tekrar, ters hareket, ölçü, paket, sayım, roller ve seri takibi sınanır.
- tests/Feature/StockConcurrencyTest.php iki PHP sürecinin son birim için yarışını yerel MariaDB test veritabanında sınar.
- tests/browser/products.spec.ts Edge ve SQLite üzerinde 320 piksel genişlikte 5,5 m giriş, 1 ve 2 m transfer sonrası kaynakta 2,5 m kalmasını kontrol eder.

Bu senaryolar tüm gereksinimlerin ayrı ayrı kabul edildiği anlamına gelmez. Canlı hosting üzerinde BCMath ve veritabanı uyumluluğu doğrulanmalıdır.
