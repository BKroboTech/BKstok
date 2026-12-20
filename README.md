[Türkçe](README.md) · [English](README.en.md) · [Deutsch](README.de.md)

[Installation](docs/INSTALL.md) · [Guide](docs/USER_GUIDE.md) · [Git](docs/GIT_WORKFLOW.md) · [VERSION](VERSION)

<p align="center">
  <img src="public/icons/icon-512.png" alt="BKstok" width="160">
</p>

<h1 align="center">BKstok</h1>
<p align="center"><strong>Envanter ve Stok Yönetimi</strong> · Inventory Manager · Bestandsverwaltung</p>
<p align="center"><em>by BKroboTech</em></p>

<p align="center">
  <strong>Hangi kutuda? Kaç tane kaldı? Sonuncuyu kim aldı?</strong><br>
  <sub>Find the right box. Check the quantity. Follow the last movement.</sub>
</p>

<p align="center">
  <a href="VERSION">Sürüm · Version · Version</a>
  <a href="LICENSE"><img alt="MIT" src="https://img.shields.io/badge/lisans-MIT-blue"></a>
  <img alt="PHP 8.3+" src="https://img.shields.io/badge/PHP-8.3%2B-777bb4">
  <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-ff4136">
  <img alt="TR EN DE" src="https://img.shields.io/badge/dil-TR%20%C2%B7%20EN%20%C2%B7%20DE-orange">
  <img alt="Vue 3" src="https://img.shields.io/badge/Vue-3-42b883">
</p>

<p align="center">
  <a href="#türkçe">Türkçe</a> · <a href="#english">English</a> · <a href="#deutsch">Deutsch</a>
</p>
<p align="center">
  <a href="TANITIM.md">Tanıtım</a> · <a href="OZELLIKLER.md">Özellikler</a> · <a href="KURULUM.md">Kurulum</a> · <a href="SECURITY.md">Güvenlik</a>
</p>

<p align="center">
  <img src="docs/screenshots/language-login.png" alt="Giriş" width="200">
  <img src="docs/screenshots/language-tr.png" alt="Türkçe" width="200">
  <img src="docs/screenshots/language-en.png" alt="English" width="200">
  <img src="docs/screenshots/language-de.png" alt="Deutsch" width="200">
</p>
<p align="center"><sub>Ekran görüntüleri tamamen uydurma örnek veriyle alınmıştır.</sub></p>

---

## Türkçe

📚 [Ücretsiz ürün asistanı · ISBN, barkod ve fotoğraf](docs/AI_API.md)

Bir projeye başlamak için dokuz sensör gerekiyor. Listede on tane var. Kutuyu açıyorsunuz, sekiz tane çıkıyor. Üstelik biri arızalı. Diğer ikisini geçen hafta kime vermiştiniz?

**BKstok, bir parçanın nerede olduğunu ve bugün kaç tanesini kullanabileceğinizi gösterir.** Atölyenizdeki rafları ve kutuları tanımlayın, malzemeleri projelere ayırın, ödünç verdiğiniz cihazları geri dönene kadar izleyin. Kendi sunucunuza kurup bilgisayardan veya telefondan kullanabilirsiniz.

### Kimler için?

- **Elektronik ve robotik meraklıları** — Sensörleri, kartları ve küçük parçaları modeline veya teknik özelliklerine göre arayanlar.
- **Atölyeler ve teknik servisler** — Aynı model cihazları seri numarası, arıza ve bakım geçmişiyle ayrı ayrı takip edenler.
- **Okullar ve proje ekipleri** — Ortak aletleri ödünç veren, malzemeleri birden fazla proje arasında paylaştıran ekipler.
- **Küçük işletmeler** — Raftaki miktarı, son alış fiyatını ve yeniden alınması gereken ürünleri birlikte görmek isteyenler.
- **Kişisel koleksiyon sahipleri** — Evdeki ve atölyedeki eşyalarını ayrı envanterlerde tutmak isteyenler.

### Size ne kazandırır?

