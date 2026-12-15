# BKstok v0.13 gereksinim karşılaştırması

13 Aralık 2026 · feature/stock · yerel çalışma ağacı

[Onaylı katalog](REQUIREMENTS.md) ve [satır bazlı izleme tablosu](TRACEABILITY.md) 255 benzersiz kimlik içeriyor. TraceabilityTest her grup için sıra, kimlik, başlık, ilk dilim, test kimliği ve durum alanını kontrol eder. Açıkça yazılmış Test::test_metodu başvurularının varlığını da sınar. T- kimlikleri planlama kodlarıdır. Her birinin ayrı çalışan test olduğu varsayılmamalıdır.

## Sonuç

| Grup | Toplam | Uygulama veya yerel kontrol kaydı | Kısmi | Planlandı | Açık |
|---|---:|---:|---:|---:|---:|
| FR | 19 | 19 | 0 | 0 | 0 |
| USR | 18 | 17 | 1 | 0 | 0 |
| CAT | 18 | 17 | 1 | 0 | 0 |
| PRD | 24 | 23 | 1 | 0 | 0 |
| MED | 28 | 19 | 7 | 0 | 2 |
| AI | 38 | 13 | 24 | 0 | 1 |
| STK | 44 | 44 | 0 | 0 | 0 |
| BAK | 36 | 11 | 13 | 12 | 0 |
| TEC | 30 | 13 | 13 | 4 | 0 |
| **Toplam** | **255** | **176** | **60** | **16** | **3** |

İlk sonuç sütunu uygulandı, yerel, temel derleme, sürüm ve test atıflarını birlikte sayar. Bu 176 satırın her biri için bağımsız kabul veya canlı ortam doğrulaması yapılmadı. Önceki izleme tablosunda 170 uygulama veya kontrol kaydı, 59 kısmi, 22 planlı ve 4 açık madde vardı. Sayılar statü düzeltmelerini de içerir.

## Uygulama ve test karşılaştırması

| Alan | İncelenen kod ve testler | Sonuç ve sınır |
|---|---|---|
| FR, STK | Ledger, Assignments, StockMath, StockController, StockTest, StockConcurrencyTest | FR-002 ve STK-007 için dolu kutu ile alt gözün yolu değişti. Bakiye ve hareket geçmişi korundu. STK-002 miktar uyuşmazlığı, yeniden deneme ve ikinci girişle sınandı. STK-024 hatırlatması uygulama içindedir. |
| USR | InventoryAccess, AccountController, MemberController, FoundationTest, IdentityTest | Üyelik, kilit, rol ve oturum senaryoları var. USR-006 özel işlem izinlerinin tüm birleşimleri için kabul matrisi açık. |
| CAT | InventoryTree, StructureController, StructureTest, structure.spec.ts | Ağaç, izin, taşıma, kalıtım ve birleşim sınanıyor. CAT-011 öneri kalitesi ve gerçek sağlayıcı değerlendirmesi açık. |
| PRD | ProductController, ProductDetail, ProductTest, StockTest, MediaTest | PRD-004 için iki konumda 70 ve 80 birim, toplam 150 doğrulandı. PRD-012 fatura ve garanti PDF bağlantısı eklendi. PRD-005 belge kapsamı PDF ile sınırlı. |
| MED | MediaController, MediaImage, MediaPanel, MediaTest, products.spec.ts | MED-017 testinde dosya yanıtı ve iframe adresi kontrol edildi. Gerçek PDF sayfası çizimi ölçülmedi. Kamera, HEIC, kapsamlı dosya taraması ve envanter genelinde tekilleştirme açık. |
| AI | AiGateway, AiController, ExchangePackage, AiTest, ImportTest | MED-013 ve AI-008 fotoğraflı sahte OCR yanıtıyla tutarlı hale getirildi. Gerçek model, doğruluk ve ücret ölçülmedi. MED-011 ve AI-017 görsel üretme veya düzenleme eksik. Paketlerin tek ürün sınırı sürüyor. |
| BAK | InventoryVault, VaultController, ReportFile, ReportTest, PurchaseMigrationTest | Şifreli yerel envanter arşivi ve yalıtılmış deneme var. BAK-012, 019 ve 021 için dosya ve kapasite uyarıları eklendi. Disk kotası, uzak bildirim, zamanlanmış saklama ve tam felaket kurtarma açık. CSV, Excel ve JSON rapor çıktısı mevcut, içe aktarma eksik. |
| TEC | Laravel, Vue, migration dosyaları, foundation.yml, PWA ve workspace tarayıcı testleri | TEC-009, 017, 018, 027, 029 kod ve yerel dal geçmişi nedeniyle kısmi. TEC-030 bu çalışmada yayın yapılmamasıyla sınırlı. Uzak depo görünürlüğü, CI sonucu, hosting ve gerçek cihazlar bu turda doğrulanmadı. |

## Çalıştırılan kontroller

PHPUnit 50 test ve 689 doğrulama, Edge 11 test, TypeScript denetimi, Vite üretim derlemesi ve değişen PHP dosyalarında Pint başarılı. Yerel MariaDB istemcisi kapanışta SSL sunucu sertifikası doğrulamasının kapalı olduğu uyarısını verdi. Deneme yalnızca 127.0.0.1 üzerinde yapıldı.

## Geçiş ve sınırlar

- Yerel MariaDB bkstok_test üzerinde 000011 uygulandı. Bellekteki SQLite üzerinde önceki şemadan geçiş, birleşik yabancı anahtar, eski boş şifreli arşivin açılması, geri alma ve yeniden uygulama sınandı. MariaDB üzerinde geri alma yapılmadı. Satın alma bağlantıları bulunan bir sistemde sütunu kaldırmak bağlantı kaybına neden olur.
- Önceki sürüm arşivleri için yalnızca media_files.purchase_id sütununun eksik olduğu şema kabul edilir. Arşivdeki satın alma bağlantıları yalıtılmış kopyada ürün ve belge türüyle denetlenir. Gerçek envanterlere geri yazma yoktur.
- Doğrulama için tests/Feature altındaki PHPUnit testlerini bkstok_test üzerinde GD ve EXIF açıkken çalıştırın. TypeScript ve üretim derlemesinden sonra Playwright tek işçiyle ayrı SQLite verisi oluşturur. Testlerde gerçek anahtar, satın alma veya kişisel dosya kullanılmaz.

## Öncelikler

1. Yerel kapsamda BAK-022–024 için içe aktarma alan eşleme, önizleme ve tekrar kontrolü. Rapor satırları eksiksiz ürün yedeği sayılmaz.
2. USR-006 için işlem bazlı rol matrisi ve BAK-032–033 güvenlik olaylarının kapsamı.
3. Uzak yedek hedefi, anahtar yönetimi, saklama süresi, bildirim kanalları ve hosting koşullarını ürün sahibiyle netleştirme. Canlı AI ve ücretli hizmetler ayrı onay gerektirir.
