[Türkçe](SPEC.md) · [English](SPEC.en.md) · [Deutsch](SPEC.de.md)

# v0.33.3 uyumluluk
VERSION tek sürüm kaynağıdır. CI tüm Git geçmişini ve bağımlılıkları denetler. Onaylı main etiketi için kaynak ZIP, SHA-256 ve sürüm notları oluşturulur. İletişim adresi yalnız README ve SECURITY belgelerinde bulunur. Eski commit ve etiketler korunur. [Gereksinimler](REQUIREMENTS.md) · [İzlenebilirlik](TRACEABILITY.md)

Şema, yetki ve hosting değişmez.

## Otomatik yayın düzeltmesi

Yayın işi olayın commit kimliğini alır. Açıklamalı etiket, HEAD ve origin/main aynı commit'i göstermelidir. CI bu koşulları geçici bir depoda yayın oluşturmadan sınar. Mevcut etiketler ve canlı kurulum değişmez.