- 📍 **Doğru kutuyu ilk seferde açın.** Ürün kartından *Atölye → Raf 2 → Mavi kutu* yolunu izleyin.
- 📦 **İşe başlamadan eksiği görün.** On sensörün ikisi ödünçte, biri arızalıysa kullanabileceğiniz yedi sensör vardır. Dokuz gereken bir iş için iki tane eksiktir.
- 🤝 **Kısmi iadeleri unutmayın.** İki sensörden biri geri geldiğinde onu teslim alın. Diğerinin kimde olduğunu ve beklenen iade tarihini izlemeye devam edin.
- 🧰 **Bir projenin malzemesini diğerine harcamayın.** Ayırdığınız miktarı ve serbest stoğu ayrı görün.
- 🛒 **Alışveriş listesini stoktan çıkarın.** Hedef belirlediğiniz ürünlerde eksik miktarı kontrol edin. Sipariş kararını siz verin.
- 📊 **Elinizdekilerin değerini görün.** Son alış fiyatına göre hesaplanan tutarları her para birimi için ayrı inceleyin. Fiyatı eksik ürünleri fark edin.
- 🔐 **Erişimi ekip arkadaşınıza göre belirleyin.** Aynı kişi bir envanteri yönetirken diğerinde yalnızca kayıtları görüntüleyebilir.

> Bir sensör sağlam döndüğünde kullanılabilir miktar sekize çıkar. Peki toplam değer değişir mi? [Örnek atölyede adım adım görün →](TANITIM.md)

### Özellikler

- **Envanter ve depolama** · Birden fazla envanter, iç içe konumlar, kategori şablonları ve özel teknik alanlar.
- **Ürün ve cihaz kartları** · Barkod, QR, seri numarası, görseller, teknik belgeler ve garanti tarihleri.
- **Stok hareketleri** · Giriş, çıkış, toplu transfer, sayım ve hatalı hareketler için ters kayıt.
- **Proje ve ödünç** · Rezervasyon, tüketim, kısmi iade, arızalı dönüş ve bakım kayıtları.
- **İçe aktarma** · XLSX, CSV, JSON ve BKstok paketlerinden incelenebilir taslaklar.
- **Raporlar** · Para birimine göre değerleme, CSV, XLSX, JSON ve tarayıcıdan PDF olarak yazdırma.
- **Hesap güvenliği** · İki aşamalı doğrulama, kurtarma kodları, güvenilir cihazlar ve oturum yönetimi.
- **Yedekleme** · Şifreli yerel arşivler ve canlı verileri değiştirmeden geri yükleme denemesi.
- **Görünüm** · Türkçe, English, Deutsch · açık, koyu veya sistem teması · telefona kurulabilir web uygulaması.

[Özellikleri ve kullanım sınırlarını inceleyin →](OZELLIKLER.md)

### Hangi sürümü kullanıyorum?

Giriş ekranının altında veya masaüstünde sol menüde **Hakkında** düğmesine bakın. Telefonda **Diğer → Hakkında** yolunu izleyin. Buradaki sürüm notları, kullandığınız sürüme aittir.

### Kurulum ve gizlilik

[Kurulum rehberi](KURULUM.md) ile boş bir deneme veritabanında başlayın. Sağ üstteki **TR · EN · DE** menüsü seçiminizi tarayıcıda saklar. Dil değişikliği sayfayı yenilediği için açık formu önce kaydedin.

Harici yapay zekâ hizmetlerini kullanırken hangi bilgileri göndereceğinizi kontrol edin. Ortak bilgisayarda **Bu cihaza güven** seçeneğini kapalı tutun.

---

## English

You need nine sensors. Your list says ten, but two are on loan and one is faulty. **BKstok shows the seven you can use today**, where to find them and when the others are due back.

### Who is it for?

- **Makers** who need to find a specific component among dozens of small bins.
- **Repair shops** that track individual devices by serial number and service history.
- **Schools and teams** that share tools and reserve parts for different projects.

### What do you gain?

- 📍 **Find the right shelf.** Search by model, barcode or tag and follow the location path.
- 🤝 **Track partial returns.** Check one item back in and keep the remaining loan open.
- 📊 **Plan purchases.** Check shortages and review stock value by currency.

Open **About** on desktop or **More → About** on mobile for the installed version and release notes.

### Features

