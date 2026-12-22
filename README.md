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
  <a href="https://github.com/BKroboTech/BKstok/releases/latest"><img alt="Release" src="https://img.shields.io/github/v/release/BKroboTech/BKstok?label=s%C3%BCr%C3%BCm"></a>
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
  <img src="docs/screenshots/light.png" alt="Ana sayfa, açık tema" width="200">
  <img src="docs/screenshots/language-en.png" alt="Ana sayfa, İngilizce, açık tema" width="200">
  <img src="docs/screenshots/dark.png" alt="Ana sayfa, koyu tema" width="200">
  <img src="docs/screenshots/language-tr.png" alt="Ana sayfa, koyu tema" width="200">
</p>
<p align="center"><sub>Ekran görüntüleri tamamen uydurma örnek veriyle alınmıştır.</sub></p>

---

## Türkçe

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

### Kurulum (yerel deneme, yaklaşık 20 dakika)

1. [Son sürümden](https://github.com/BKroboTech/BKstok/releases/latest) kaynak paketini indirin veya depoyu klonlayın.
2. Boş bir veritabanı ve yalnızca ona yetkili bir kullanıcı oluşturun.
3. `composer install` ve `npm ci --ignore-scripts` çalıştırın, `.env` değerlerini doldurun.
4. `php artisan key:generate`, `php artisan migrate` ve `npm run build` sonrasında uygulamayı açın.

**Gereksinimler:** PHP 8.3+, Composer 2, MariaDB 11.4 veya MySQL, Node.js 26 ve npm.
Ayrıntılar: **[Kurulum rehberi](KURULUM.md)** · [Kurulum notları](docs/INSTALL.md) · **[Kullanım kılavuzu](docs/USER_GUIDE.md)** · [Tanıtım](TANITIM.md) · [Git düzeni](docs/GIT_WORKFLOW.md) · [Değişiklikler](CHANGELOG.md)

Sürüm numarasını ve notlarını uygulamadaki **Hakkında** ekranında görürsünüz (telefonda **Diğer → Hakkında**).

### Gizlilik

- Envanteriniz kendi sunucunuzdaki veritabanında durur. Merkezi bir BKstok hizmeti yoktur.
- Barkod cihazda okunur. ISBN araması seçerseniz yalnızca ISBN, sunucunuz üzerinden Open Library'ye gider.
- ChatGPT ile JSON akışı elle yapılır: neyi kopyalayıp hangi görseli ekleyeceğinize siz karar verirsiniz.
- Depoda kişisel veri, şifre veya gerçek envanter yoktur.

### Sorumluluk notu

BKstok açık kaynaktır ve MIT lisansıyla olduğu gibi sunulur. Sunucunun güvenliği, yedekler ve yasal yükümlülükler kurulumu yapana aittir. Veri kaybından veya yanlış stok kaydından geliştirici sorumlu tutulamaz.

### Sık sorulanlar

**Telefonda kullanılır mı?** Evet. Tarayıcıda açılır ve ana ekrana web uygulaması olarak eklenebilir.

**Ücretli mi?** Hayır. Kod açık kaynaktır; yalnızca kendi sunucu giderinizi ödersiniz.

**Yapay zekâ zorunlu mu?** Hayır. Ürünleri elle girebilir veya dosyadan aktarabilirsiniz.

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

### Features

- **Inventory** · Multiple inventories, nested locations, product cards and custom fields.
- **Stock** · Transfers, counts, reservations, loans, repairs and movement history.
- **Data** · Review imports as drafts, export reports and test encrypted local backups.
- **Access** · Per-inventory roles, two-factor authentication and trusted devices.

### Installation (local trial, about 20 minutes)

1. Get the source from the [latest release](https://github.com/BKroboTech/BKstok/releases/latest).
2. Create an empty database and a user that can reach only that database.
3. Run `composer install` and `npm ci --ignore-scripts`, then fill in `.env`.
4. Run `php artisan key:generate`, `php artisan migrate` and `npm run build`.

**Requirements:** PHP 8.3+, Composer 2, MariaDB 11.4 or MySQL, Node.js 26 and npm.
Details: **[Installation guide](KURULUM.md#english)** · [Install notes](docs/INSTALL.en.md) · **[User guide](docs/USER_GUIDE.en.md)** · [Git](docs/GIT_WORKFLOW.en.md) · [Changelog](CHANGELOG.md)

Choose **EN** at the top right. Save edits first: the page reloads and remembers your choice. Open **About** on desktop or **More → About** on mobile for the installed version and release notes.

### Privacy

- Your inventory stays in the database on your own server. There is no central BKstok service.
- Barcodes are read on the device. If you choose ISBN search, only the ISBN goes to Open Library through your server.
- The ChatGPT JSON flow is manual: you decide what to copy and which pictures to attach.
- The repository holds no personal data, passwords or real inventory.

### Disclaimer

BKstok is open source and provided as is under the MIT license. Server security, backups and legal duties rest with whoever installs it. The developer is not liable for data loss or wrong stock records.

### FAQ

**Does it work on a phone?** Yes. It runs in the browser and can be added to the home screen as a web app.

**Does it cost anything?** No. The code is open source; you only pay for your own server.

**Is AI required?** No. You can enter products by hand or import them from a file.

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

### Funktionen

- **Inventar** · Mehrere Inventare, verschachtelte Lagerorte, Produktkarten und eigene Felder.
- **Bestand** · Umlagerungen, Inventur, Reservierungen, Ausleihen und Reparaturen.
- **Daten** · Importe als Entwürfe prüfen, Berichte exportieren und verschlüsselte Sicherungen testen.
- **Zugriff** · Rollen je Inventar, Zwei-Faktor-Authentifizierung und vertrauenswürdige Geräte.

### Installation (lokaler Test, etwa 20 Minuten)

1. Den Quellcode aus dem [neuesten Release](https://github.com/BKroboTech/BKstok/releases/latest) laden.
2. Eine leere Datenbank und einen Benutzer anlegen, der nur auf sie zugreifen darf.
3. `composer install` und `npm ci --ignore-scripts` ausführen, dann `.env` ausfüllen.
4. `php artisan key:generate`, `php artisan migrate` und `npm run build` ausführen.

**Voraussetzungen:** PHP 8.3+, Composer 2, MariaDB 11.4 oder MySQL, Node.js 26 und npm.
Details: **[Installationsanleitung](KURULUM.md#deutsch)** · [Installationshinweise](docs/INSTALL.de.md) · **[Benutzerhandbuch](docs/USER_GUIDE.de.md)** · [Git](docs/GIT_WORKFLOW.de.md) · [Änderungen](CHANGELOG.md)

Oben rechts **DE** wählen. Änderungen vorher speichern: die Seite wird neu geladen und der Browser merkt sich die Sprache. Die installierte Version und die Versionshinweise finden Sie unter **Über**, auf dem Smartphone unter **Mehr → Über**.

### Datenschutz

- Ihr Inventar bleibt in der Datenbank auf Ihrem eigenen Server. Es gibt keinen zentralen BKstok-Dienst.
- Barcodes werden auf dem Gerät gelesen. Bei der ISBN-Suche geht nur die ISBN über Ihren Server an Open Library.
- Der ChatGPT-JSON-Ablauf ist manuell: Sie entscheiden, was Sie kopieren und welche Bilder Sie anhängen.
- Das Repository enthält keine persönlichen Daten, Passwörter oder echten Bestände.

### Haftungshinweis

BKstok ist quelloffen und wird unter der MIT-Lizenz ohne Gewähr bereitgestellt. Serversicherheit, Sicherungen und rechtliche Pflichten liegen bei der Person, die es installiert. Für Datenverlust oder falsche Bestandsbuchungen haftet der Entwickler nicht.

### Häufige Fragen

**Funktioniert es auf dem Smartphone?** Ja. Es läuft im Browser und lässt sich als Web-App zum Startbildschirm hinzufügen.

**Kostet es etwas?** Nein. Der Code ist quelloffen; Sie zahlen nur Ihren eigenen Server.

**Ist KI erforderlich?** Nein. Produkte lassen sich von Hand erfassen oder aus Dateien importieren.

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
