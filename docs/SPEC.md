[Türkçe](SPEC.md) · [English](SPEC.en.md) · [Deutsch](SPEC.de.md)

# v0.33.3 uyumluluk
VERSION tek sürüm kaynağıdır. CI tüm Git geçmişini ve bağımlılıkları denetler. Onaylı main etiketi için kaynak ZIP, SHA-256 ve sürüm notları oluşturulur. İletişim adresi yalnız README ve SECURITY belgelerinde bulunur. Eski commit ve etiketler korunur. [Gereksinimler](REQUIREMENTS.md) · [İzlenebilirlik](TRACEABILITY.md)

Şema, yetki ve hosting değişmez.

## Otomatik yayın düzeltmesi

Yayın işi olayın commit kimliğini alır. Açıklamalı etiket, HEAD ve origin/main aynı commit'i göstermelidir. CI bu koşulları geçici bir depoda yayın oluşturmadan sınar. Mevcut etiketler ve canlı kurulum değişmez.

## v0.34.0 hazırlığı

TR, EN ve DE sözlüklerini lang altında merkezileştir. Anahtarları, yer tutucuları ve boş metinleri CI içinde karşılaştır. Envanter verileri çevrilmez. Renkleri ve ölçüleri tokens.css üzerinden yönet. PHP statik analizi ve mobil kabul kontrollerini ekle. Mevcut erişim, stok ve onay sınırları korunur. Uzak yedek yalnız şifreli arşivle ve yapılandırılmış hedefle çalışır. Ücretli çağrı ve gerçek cihaz testi ayrıca doğrulanır.

## Sabit web kökü

Her güncellemede uygulamayı doğrudan alan adı dizininde tutun. Sürüm klasörü oluşturmayın. Yalnız public_html/ web erişimine açık olmalıdır. public/ içeriğini gizli dosyalar ve derlenmiş varlıklarla birlikte public_html/ içine eşitleyin. index.php için yalnız deploy/public_html/index.php şablonunu kullanın. .env ve storage/ içeriğini ve izinlerini koruyun. Arşivleri ve yedekleri alan adı dizini dışında tutun.
