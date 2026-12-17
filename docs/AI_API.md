# Ücretsiz ürün asistanı · v0.33.0

Envanter → AI Import altında tek ürünle çalışın. Asistan için ürün oluşturma ve AI izni gerekir. Stok ve aktif kayıt ayrı onaylanır.

1. Barkodun net, yatay bir fotoğrafını seçin veya sayıyı girin. Barkod cihazda okunur. Kitaplarda **ISBN ile Open Library’de ara** yalnızca ISBN bilgisini sunucu üzerinden kataloğa gönderir. Bulunmayan baskıları elle tamamlayın. Diğer barkodlar kartı eşleştirmek için kullanılır.
2. Hazır görsel modeli olan tarayıcılarda **Cihazda fotoğraf analizi** ile aynı ürüne ait 1–3 fotoğraf seçin. Otomatik model indirilmez. Türkçe metin ve ISBN’yi kitaptan doğrulayın.
3. Alternatif olarak **ChatGPT · JSON** içinde sorguyu kopyalayın. Gizli bilgilerden arındırılmış görselleri kendi sohbetinize ekleyin. JSON yanıtını yapıştırıp **Formu doldur** seçin. Yeni sonuç mevcut formun yerini alır.
4. Alanları düzeltin, emin olmadıklarınızı silin. Doğrulanan alanlar kullanıcı beyanıdır. Etiketleri virgülle ayırın. Kategoriye mevcut tam yolu yazın. **İncelemeye aktar** veya **Paketi indir** ile ilerleyin. Paket fotoğraf içermez.
5. Olası eşleşmeleri inceleyin. Aktarılacak alanları seçip kategoriyi, takip tipini ve birimi kontrol edin. **Taslak oluştur** işlemi stok eklemez.

API anahtarı, ücretli geçiş, Ollama veya arka planda fotoğraf gönderimi yoktur. Katalog erişilemezse manuel giriş ve dosya aktarımı çalışır. Önceki sağlayıcı profilleri kullanılmaz. Eski incelemeler korunur. Veritabanı şeması değişmedi.

### Dosya seçimi · v0.33.1

Barkod fotoğrafında **Fotoğraf çek veya seç**, hazır .bkstok dosyalarında **Paket seç** düğmesini kullanın. Seçilen dosya adları düğmenin altında görünür. Kamera seçenekleri cihazınıza göre değişebilir.
