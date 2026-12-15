# Tasarım V1.0

## Onaylı BK uygulama ailesi

BKstok logosu ve yeni BK programlarının görsel dili için [BK marka standardını](../assets/branding/BK-Marka-Standardi.md) kullan. [BKstok.svg](../assets/branding/BKstok.svg) onaylı ana çizimdir.

## v0.12.1 uygulama notları

Panelde Ctrl+K veya ⌘+K ürün adı ve kod aramasını açar. Konum ve stok durumu filtreleri birlikte kullanılabilir. Konum filtresi o konumda bakiye satırı bulunan ürünleri seçer. Ürün miktarı ve durumu erişilebilen konumların toplamını yansıtır. Filtre değişince ilk sayfaya dönülür. Liste ve kart görünümleri aynı sonuçları kullanır. Her sayfada en fazla sekiz kayıt gösterilir.

Masaüstünde rapor bağlantısı rapor iznine bağlıdır. Mobilde Diğer menüsü dış alana dokunarak veya Escape ile kapanır. Yazdırma sırasında gezinme menüsü gizlenir. Mevcut servisler ve sunucu yetkileri kullanıldığı için yeni migration gerekmez.

## v0.12 uygulama notları

960 pikselden itibaren sol menü daraltılabilir. Daha dar ekranlarda alt menü ve Diğer düğmesi kullanılır. Ürün ekleme kısayolu oluşturma izni gerektirir. Kategori eksikse Ürünler ekranı yönlendirme gösterir. Birden çok envanterde seçim ana paneldedir. Konum kısayolları mevcut depolama kaydını açar. Ürün kartları seçilen ana görselin 256 piksel önizlemesini kullanır. Genel sekmesi güncel revizyonları ve önceki bir revizyon özellikle ana görsel seçilmişse o görseli de gösterir. AI temsili görseller etiketlenir. Konum ve kategori ağaçlarında alt dallar daraltılabilir. Arama daraltılmış dalları da kapsar.

Panel listesi aktif kayıtları sayfalar. Uyarılar ve konumlar ilk dört kaydı gösterir. Tam listeler Ürünler, Stok ve Depolama ekranlarındadır. Tema tercihi bu aşamada tarayıcıda tutulur. Tema tercihinin aynı hesaba bağlı cihazlar arasında eşitlenmesi ve fiziksel telefon testleri açıktır.

Yerel doğrulama için npm run check ve npm run build sonrasında Playwright testlerini tek işçiyle çalıştırın. tests/browser/workspace.spec.ts sentetik hesapla genişlikleri, tema renklerini, menüyü ve Viewer görünümünü sınar. Rol yanıtını değiştiren arayüz testi sunucu yetki testlerinden ayrıdır.

## Onaylı referans
Güncel ikonlar assets/branding dizinindedir.
Mavi #0D70B0, canlı #1D91D5, koyu #0C5B8D, turuncu #FF881C, turuncu gradyan #FFA54A. Light zemin #EAF2F8, kart #FFFFFF, ikincil #E2ECF5, metin #14243B, ikincil #526579, border #DCE5ED. Dark zemin #0C1929, kart #14243B, yüzey #1C3452, metin #F5F9FF, ikincil #9CB4CE, border #263B53, aktif #79BDEB. Durum: #22C55E başarı, #F59E0B uyarı, #FF881C kritik, #EF5350 tükendi, #885CF6 rezerve, #9CA3AF pasif. Poppins önerisi, Lucide. Kart radius 20, buton 16, alan 12. Kontrast WCAG AA test edilir; durum sadece renkle verilmez.
Light/dark/OS auto, tercih hesapta, reload yok, foto renkleri değişmez. Mobil alt nav Ana Sayfa/Envanter/+ /Depolama/Diğer, turuncu +; viewer için yazma aksiyonu yok. Masaüstü daraltılabilir sidebar. Mobil kartlar, dokunma alanı >=44px önerisi, safe area, 320–1920+ responsive. Ekranlar giriş, dashboard, envanter, detay, depolama, AI ekleme, transfer, ayarlar, kullanıcı, rapor, backup. Kamera/QR, iOS/Android PWA gerçek cihaz testleri. PWA ikonları public altına geliştirme sırasında kopyalanır; manifest taslağı örneklerdedir.