- **Inventory** · Multiple inventories, nested locations, product cards and custom fields.
- **Stock** · Transfers, counts, reservations, loans, repairs and movement history.
- **Data** · Review imports as drafts, export reports and test encrypted local backups.
- **Access** · Per-inventory roles, two-factor authentication and trusted devices.

[Install locally](KURULUM.md#english) and choose **EN** at the top right. Save edits first. The page reloads and remembers your choice. Use trusted devices only on personal browser profiles.

---

## Deutsch

Für ein Projekt brauchen Sie neun Sensoren. Zehn sind erfasst, zwei verliehen und einer defekt. **BKstok zeigt, welche sieben Sie heute einsetzen können**, wo sie liegen und wann die anderen zurückkommen sollen.

### Für wen?

- **Elektronikfans**, die ein bestimmtes Bauteil in vielen kleinen Boxen suchen.
- **Werkstätten**, die Geräte anhand von Seriennummer und Wartungsverlauf unterscheiden.
- **Schulen und Projektteams**, die Werkzeuge verleihen und Material reservieren.

### Was bringt Ihnen BKstok?

- 📍 **Gezielt suchen.** Über Modell, Barcode oder Etikett bis zum richtigen Fach gelangen.
- 🤝 **Teilrückgaben erfassen.** Ein Gerät zurücknehmen und die restliche Ausleihe im Blick behalten.
- 📊 **Einkäufe planen.** Fehlmengen prüfen und den Bestandswert je Währung sehen.

Die installierte Version und die Versionshinweise finden Sie unter **Über**, auf dem Smartphone unter **Mehr → Über**.

### Funktionen

- **Inventar** · Mehrere Inventare, verschachtelte Lagerorte, Produktkarten und eigene Felder.
- **Bestand** · Umlagerungen, Inventur, Reservierungen, Ausleihen und Reparaturen.
- **Daten** · Importe als Entwürfe prüfen, Berichte exportieren und verschlüsselte Sicherungen testen.
- **Zugriff** · Rollen je Inventar, Zwei-Faktor-Authentifizierung und vertrauenswürdige Geräte.

[Lokale Installation](KURULUM.md#deutsch) · Oben rechts **DE** wählen. Änderungen vorher speichern. Die Seite wird neu geladen und der Browser merkt sich die Sprache. Nur persönlichen Browserprofilen vertrauen.

---

## İletişim / Contact / Kontakt

| | |
|---|---|
| 🐞 Hata ve öneri · Bugs and ideas · Fehler und Ideen | [GitHub Issues](https://github.com/BKroboTech/BKstok/issues) |
| 🔐 Güvenlik açığı · Security · Sicherheit | [SECURITY.md](SECURITY.md) |
| ✉️ Diğer her şey · Everything else · Alles andere | [info@bahadirkondur.com](mailto:info@bahadirkondur.com) |

Lütfen hiçbir mesajda gerçek envanter verisi, parola veya özel bağlantı paylaşmayın. · Please never share inventory data, passwords or private links. · Bitte keine Inventardaten, Passwörter oder privaten Links senden.

## Geliştirme / Development

[Kurulum ve test ortamını](KURULUM.md#testler) hazırlayın. PHP testleri için yalnızca boş bir `bkstok_test` veritabanı kullanın.

```sh
npm run check
npm run build
php vendor/bin/phpunit
```

[Gereksinimler](docs/REQUIREMENTS.md) · [Mimari](docs/ARCHITECTURE.md) · [Test kapsamı](docs/TRACEABILITY.md) · [Değişiklik geçmişi](CHANGELOG.md) · Git: [TR](docs/GIT_WORKFLOW.md) · [EN](docs/GIT_WORKFLOW.en.md) · [DE](docs/GIT_WORKFLOW.de.md)

Yeni bir özellik için önce bir [öneri açın](https://github.com/BKroboTech/BKstok/issues/new). · Please open an issue first. · Bitte zuerst ein Issue eröffnen.

## Geliştirici / Developer

Bahadır KONDUR · [info@bahadirkondur.com](mailto:info@bahadirkondur.com)

<p>
  <img src="assets/branding/bkrobotech-logo.png" alt="BKroboTech" width="64">
  <br><em>by BKroboTech</em>
</p>

## Lisans / License

[MIT](LICENSE) © 2026 Bahadır KONDUR / BKroboTech
