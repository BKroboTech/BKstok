# v0.26 için önerilen kabul sırası

15 Aralık 2026 itibarıyla [izleme tablosundaki](TRACEABILITY.md) 58 kısmi, 9 planlanmış ve 1 açık kayıt. Sıralama gereksinimleri veya kabul koşullarını değiştirmez.

## P0 · Veri kaybı, erişim ve yayın güvenliği (18)

MED-027, BAK-001, BAK-002, BAK-008, BAK-010, BAK-011, BAK-014, BAK-015, BAK-018, BAK-030, BAK-031, BAK-032, TEC-010, TEC-012, TEC-021, TEC-022, TEC-024, TEC-025

## P1 · İşletim, cihazlar ve sürdürülebilirlik (21)

MED-007, MED-017, MED-026, BAK-004, BAK-007, BAK-009, BAK-012, BAK-019, BAK-021, BAK-025, BAK-029, BAK-035, TEC-006, TEC-007, TEC-009, TEC-015, TEC-017, TEC-018, TEC-027, TEC-028, TEC-029

## P2 · AI ve paket işlevleri (29)

CAT-011, MED-011, MED-012, MED-013, AI-003, AI-004, AI-005, AI-006, AI-007, AI-008, AI-009, AI-010, AI-011, AI-012, AI-013, AI-014, AI-015, AI-016, AI-017, AI-018, AI-019, AI-020, AI-024, AI-027, AI-028, AI-030, AI-032, AI-034, AI-036

Önce sentetik verilerle yalıtılmış geri yükleme, envanterler arası erişim reddi ve dosya güvenliği doğrulanmalı. Uzak hedef ve anahtar saklama kararı ayrıca gerekli. Yayından önce hedef ortam ve CI kanıtı alınmalı.

Ardından gerçek telefonlarda kamera, HEIC ve PWA kabulü, görev zamanlaması ve kapasite kontrol edilmeli. AI paketlerinde yerel içe ve dışa aktarma ile başlanmalı. Ücretli çağrı için ayrıca onay gerekir.

TEC-025 kapsamında yayın denetimi artık APP_KEY biçimini ve uzunluğunu seçili şifreleme yöntemine göre sınar. HTTPS taban adresinde kullanıcı bilgisi, sorgu veya parça kabul edilmez. Bu kontrol anahtarın rastgeleliğini veya hedef sunucunun ayarlarını kanıtlamaz. Komut yerel CLI ile sınırlıdır. Yeni yetki veya migration gerekmez.
