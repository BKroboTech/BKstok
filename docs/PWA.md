# BKstok · PWA ve yerel kabul

## Kurulum

Uygulama açıldığında sayfanın altındaki **BKstok’u yükle** düğmesini kullanın. Tarayıcı yükleme istemi sunmuyorsa düğme kurulum yönergelerini açar. Ana ekran simgesi, bağımsız pencere ve başlangıç adresi public/manifest.webmanifest içinde tanımlıdır. İlk ziyaret çevrimiçi olmalıdır. Yerel test adresi 127.0.0.1 kullanır. Telefon denemesi için erişilebilir bir HTTPS ortamı gerekir.

## Bağlantı ve oturum

- Üretim derlemesi güvenli bağlamda /sw.js dosyasını kaydeder. Service worker yalnız kök sayfaya GET ile gezinme sırasında bağlantı hatası olursa sabit bir Türkçe uyarı döndürür. API, medya, indirme ve yazma isteklerini kaydetmez. Cache Storage kullanmaz.
- Bağlantı kesintisi tarayıcı tarafından bildirildiğinde açık envanter ekranı kaldırılır. Bağlantı geri geldiğinde uygulama oturumu sunucudan yeniden kontrol eder. Kaydedilmemiş form değişiklikleri kaybolabilir. İşlem sırasında bağlantı kesilirse tekrarlamadan önce hareket geçmişini kontrol edin. Çevrimdışı işlem kuyruğu yoktur.
- Çıkış isteği sunucudaki oturumu geçersiz kılar. Aynı kökendeki diğer açık sekmelere rastgele bir oturum değişikliği işareti gönderilir. Tarayıcı geçmişinden geri getirilen oturumlu ekran yeniden yüklenir. Çevrimdışı uyarı tek başına sunucudaki oturumu kapatmaz.

## Yerel kabul · 13 Aralık 2026

| Kontrol | Sonuç |
|---|---|
| PHP ve MariaDB | 45 test ve 614 doğrulama geçti |
| TypeScript, Vite ve service worker sözdizimi | Geçti |
| Edge ve yalıtılmış SQLite | 10 senaryo geçti |
| Kurulum uygunluğu | Geçici normal Edge profilinde Page.getInstallabilityErrors boş döndü |
| İkonlar | 192, 512, maskable 512 ve Apple 180 dosyaları onaylı kaynaklarla birebir aynı |
| Oturum | İki sekmede çıkış, çıkıştan sonra 401 ve giriş öncesi/sonrası çevrimdışı yenileme kontrol edildi |
| Ekran genişliği | Giriş ekranı 320, 375, 412, 1440 ve 1920 pikselde denendi. 375, 412 ve 1920 pikselde giriş düğmeleri en az 44 × 44 piksel |
| Gereksinimler | 255 kimlik izlenebilirlik tablosuyla eşleşiyor. Her kimlik için bağımsız kabul testi bulunmuyor |

Kanıtlar tests/browser/pwa.spec.ts, tests/browser/login.spec.ts ve tests/Feature/FoundationTest.php içinde. Playwright testleri ortak örnek veritabanında sırayla çalıştırılır. Sunucu tarafında veri modeli değişmediği için bu dilimde yeni migration gerekmedi.

## v0.24 · Arka plandan dönüş ve mobil görünüm

Tarayıcı sayfanın gizlendiğini bildirince uygulama içeriği gizlenir ve etkileşim durur. Oturumlu envanter ekranına dönüşte güncel oturum anahtarıyla envanter listesi yeniden istenir. Sunucu kilitli, geçersiz veya farklı oturumu reddeder. Liste, rol veya işlem izinleri değişmişse sayfa yeniden yüklenir. Sunucu yanıt vermediğinde ekran gizli kalır. On saniyelik bekleme sonrası Tekrar kontrol et düğmesiyle yeniden denenebilir.

Geçerli oturumda açık form korunur. Kurtarma kodları penceresi gizlenirken kapanır ve denetimden sonra tekrar açılır. Kodlar tarayıcı depolamasına yazılmaz. Sayfa yenilenirse veya işletim sistemi uygulamayı kapatırsa kaydedilmemiş form ve kodlar kaybolabilir. İşletim sisteminin uygulama değiştirici önizlemesini hangi anda aldığını web uygulaması denetleyemez.

| Yerel senaryo | Kanıt |
|---|---|
| Güncel oturum, eski anahtar, kaldırılmış üyelik ve kilit | IdentityTest::test_mobile_resume_requires_current_session_and_membership |
| Gizleme, bağlantı hatası, tekrar deneme, iki sekmede çıkış ve çevrimdışı ekran | tests/browser/pwa.spec.ts |
| Bağımsız mod simülasyonu, dokunma ve 390 × 844 ekrandan yatay konuma geçiş | tests/browser/pwa.spec.ts |
| Arka kamera tercihi ve dosya seçimine sentetik PNG verilmesi | tests/browser/products.spec.ts |
| Kod listesi açıkken arka plana geçiş, dönüş ve eski oturumun iptali | tests/browser/recovery.e2e.ts |

## Fiziksel cihaz kabulü

İzinli bir HTTPS test ortamında sentetik hesapla iPhone ve Android için ayrı ayrı model, işletim sistemi ve tarayıcı sürümünü kaydedin. Gerçek kişisel fotoğraf veya kurtarma kodu kaydetmeyin.

1. Ana ekrana ekleyin. Simgeyi, bağımsız açılışı ve dikey/yatay ekranlarda erişilebilir menüleri kontrol edin.
2. Medya formunda kamera iznini reddedin ve tekrar deneyin. Test kartını çekin. İptal ve dönüşte formu, görüntü yönünü ve kaydetmeden yükleme yapılmadığını kontrol edin.
3. Uygulamayı arka plana alın. Başka bir oturumdan erişimi kaldırıp geri dönün. Eski envanter ekranda kalmamalı. Ayrı bir denemede geçerli oturumla form korunmalı.
4. Bağlantıyı kesin, uygulamayı yeniden açın ve sonra bağlantıyı geri getirin. Çıkış ve geri gezinme sonrasında özel kayıtlar görünmemeli.

## Mobil tarayıcı denetimi

`npx playwright install chromium webkit` sonrasında `npx playwright test --config=playwright.mobile.config.ts --workers=1` komutu iPhone 13 ve Pixel 7 profillerinde dil değişimini, oturum açmayı, veri adlarını ve dar ekran yerleşimini sınar. Testler yalnızca geçici SQLite verileri kullanır. Masaüstü Chromium paketi çevrimdışı ekranı üç dilde denetler. Fiziksel cihaz kabulü için yukarıdaki adımlar ayrıca uygulanır.

## Yayın öncesi açık kontroller

Gerçek iPhone ve Android cihazlarda yükleme, simge, bağımsız açılış, kamera, QR, kilit ve uygulamalar arası geçiş doğrulanmadı. Canlı HTTPS, hosting sınırları, uzak CI, canlı ortama geri dönüş ve büyük veri yük testleri açık. Edge uygunluk kontrolü bir cihaza fiilen kurulum yapıldığı anlamına gelmez.
