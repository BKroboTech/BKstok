[Türkçe](SPEC.md) · [English](SPEC.en.md) · [Deutsch](SPEC.de.md)

# v0.33.3 Kompatibilität

Die Datei `VERSION` im Stammverzeichnis ist maßgeblich. Teilen Sie die manuellen Testergebnisse mit und holen Sie vor der Veröffentlichung die Freigabe für diese Version ein.

CI prüft Abhängigkeiten und den gesamten Git-Verlauf. Ein annotierter Tag auf main erzeugt Quellcode-ZIP, SHA-256 und Versionshinweise. Die Kontaktadresse steht nur in README und SECURITY. Alte Tags und Commits bleiben erhalten. Schema, Zugriffsrechte und Hosting bleiben unverändert.

[REQUIREMENTS](REQUIREMENTS.md) · [TRACEABILITY](TRACEABILITY.md)

Der Release-Job verwendet den Commit des Ereignisses. Annotierter Tag, HEAD und origin/main müssen auf denselben Commit verweisen. CI testet die Paketierung in einem temporären Repository ohne Veröffentlichung.

TR/EN/DE-Sprachdateien und CSS-Variablen zentral verwalten. Platzhalter, Offline-Sprache und PHP-Code in CI prüfen. Inventardaten unverändert lassen. Nur geprüfte verschlüsselte Inventarsicherungen bei ausdrücklicher Konfiguration kopieren.

## Festes Webverzeichnis

Behalten Sie die Anwendung bei jedem Update direkt im Domainverzeichnis ohne Versionsunterordner. Geben Sie nur public_html/ für das Web frei. Spiegeln Sie public/ einschließlich versteckter Dateien und erstellter Assets nach public_html/. Verwenden Sie für index.php ausschließlich deploy/public_html/index.php. Bewahren Sie Inhalt und Rechte von .env und storage/. Lagern Sie Archive und Sicherungen außerhalb des Domainverzeichnisses.
