# Tablodan ürün aktarımı · v0.14

Ürünler → Tablodan içe aktar. Admin veya ürün oluşturma izni bulunan Operator kullanabilir. En az bir erişilebilir kategori gerekir. Viewer sunucuda reddedilir.

## Örnek CSV

```csv
name;category;brand;model;barcode;kind;tracking;unit
Örnek kablo;Elektronik / Kablolar;Test;A;00001;consumable;measure;m
Örnek ölçer;Ölçüm;Test;B;00002;asset;individual;adet
```

1. UTF-8 CSV, JSON veya XLSX seçin. Dosya başına en fazla 1 MiB, başlık dışında 200 kayıt ve 40 sütun işlenir. Rapor çıktısı bu sınırı aşıyorsa küçük parçalara ayırın.
2. İlk kaydı inceleyin. Ürün adı zorunludur. Her alan bir sütuna bağlanabilir. Desteklenen ek alanlar manufacturer, mpn, summary ve description. Eşleştirilmeyen sütunlar atlanır.
3. Kategori yolu erişilebilir bir kategorinin tam yoluyla birebir eşleşmelidir. Örnekteki yolları kendi kategorilerinizle değiştirin. Tek kategori kullanmak için kategori sütununu eşleştirmeden varsayılan kategoriyi seçin.
4. Tür için asset veya consumable, takip için quantity, individual veya measure kullanın. Boş tür seçilen varsayılanı alır. Boş birim adet olur. Takip belirtilmezse adet için quantity, diğer birimler için measure seçilir. Birim ve takip türü kayıt sonrasında değiştirilemez.
5. **Aktarımı önizle** ile her kaydı kontrol edin. Kayıt numarası başlık hariç veri sırasıdır. Eşleşen barkod, MPN veya ürün adı + marka + model birleşimi tekrarı engeller. Kontrol dosya içini ve kullanıcının erişebildiği ürünleri kapsar. Gizli kayıtlar hakkında bilgi verilmez. Hata varsa dosyayı düzeltip yeniden seçin.
6. Açık onay kutusunu işaretleyip **Taslakları oluştur** düğmesine basın. Başarı durumunda her ürün için oluşturma geçmişi yazılır. İkinci satırda bile hata olursa tüm işlem geri alınır. Aynı önizleme yeniden kullanılamaz.

## Dosya biçimleri

- CSV virgül veya noktalı virgül ile ayrılır. BKstok raporunda elektronik tablo güvenliği için başa eklenen apostrof metinde korunur.
- JSON düz nesne dizisi bekler. Örnek `[{"name":"Örnek kablo","unit":"m","barcode":"00001"}]`. Barkod ve kimlikleri metin olarak verin.
- XLSX tek sayfalı, standart sheet1.xml yapısında olmalıdır. Paylaşılan metin ve satır içi metin okunur. Biçimlendirme, tarih ve sayı görüntü biçimi uygulanmaz. Barkodu Excel'de metin olarak saklayın. Formüller, birleştirilmiş hücreler, eski XLS, makrolu çalışma kitapları ve dış bağlantı parçaları desteklenmez. En fazla 100 ZIP girdisi, okunan XML başına 2 MiB ve toplam 2 MiB hücre metni kabul edilir. PHP ZipArchive, SimpleXML ve mbstring gerekir.

## Sınırlar ve doğrulama

BAK-022, BAK-023 ve BAK-024 kapsamında dışa aktarma [envanter raporunu](REPORTS_VAULT.md), içe aktarma yeni ürün taslaklarını kapsar. Raporlar geri yükleme arşivi değildir. Kodlar yeniden üretilir. Stok, fiyat, satın alma, konum, seri numarası, medya ve teknik alanlar aktarılmaz. Mevcut kayıtlar güncellenmez.

POST /api/workspaces/{workspace}/inventories/{inventory}/table-import işlemleri inspect, preview ve confirm adımlarından oluşur. Kaynak dosya uygulama tarafından kalıcı saklanmaz. Onay sırasında tekrar gönderilir. Şifreli onay belirteci 15 dakika geçerlidir. Üyelik, kategori, eşleşmeler, dosya özeti ve içerik yeniden denetlenir. Mevcut ürün ve olay tabloları kullanılır. v0.14 için ek migration gerekmez.

ProductTest biçimleri, hatalı dosyaları, kapsamı, onay değişikliklerini, tekrarları ve işlem geri almayı sınar. tests/browser/tableImport.ts, workspace.spec.ts içinde 320 pikselde sütun eşleştirme, hatalı kayıt, onayın geçersizleşmesi ve iki taslak oluşturmayı doğrular.
