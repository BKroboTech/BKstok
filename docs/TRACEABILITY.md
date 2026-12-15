# Gereksinim ve test planı

[v0.19 kabul değerlendirmesi](AUDIT_019.md) · [v0.13 karşılaştırması ve kapsam sınırları](AUDIT_013.md)

Önerilen ilk çalışma dilimleri aşağıdadır. Kimlikler test planında ayrılmıştır. v0.1.0 için tests/Feature/FoundationTest.php ve tests/browser/login.spec.ts çalıştırıldı. Satırlardaki sonuçlar yalnız bu testlerin kapsamını gösterir. Birden fazla kimliği aynı senaryo karşılayabilir. Her dilimde ilgili satıra test yolu, sonuç ve commit eklenecek. Güvenlik her dilimde yeniden sınanacak.

| Gereksinim | Kapsam | İlk dilim | Test kimliği | Durum |
|---|---|---|---|---|
| FR-001 | Ürün konum değişikliği | v0.5 | T-FR-001 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-002 | Kutuyu içerikle taşıma | v0.5 | T-FR-002 | Yerel test · StockTest::test_move_stocked_box_keeps_all_balances_and_history |
| FR-003 | Kısmi ve toplu transfer | v0.5 | T-FR-003 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-004 | Aynı ürün çoklu konum | v0.5 | T-FR-004 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-005 | Demirbaş/sarf ayrımı | v0.5 | T-FR-005 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-006 | Stok giriş/çıkış | v0.5 | T-FR-006 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-007 | Minimum stok | v0.5 | T-FR-007 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-008 | Kritik stok | v0.5 | T-FR-008 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-009 | Tükenme uyarısı | v0.5 | T-FR-009 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-010 | Hedef/maksimum stok | v0.5 | T-FR-010 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-011 | Satın alma ihtiyaç listesi | v0.5 | T-FR-011 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-012 | Proje bazlı tüketim | v0.8 | T-FR-012 | Uygulandı · [testler ve sınırlar](PROJECTS.md) |
| FR-013 | Rezervasyon | v0.8 | T-FR-013 | Uygulandı · [testler ve sınırlar](PROJECTS.md) |
| FR-014 | Ödünç/iade | v0.8 | T-FR-014 | Uygulandı · [testler ve sınırlar](PROJECTS.md) |
| FR-015 | Arızalı ürün | v0.5 | T-FR-015 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-016 | Çoklu birim | v0.5 | T-FR-016 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-017 | Ondalıklı miktar | v0.5 | T-FR-017 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-018 | Stok/konum geçmişi | v0.5 | T-FR-018 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| FR-019 | Sayım ve düzeltme | v0.5 | T-FR-019 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| USR-001 | Çoklu kullanıcı | v0.2 | T-USR-001 | FoundationTest ve IdentityTest geçti |
| USR-002 | Kullanıcı adı ve şifre | v0.2 | T-USR-002 | FoundationTest ve IdentityTest geçti |
| USR-003 | Rol tabanlı yetki | v0.2 | T-USR-003 | IdentityTest geçti |
| USR-004 | Salt okunur izleyici | v0.2 | T-USR-004 | FoundationTest ve IdentityTest geçti |
| USR-005 | Kullanıcı yönetim paneli | v0.2 | T-USR-005 | identity.spec.ts geçti |
| USR-006 | Özel işlem yetkileri | v0.2 | T-USR-006 | Yerel test · IdentityTest::test_every_inventory_action_respects_role_state_and_explicit_grant ve identity.spec.ts |
| USR-007 | Envanter bazlı erişim | v0.2 | T-USR-007 | FoundationTest ve IdentityTest geçti |
| USR-008 | Depolama bazlı erişim | v0.2 | T-USR-008 | StructureTest · v0.3 temel kapsam geçti |
| USR-009 | Kategori bazlı erişim | v0.2 | T-USR-009 | StructureTest · v0.3 temel kapsam geçti |
| USR-010 | Veri izolasyonu | v0.1 | T-USR-010 | FoundationTest ve IdentityTest geçti |
| USR-011 | İşlem geçmişi | v0.2 | T-USR-011 | IdentityTest geçti |
| USR-012 | Oturum/cihaz yönetimi | v0.2 | T-USR-012 | IdentityTest geçti |
| USR-013 | Parola sıfırlama | v0.2 | T-USR-013 | IdentityTest geçti |
| USR-014 | PIN hızlı erişim | v0.2 | T-USR-014 | identity.spec.ts geçti |
| USR-015 | 2FA | v0.2 | T-USR-015 | IdentityTest::test_recovery_replaces_device_only_after_confirmation · v0.20 recovery.e2e.ts · [sınırlar](IDENTITY.md) |
| USR-016 | Sunucu tarafı yetki | v0.1 | T-USR-016 | FoundationTest ve IdentityTest geçti |
| USR-017 | Hassas bilgi gizleme | v0.2 | T-USR-017 | IdentityTest geçti |
| USR-018 | Aktif/pasif hesap | v0.2 | T-USR-018 | FoundationTest ve IdentityTest geçti |
| CAT-001 | Dinamik kategori | v0.3 | T-CAT-001 | StructureTest · v0.3 temel kapsam geçti |
| CAT-002 | Çok seviyeli hiyerarşi | v0.3 | T-CAT-002 | StructureTest · v0.3 temel kapsam geçti |
| CAT-003 | Düzenleme ve taşıma | v0.3 | T-CAT-003 | StructureTest · v0.3 temel kapsam geçti |
| CAT-004 | Birleştirme | v0.3 | T-CAT-004 | StructureTest · v0.3 temel kapsam geçti |
| CAT-005 | Arşivleme | v0.3 | T-CAT-005 | StructureTest · v0.3 temel kapsam geçti |
| CAT-006 | Görsel ikon renk | v0.3 | T-CAT-006 | StructureTest · v0.3 temel kapsam geçti |
| CAT-007 | Teknik özellik şablonları | v0.3 | T-CAT-007 | StructureTest · v0.3 temel kapsam geçti |
| CAT-008 | Dinamik veri tipleri | v0.3 | T-CAT-008 | StructureTest · v0.3 temel kapsam geçti |
| CAT-009 | Teknik filtreleme | v0.3 | T-CAT-009 | products.spec.ts · cm ve m aralık filtresi |
| CAT-010 | Çoklu etiket | v0.3 | T-CAT-010 | v0.4 · ürün ve kategori etiketleri |
| CAT-011 | AI kategori önerisi | v0.7 | T-CAT-011 | Kısmi · paketteki kategori ad ve yol eşleşmesi |
| CAT-012 | AI teknik alan doldurma | v0.7 | T-CAT-012 | Uygulandı · [kapsam ve testler](AI_PACKAGE.md) |
| CAT-013 | Kategori raporu | v0.9 | T-CAT-013 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| CAT-014 | Kategori yetkisi | v0.3 | T-CAT-014 | StructureTest · v0.3 temel kapsam geçti |
| CAT-015 | Envantere özel kategori | v0.3 | T-CAT-015 | StructureTest · v0.3 temel kapsam geçti |
| CAT-016 | Silme ve bütünlük | v0.3 | T-CAT-016 | StructureTest · v0.3 temel kapsam geçti |
| CAT-017 | Üst kategoriden özellik devralma | v0.3 | T-CAT-017 | StructureTest · v0.3 temel kapsam geçti |
| CAT-018 | Şablon içe/dışa aktarma | v0.3 | T-CAT-018 | structure.spec.ts · JSON aktarımı geçti |
| PRD-001 | Standart ürün kartı | v0.4 | T-PRD-001 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| PRD-002 | Dinamik teknik özellik | v0.4 | T-PRD-002 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| PRD-003 | Ürüne özel alan | v0.4 | T-PRD-003 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| PRD-004 | Çoklu fiziksel stok | v0.4 | T-PRD-004 | Yerel test · StockTest::test_transfer_retry_atomic_batch_and_reversal |
| PRD-005 | Çoklu fotoğraf/belge | v0.6 | T-PRD-005 | Yerel test · MediaTest::test_technical_files_and_encrypted_scoped_archive · PDF, TXT ve STEP |
| PRD-006 | Marka/üretici | v0.4 | T-PRD-006 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| PRD-007 | Model/MPN | v0.4 | T-PRD-007 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| PRD-008 | Satın alma geçmişi | v0.4 | T-PRD-008 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| PRD-009 | Tedarikçi | v0.4 | T-PRD-009 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| PRD-010 | Çoklu para birimi | v0.9 | T-PRD-010 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| PRD-011 | Envanter değer hesabı | v0.9 | T-PRD-011 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| PRD-012 | Fatura/garanti | v0.4 | T-PRD-012 | Yerel test · MediaTest::test_purchase_documents_are_private_and_bound_to_one_product ve products.spec.ts |
| PRD-013 | Fiziksel durum | v0.4 | T-PRD-013 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| PRD-014 | Çalışma durumu | v0.4 | T-PRD-014 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| PRD-015 | Bakım/onarım | v0.8 | T-PRD-015 | Uygulandı · [testler ve sınırlar](PROJECTS.md) |
| PRD-016 | Kalibrasyon | v0.8 | T-PRD-016 | Uygulandı · [testler ve sınırlar](PROJECTS.md) |
| PRD-017 | AI araştırma geçmişi | v0.7 | T-PRD-017 | Uygulandı · [kapsam ve testler](AI_PACKAGE.md) |
| PRD-018 | Kaynak/doğrulama | v0.7 | T-PRD-018 | Uygulandı · [kapsam ve testler](AI_PACKAGE.md) |
| PRD-019 | Taslak | v0.4 | T-PRD-019 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| PRD-020 | Arşiv | v0.4 | T-PRD-020 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| PRD-021 | Sekmeli detay | v0.4 | T-PRD-021 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| PRD-022 | Kullanıcı/değişiklik geçmişi | v0.4 | T-PRD-022 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| PRD-023 | AI onayı | v0.7 | T-PRD-023 | Uygulandı · [kapsam ve testler](AI_PACKAGE.md) |
| PRD-024 | Notlar | v0.4 | T-PRD-024 | v0.4 · ProductTest ve products.spec.ts kapsamında |
| MED-001 | Çoklu fotoğraf | v0.6 | T-MED-001 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-002 | Orijinali koruma | v0.6 | T-MED-002 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-003 | Standart katalog | v0.6 | T-MED-003 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-004 | Ana görsel seçimi | v0.6 | T-MED-004 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-005 | Önizleme | v0.6 | T-MED-005 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-006 | Sıkıştırma | v0.6 | T-MED-006 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-007 | Mobil kamera | v0.6 | T-MED-007 | Kısmi · v0.24 products.spec.ts sentetik dosya seçimi, gerçek kamera açık |
| MED-008 | Çoklu yükleme | v0.6 | T-MED-008 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-009 | Sürükle bırak | v0.6 | T-MED-009 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-010 | Temel düzenleme | v0.6 | T-MED-010 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-011 | AI düzenleme | v0.10 | T-MED-011 | Kısmi · v0.17 AiTest::test_catalog_preview_is_bounded_private_and_replayable · ışık ve kontrast, üretim açık |
| MED-012 | AI işaretleme | v0.10 | T-MED-012 | Kısmi · AI önerisi ve temsili medya etiketi |
| MED-013 | OCR | v0.7 | T-MED-013 | Kısmi · AiTest::test_local_image_and_replay, gerçek OCR doğruluğu açık |
| MED-014 | Depolama görselleri | v0.6 | T-MED-014 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-015 | Cihaz görselleri | v0.6 | T-MED-015 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-016 | Çoklu belge | v0.6 | T-MED-016 | Yerel test · MediaTest::test_technical_files_and_encrypted_scoped_archive · PDF, TXT ve STEP |
| MED-017 | PDF önizleme | v0.6 | T-MED-017 | Kısmi · MediaTest ve products.spec.ts PDF yanıtını ve önizleme adresini sınar, gerçek sayfa çizimi açık |
| MED-018 | Dosya sürümü | v0.6 | T-MED-018 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-019 | Kaynak | v0.6 | T-MED-019 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-020 | SHA-256 bütünlük | v0.6 | T-MED-020 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-021 | Kopya tespiti | v0.6 | T-MED-021 | Yerel test · MediaTest::test_technical_files_and_encrypted_scoped_archive · envantere özel seri sayısı |
| MED-022 | Yetkili erişim | v0.1 | T-MED-022 | Yerel test · MediaTest.php erişim sınırları |
| MED-023 | Git kişisel veri ayrımı | v0.1 | T-MED-023 | Yerel kontrol · Git dışında özel medya ve private-local |
| MED-024 | Modüler depolama | v0.6 | T-MED-024 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| MED-025 | Dosya yedekleme | v0.9 | T-MED-025 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| MED-026 | HEIC | v0.6 | T-MED-026 | Açık · yerel HEIC çözücüsü yok |
| MED-027 | Tür boyut güvenlik doğrulama | v0.6 | T-MED-027 | Kısmi · [v0.26 MediaTest ve ImportTest, gerçek ClamAV doğrulaması açık](MEDIA.md) |
| MED-028 | EXIF konum gizliliği | v0.6 | T-MED-028 | Uygulandı · [kapsam ve testler](MEDIA.md) |
| AI-001 | Manuel mod | v0.4 | T-AI-001 | Yerel test · ProductTest.php |
| AI-002 | AI Import | v0.7 | T-AI-002 | Uygulandı · [kapsam ve testler](AI_PACKAGE.md) |
| AI-003 | AI API | v0.10 | T-AI-003 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-004 | Çoklu sağlayıcı | v0.10 | T-AI-004 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-005 | Görev bazlı sağlayıcı | v0.10 | T-AI-005 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-006 | Model seçimi | v0.10 | T-AI-006 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-007 | Fotoğraftan tanıma | v0.10 | T-AI-007 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-008 | OCR | v0.10 | T-AI-008 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-009 | Marka/model | v0.10 | T-AI-009 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-010 | Web araştırma | v0.10 | T-AI-010 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-011 | Üretici kaynakları | v0.10 | T-AI-011 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-012 | Datasheet/kılavuz | v0.10 | T-AI-012 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-013 | Teknik özellik | v0.10 | T-AI-013 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-014 | Açıklama | v0.10 | T-AI-014 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-015 | Kategori | v0.10 | T-AI-015 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-016 | Etiket | v0.10 | T-AI-016 | Kısmi · [sahte yanıtlarla denendi](AI_API.md) |
| AI-017 | Katalog görseli | v0.10 | T-AI-017 | Kısmi · v0.17 AiTest::test_catalog_preview_is_bounded_private_and_replayable · ışık ve kontrast, üretim açık |
| AI-018 | Veri paketi | v0.7 | T-AI-018 | Kısmi · v0.23 tek ürün ve seçili ek, [paket kapsamı](AI_PACKAGE.md) |
| AI-019 | .bkstok import | v0.7 | T-AI-019 | Kısmi · ImportTest::test_approved_package_attachment_transfer_and_export · tek ürün, onaylı ek |
| AI-020 | .bkstok export | v0.7 | T-AI-020 | Kısmi · v0.23 tek ek veya eşleşen kaynaklar, çoklu ek açık |
| AI-021 | Alan bazlı kaynak | v0.7 | T-AI-021 | Uygulandı · [kapsam ve testler](AI_PACKAGE.md) |
| AI-022 | Alan bazlı doğrulama | v0.7 | T-AI-022 | Uygulandı · [kapsam ve testler](AI_PACKAGE.md) |
| AI-023 | Belirsiz/çelişkili bilgi | v0.7 | T-AI-023 | Uygulandı · [kapsam ve testler](AI_PACKAGE.md) |
| AI-024 | Tekrar tespiti | v0.7 | T-AI-024 | Kısmi · ad, model, MPN, barkod ve birebir görsel özeti, seri ve benzerlik açık |
| AI-025 | Kullanıcı onayı | v0.7 | T-AI-025 | Uygulandı · [kapsam ve testler](AI_PACKAGE.md) |
| AI-026 | API anahtar güvenliği | v0.10 | T-AI-026 | Uygulandı · [yerel test kapsamı](AI_API.md) |
| AI-027 | Kullanım/maliyet | v0.10 | T-AI-027 | Kısmi · tahmini bütçe, fatura doğrulanmadı |
| AI-028 | Harcama limiti | v0.10 | T-AI-028 | Kısmi · tahmini bütçe, fatura doğrulanmadı |
| AI-029 | İşlem geçmişi | v0.10 | T-AI-029 | Uygulandı · [yerel test kapsamı](AI_API.md) |
| AI-030 | Toplu analiz | v0.7 | T-AI-030 | Kısmi · birden fazla paket, kutu analizi açık |
| AI-031 | AI yetkisi | v0.10 | T-AI-031 | Uygulandı · [yerel test kapsamı](AI_API.md) |
| AI-032 | AI olmadan tam yönetim | v0.4 | T-AI-032 | Kısmi · sağlayıcı kapalıyken products.spec.ts |
| AI-033 | Paket sürümü | v0.7 | T-AI-033 | Uygulandı · [kapsam ve testler](AI_PACKAGE.md) |
| AI-034 | Yeniden araştırma | v0.10 | T-AI-034 | Kısmi · elle yeni istek, otomatik tekrar yok |
| AI-035 | Doğrulanmış bilgi koruma | v0.7 | T-AI-035 | Uygulandı · [kapsam ve testler](AI_PACKAGE.md) |
| AI-036 | Hata/yeniden deneme | v0.10 | T-AI-036 | Kısmi · elle yeni istek, otomatik tekrar yok |
| AI-037 | Harici veri gizliliği | v0.10 | T-AI-037 | Uygulandı · [yerel test kapsamı](AI_API.md) |
| AI-038 | Paket güvenliği | v0.7 | T-AI-038 | Uygulandı · [kapsam ve testler](AI_PACKAGE.md) |
| STK-001 | İlk giriş | v0.5 | T-STK-001 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-002 | Satın alma/giriş | v0.5 | T-STK-002 | Yerel test · StockTest::test_purchase_becomes_stock_once_for_matching_product_and_quantity |
| STK-003 | Çıkış | v0.5 | T-STK-003 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-004 | Tam transfer | v0.5 | T-STK-004 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-005 | Kısmi transfer | v0.5 | T-STK-005 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-006 | Toplu transfer | v0.5 | T-STK-006 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-007 | Kutu içerikle taşıma | v0.5 | T-STK-007 | Yerel test · StockTest::test_move_stocked_box_keeps_all_balances_and_history |
| STK-008 | Çoklu konum | v0.5 | T-STK-008 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-009 | Sahip olunan stok | v0.5 | T-STK-009 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-010 | Fiziksel stok | v0.5 | T-STK-010 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-011 | Kullanılabilir stok | v0.5 | T-STK-011 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-012 | Minimum | v0.5 | T-STK-012 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-013 | Kritik | v0.5 | T-STK-013 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-014 | Hedef | v0.5 | T-STK-014 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-015 | Maksimum | v0.5 | T-STK-015 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-016 | Tükenme | v0.5 | T-STK-016 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-017 | Satın alma listesi | v0.5 | T-STK-017 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-018 | Proje malzemesi | v0.8 | T-STK-018 | Uygulandı · [testler ve sınırlar](PROJECTS.md) |
| STK-019 | Rezervasyon | v0.8 | T-STK-019 | Uygulandı · [testler ve sınırlar](PROJECTS.md) |
| STK-020 | Rezervasyon iptali | v0.8 | T-STK-020 | Uygulandı · [testler ve sınırlar](PROJECTS.md) |
| STK-021 | Sarf | v0.8 | T-STK-021 | Uygulandı · [testler ve sınırlar](PROJECTS.md) |
| STK-022 | Ödünç | v0.8 | T-STK-022 | Uygulandı · [testler ve sınırlar](PROJECTS.md) |
| STK-023 | Tam/kısmi iade | v0.8 | T-STK-023 | Uygulandı · [testler ve sınırlar](PROJECTS.md) |
| STK-024 | İade hatırlatma | v0.8 | T-STK-024 | Uygulandı · [testler ve sınırlar](PROJECTS.md) |
| STK-025 | Arızalı | v0.5 | T-STK-025 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-026 | Onarım | v0.5 | T-STK-026 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-027 | Hurda/kayıp | v0.5 | T-STK-027 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-028 | Satış/bağış | v0.5 | T-STK-028 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-029 | Çoklu birim | v0.5 | T-STK-029 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-030 | Ondalıklı miktar | v0.5 | T-STK-030 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-031 | Birim dönüşümü | v0.5 | T-STK-031 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-032 | Ambalaj birimi | v0.5 | T-STK-032 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-033 | Fiziksel sayım | v0.5 | T-STK-033 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-034 | Konum sayımı | v0.5 | T-STK-034 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-035 | Fark raporu | v0.5 | T-STK-035 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-036 | Onaylı düzeltme | v0.5 | T-STK-036 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-037 | Değişmez geçmiş | v0.5 | T-STK-037 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-038 | Negatif stok engeli | v0.5 | T-STK-038 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-039 | Atomik işlem | v0.5 | T-STK-039 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-040 | Eş zamanlı kontrol | v0.5 | T-STK-040 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-041 | Mükerrer engeli | v0.5 | T-STK-041 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-042 | Veri bütünlüğü | v0.5 | T-STK-042 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-043 | Ters kayıt | v0.5 | T-STK-043 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| STK-044 | Yetki kontrolü | v0.5 | T-STK-044 | Uygulandı · senaryo kapsamı için [STOCK](STOCK.md) |
| BAK-001 | Tam sistem | v0.9 | T-BAK-001 | Kısmi · [v0.21 sistem veri arşivi, sunucu kurulumu hariç](SYSTEM_RECOVERY.md) |
| BAK-002 | DB | v0.9 | T-BAK-002 | Kısmi · [v0.21 kalıcı MariaDB uygulama verileri](SYSTEM_RECOVERY.md) |
| BAK-003 | Medya | v0.9 | T-BAK-003 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| BAK-004 | Artımlı | v0.9 | T-BAK-004 | Planlandı · yerel deneme kapsamı dışında |
| BAK-005 | Envanter | v0.9 | T-BAK-005 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| BAK-006 | Manuel | v0.9 | T-BAK-006 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| BAK-007 | Zamanlanmış | v0.9 | T-BAK-007 | Kısmi · v0.22 ReportTest, duraklatma ve takvim, artımlı medya ve cron açık |
| BAK-008 | Güncelleme öncesi | v0.9 | T-BAK-008 | Kısmi · [v0.26 elle başlatılan yedek ve son beş özet kontrolü](SYSTEM_RECOVERY.md) · otomatik tetikleme açık |
| BAK-009 | Saklama süresi | v0.9 | T-BAK-009 | Kısmi · v0.22 ReportTest, süre ve boyut görünümü, otomatik silme açık |
| BAK-010 | Uzak hedef | v0.9 | T-BAK-010 | Planlandı · yerel deneme kapsamı dışında |
| BAK-011 | 3-2-1 | v0.9 | T-BAK-011 | Planlandı · yerel deneme kapsamı dışında |
| BAK-012 | Yönetim paneli | v0.9 | T-BAK-012 | Kısmi · v0.22 Vault.vue ve products.spec.ts, yerel izleme ve duraklatma |
| BAK-013 | İndir/yükle | v0.9 | T-BAK-013 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| BAK-014 | Tam geri yükleme | v0.9 | T-BAK-014 | Kısmi · [v0.26 boş hedef ve kurtarma kaydı doğrulandı, canlı geçiş açık](SYSTEM_RECOVERY.md) |
| BAK-015 | Envanter geri yükleme | v0.9 | T-BAK-015 | Kısmi · v0.26 VaultIntegrityTest ve ReportTest · yalıtılmış deneme, stok ilişkileri ve negatif bakiye kontrolü |
| BAK-016 | Bütünlük | v0.9 | T-BAK-016 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| BAK-017 | Sürüm uyumu | v0.9 | T-BAK-017 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| BAK-018 | Ön güvenlik yedeği | v0.9 | T-BAK-018 | Planlandı · mevcut kurtarma yalnız boş hedefe yazıyor, geri yükleme öncesi otomatik kopya yok |
| BAK-019 | Hata bildirimi | v0.9 | T-BAK-019 | Kısmi · ReportTest::test_monitor_controls_notifications_and_tenant_boundaries · v0.22 uygulama içi uyarılar, harici kanal açık |
| BAK-020 | Geçmiş | v0.9 | T-BAK-020 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| BAK-021 | Kapasite | v0.9 | T-BAK-021 | Kısmi · v0.22 ReportTest, envanter alan uyarısı, fiziksel disk kotası açık |
| BAK-022 | Excel import/export | v0.9 | T-BAK-022 | Yerel test · ProductTest::test_table_formats_preview_and_confirm ve ReportTest · [taslak kapsamı](TABLE_IMPORT.md) |
| BAK-023 | CSV import/export | v0.9 | T-BAK-023 | Yerel test · ProductTest::test_table_formats_preview_and_confirm ve ReportTest · [taslak kapsamı](TABLE_IMPORT.md) |
| BAK-024 | JSON import/export | v0.9 | T-BAK-024 | Yerel test · ProductTest::test_table_formats_preview_and_confirm ve ReportTest · [taslak kapsamı](TABLE_IMPORT.md) |
| BAK-025 | PDF export | v0.9 | T-BAK-025 | Kısmi · tarayıcı yazdırma |
| BAK-026 | Medya export | v0.9 | T-BAK-026 | Yerel test · MediaTest::test_technical_files_and_encrypted_scoped_archive · [şifreli ZIP](MEDIA.md) |
| BAK-027 | Şifreli yedek | v0.9 | T-BAK-027 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| BAK-028 | Git veri ayrımı | v0.9 | T-BAK-028 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| BAK-029 | Bakım modu | v0.9 | T-BAK-029 | Kısmi · v0.21 sistem yedeği bakım koşulu, süreçlerin durdurulması elle |
| BAK-030 | Felaket kurtarma | v0.9 | T-BAK-030 | Planlandı · yerel deneme kapsamı dışında |
| BAK-031 | Restore testi | v0.9 | T-BAK-031 | Kısmi · ReportTest::test_system_archive_and_isolated_mariadb_restore · [v0.26 ayrı MariaDB testi](SYSTEM_RECOVERY.md) |
| BAK-032 | Güvenlik kontrolleri | v0.9 | T-BAK-032 | Kısmi · rol ve oturum testleri geçti, canlı HTTPS ve hosting doğrulaması açık |
| BAK-033 | Güvenlik olayları | v0.9 | T-BAK-033 | Yerel test · IdentityTest::test_inventory_audit_and_grants_are_scoped ve [hesap olayları](IDENTITY.md) |
| BAK-034 | PWA cache güvenliği | v0.11 | T-BAK-034 | Yerel test · [PWA](PWA.md), çıkış, çevrimdışı gizlilik ve arka plandan dönüş |
| BAK-035 | Veri taşınabilirliği | v0.9 | T-BAK-035 | Kısmi · [yerel kapsam](REPORTS_VAULT.md) |
| BAK-036 | Yetki kontrolü | v0.9 | T-BAK-036 | Uygulandı · [testler ve sınırlar](REPORTS_VAULT.md) |
| TEC-001 | Laravel | v0.1 | T-TEC-001 | Temel derleme ve login.spec.ts geçti |
| TEC-002 | Vue 3 | v0.1 | T-TEC-002 | Temel derleme ve login.spec.ts geçti |
| TEC-003 | TypeScript | v0.1 | T-TEC-003 | Temel derleme ve login.spec.ts geçti |
| TEC-004 | Tailwind | v0.1 | T-TEC-004 | Temel derleme ve login.spec.ts geçti |
| TEC-005 | MySQL/MariaDB | v0.1 | T-TEC-005 | Yerel test · MariaDB 11.4.14 |
| TEC-006 | REST | v0.1 | T-TEC-006 | Kısmi · HTTP yetki ve doğrulama testleri |
| TEC-007 | PWA | v0.11 | T-TEC-007 | Kısmi · IdentityTest::test_mobile_resume_requires_current_session_and_membership · [Edge simülasyonu](PWA.md), fiziksel cihazlar açık |
| TEC-008 | Mobile first | v0.1 | T-TEC-008 | Temel derleme ve login.spec.ts geçti |
| TEC-009 | Modüler monolit | v0.1 | T-TEC-009 | Kısmi · Tek Laravel uygulaması, stok alanı ve ayrı servisler mevcut, modül sınırları kısmen tanımlı |
| TEC-010 | Multi-tenant | v0.1 | T-TEC-010 | Kısmi · FoundationTest geçti |
| TEC-011 | Merkezi ilişkisel DB | v0.1 | T-TEC-011 | Yerel test · MariaDB ve birleşik anahtarlar |
| TEC-012 | Migration | v0.1 | T-TEC-012 | Kısmi · yerel migration ve SQLite temiz kurulum |
| TEC-013 | Transaction | v0.1 | T-TEC-013 | Yerel test · StockTest.php ve StockConcurrencyTest.php |
| TEC-014 | Özel dosya depolama | v0.1 | T-TEC-014 | Yerel test · MediaTest.php ve ReportTest.php |
| TEC-015 | Modüler AI | v0.1 | T-TEC-015 | Kısmi · AiTest.php sahte sağlayıcılar |
| TEC-016 | Private GitHub | v0.1 | T-TEC-016 | GitHub kontrolü · 14.12.2026 private · [v0.19](AUDIT_019.md) |
| TEC-017 | Branch stratejisi | v0.1 | T-TEC-017 | Kısmi · main, develop ve feature dalları mevcut, uzak koruma doğrulanmadı |
| TEC-018 | SemVer | v0.1 | T-TEC-018 | Kısmi · CHANGELOG sürüm başlıkları var, yayın etiketleri doğrulanmadı |
| TEC-019 | Local | v0.1 | T-TEC-019 | Yerel test · PHP ve Edge |
| TEC-020 | Testing | v0.1 | T-TEC-020 | Yerel test · bkstok_test ve ayrı SQLite |
| TEC-021 | Staging | v0.1 | T-TEC-021 | Planlandı |
| TEC-022 | Production | v0.1 | T-TEC-022 | Planlandı |
| TEC-023 | Otomatik test | v0.1 | T-TEC-023 | Yerel test · PHPUnit ve Playwright |
| TEC-024 | CI/CD | v0.1 | T-TEC-024 | Kısmi · foundation.yml mevcut, uzak çalışma doğrulanmadı |
| TEC-025 | Ortam değişkenleri | v0.1 | T-TEC-025 | Kısmi · v0.26 PreflightTest anahtar, HTTPS ve gizlilik kontrolleri · hedef ortam açık |
| TEC-026 | Bağımlılık yönetimi | v0.1 | T-TEC-026 | Yerel kontrol · 15.12.2026 Composer ve npm denetimleri geçti · [yayın kanıtı](RELEASE_025.md) |
| TEC-027 | Modüler kod | v0.1 | T-TEC-027 | Kısmi · Ledger, Assignments, AiGateway, InventoryVault ve Vue bileşenleri mevcut, denetleyicilerde iş mantığı sürüyor |
| TEC-028 | Hosting bağımsızlığı | v0.1 | T-TEC-028 | Planlandı |
| TEC-029 | Aşamalı sürüm | v0.1 | T-TEC-029 | Kısmi · CHANGELOG ve yerel aşamalar var, yayın süreci doğrulanmadı |
| TEC-030 | Onaysız genel yayın yok | v0.1 | T-TEC-030 | Yerel kontrol · AGENTS.md açık onay gerektirir, bu dilimde yayın yapılmadı |
