<p align="center"><img src="public/icons/icon-192.png" width="90" alt="BKstok"></p>
<h1 align="center">Güvenlik · Security · Sicherheit</h1>
<p align="center"><a href="README.md">Ana sayfa</a> · <a href="TANITIM.md">Tanıtım</a> · <a href="OZELLIKLER.md">Özellikler</a> · <a href="KURULUM.md">Kurulum</a> · <a href="SECURITY.md">Güvenlik</a></p>

**[Özel bildirim gönder · Report privately · Vertraulich melden](https://github.com/BKroboTech/BKstok/security/advisories/new)**

> Güvenlik açığının ayrıntılarını herkese açık GitHub Issues sayfasında paylaşmayın.

**TR** Bir açık bulduysanız GitHub'da **Security → Report a vulnerability** seçeneğini kullanın. Bu seçenek yoksa açık bir konuya teknik ayrıntı yazmayın. Yalnızca özel bildirim kanalının etkinleştirilmesini isteyin.

**EN** Use **Security → Report a vulnerability**. If unavailable, request a private channel without disclosing the issue.

**DE** Bitte unter **Security → Report a vulnerability** vertraulich melden. Falls die Option fehlt, zunächst ohne technische Details einen privaten Meldeweg anfordern.

## Bildirime neler eklenmeli?

- Sürüm numarası ve etkilenen özellik
- Deneme ortamında, uydurma verilerle tekrarlama adımları
- Beklenen sonuç, gözlenen sonuç ve olası etki

Parola, çerez, anahtar, kişisel bilgi, sunucu adresi, ham günlük veya yedek eklemeyin. Yalnızca kendi test ortamınızda çalışın.

## Kurulumunuzu koruyun

- Yalnızca `public/` dizinini web üzerinden erişime açın. Ortam dosyalarını ve yedekleri bu dizinin dışında tutun.
- Ortak cihazlarda oturumu kapatın. Kaybolan cihazların güvenini **Hesap güvenliği** bölümünden kaldırın.
- Yedek parolasını arşivden ayrı saklayın. [Geri yüklemeyi](docs/SYSTEM_RECOVERY.md) deneme ortamında kontrol edin.

## English

Report the version, affected feature, reproduction steps with fictional data, expected and observed behavior and potential impact. Test only in your own environment. Omit passwords, cookies, keys, personal data, hosts, raw logs and backups.

Expose only `public/`. Keep environment files and backups outside it. Sign out on shared devices and revoke lost devices in account security. Store the backup password separately and [test recovery](docs/SYSTEM_RECOVERY.md) in isolation.

## Deutsch

Nennen Sie Version, Funktion, Schritte mit Testdaten, erwartetes und beobachtetes Verhalten sowie mögliche Folgen. Testen Sie nur in Ihrer eigenen Umgebung. Senden Sie keine Passwörter, Cookies, Schlüssel, personenbezogenen Daten, Serveradressen, Rohprotokolle oder Sicherungen.

Geben Sie nur `public/` frei. Bewahren Sie Umgebungsdateien und Sicherungen außerhalb auf. Melden Sie sich auf gemeinsam genutzten Geräten ab und entziehen Sie verlorenen Geräten das Vertrauen in den Kontoeinstellungen. Bewahren Sie das Sicherungspasswort getrennt auf und [testen Sie die Wiederherstellung](docs/SYSTEM_RECOVERY.md) isoliert.
