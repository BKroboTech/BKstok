<p align="center"><img src="public/icons/icon-192.png" width="90" alt="BKstok"></p>
<h1 align="center">Özellikler</h1>
<p align="center"><a href="README.md">Ana sayfa</a> · <a href="TANITIM.md">Tanıtım</a> · <a href="OZELLIKLER.md">Özellikler</a> · <a href="KURULUM.md">Kurulum</a> · <a href="SECURITY.md">Güvenlik</a></p>

[Günlük kullanım](#günlük-kullanım) · [Erişim ve kurtarma](#erişim-ve-kurtarma) · [Sürüm sınırları](#bu-sürümün-sınırları)

## Kitaplık ve Excel aktarımı

[Şablon ve sütun kılavuzu](docs/STORAGE_CATALOG.md) · Kategorileri ve konumları Excel veya JSON ile düzenleyin. Envanterde kategori, alt konum, etiket ve ürün adını birlikte filtreleyin.

## Toplu depolama

**Depolama → Toplu oluştur** ile dolap, raf, kapak, keson, çekmece ve bölmeleri tek işlemde ekleyin. [Şablonlar ve kod sözlüğü](docs/STORAGE_CATALOG.md)

## Hakkında

Giriş ekranında veya sol menüde **Hakkında**, telefonda **Diğer → Hakkında** seçeneğini açın. Sürüm numarası, geliştirici ve iletişim bilgileri, GitHub deposu, ilgili sürümün notları ve MIT lisansı burada yer alır.

## Dil seçimi

Üst menüde TR, EN veya DE seçin. Tercih tarayıcıya özeldir. Ürün adları, kategori adları ve notlar özgün dilinde kalır. Çevrimdışı ekran ile CSV ve XLSX rapor başlıkları seçilen dili kullanır. JSON alan adları sabittir. Bazı sunucu ve yönetim mesajları Türkçe kalabilir.

## Günlük kullanım

| İhtiyacınız | BKstok'ta nasıl yapılır? | Ayrıntı |
|---|---|---|
| Gerçek ve deneme kayıtlarını ayırmak | Üye olduğunuz envanteri seçin. Rol ve izinler envantere göre değişir. | [Hesaplar](docs/IDENTITY.md) |
| Aynı modelin yerini bulmak | Kategoriyi, teknik alanları ve iç içe konumları tanımlayın. | [Depolama](docs/STORAGE_CATALOG.md) |
| Tek cihazı izlemek | Ürün kartında model, barkod ve cihaz kimliğiyle çalışın. | [Ürünler](docs/PRODUCTS.md) |
| Birden fazla ürün girmek | Tablodan gelen satırları taslak olarak gözden geçirin. | [İçe aktarma](docs/TABLE_IMPORT.md) |
| Miktar farkını açıklamak | Giriş, çıkış, transfer ve iade hareketlerini inceleyin. Hatalı işlemi ters hareketle düzeltin. | [Stok](docs/STOCK.md) |
| İş için parça ayırmak | Projeye ayrılan miktarı serbest stoktan ayrı izleyin. | [Projeler](docs/PROJECTS.md) |
| Değeri hesaplamak | Son birim fiyatı sahip olunan miktarla çarpın. Fiyatsız ürünler ayrı sayılır. Kur dönüşümü yapılmaz. | [Raporlar](docs/REPORTS_VAULT.md) |

### Hangi kayıt neyi değiştirir?

| İşlem | Kullanılabilir miktar | Sahip olunan miktar |
|---|---|---|
| Ürün kartına konum ekleme | Değişmez | Değişmez |
| Yalnızca satın alma kaydı oluşturma | Değişmez | Değişmez |
| Satın alma girişini stoğa işleme | Artar | Artar |
| Projeye ayırma veya ödünç verme | Azalır | Değişmez |
| Sağlam iade alma | Artar | Değişmez |
| Ayrılmış malzemeyi projede tüketme | Değişmez | Azalır |

## Erişim ve kurtarma

- **Yönetici** üyelikleri yönetir. **Operatör** verilen kapsamda işlem yapar. **Görüntüleyici** kayıtları değiştiremez.
- İki adımlı doğrulama ve kurtarma kodlarını hazırlayın. Ortak bilgisayarda cihaz güvenini açmayın. Güvenilen tarayıcı profilini kullanan biri hesabınıza erişebilir.
- Şifreli yedekle anahtarı ayrı saklayın. [Geri yüklemeyi](docs/SYSTEM_RECOVERY.md) yalıtılmış ortamda sınayın.

## Bu sürümün sınırları

- CSV, XLSX ve JSON çıktıları desteklenir. PDF için tarayıcının yazdırma penceresini kullanın.
- Medya için çalışan bir [dosya tarayıcısı](docs/MEDIA.md) gerekir. Kontrol başarısız olursa yüklemeyi zorlamayın.
- [AI paketleri](docs/AI_PACKAGE.md) taslak olarak incelenir. Harici hizmetler ve otomatik uzak yedekleme temel kurulumun parçası değildir.
- [Gereksinim tablosu](docs/TRACEABILITY.md) planlanan işleri de içerir. Bu sayfadaki kapsam v0.30.0 sürümüne aittir.
