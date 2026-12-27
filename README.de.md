![SmartBeaver Media · Deine Bilder in WordPress](docs/intro-de.webp)

[English](README.md) · **Deutsch** · [**Plugin herunterladen**](https://github.com/herrMartin/smartbeaver-media/releases/latest/download/smartbeaver-media.zip) · [Grafikpaket](https://github.com/herrMartin/smartbeaver-media/releases/latest/download/smartbeaver-media-graphics.zip) · [Releases](https://github.com/herrMartin/smartbeaver-media/releases)

# SmartBeaver Media

Lade Fotos direkt als WebP hoch und sieh vor dem Aufräumen, wie viel Platz alte Kopien belegen. SmartBeaver Media funktioniert eigenständig und zusammen mit [SmartBeaver](https://github.com/herrMartin/smartbeaver).

## Bilder hochladen

Klicke in der WordPress-Seitenleiste auf den **Biber mit dem türkisfarbenen Pfeil**. Stelle Höhe und Qualität ein und ziehe Fotos oder einen Ordner in die Fläche. Lass den Tab geöffnet, bis alle Dateien verarbeitet sind. Mit **Pause** hältst du die Warteschlange an. Laufende Uploads werden abgeschlossen.

![WordPress-Menü mit dem Eintrag Bilder hochladen und der Ablage für Fotos](docs/sidebar-de.webp)

**Behalte deine Originale auf dem Computer.** Nur dieser Uploader wandelt geeignete JPEG- und PNG-Dateien beim Hochladen in WebP um. Nach erfolgreicher Prüfung ersetzt die WebP-Datei die hochgeladene Kopie auf dem Server. Das normale WordPress-Uploadformular und bisherige Bilder bleiben davon unberührt.

Imagick wandelt unterstützte RGB- und CMYK-Profile nach sRGB um. GD erhält kompatible RGB-Profile. Bei unsicherer Konvertierung bleibt das Ausgangsformat erhalten. Zusätzliche Vorschaubilder können dann oder zum Schutz eines beibehaltenen Profils entfallen.

<details>
<summary>Beispiel ansehen · Evening Breeze von 392 KiB auf 96 KiB</summary>

An einer lokalen Testdatei wurden aus 401.758 Byte JPEG insgesamt 97.950 Byte WebP. Die Ersparnis hängt vom Motiv und den Einstellungen ab.

![Upload-Ergebnis mit Größen und Farbprofilen](docs/results-de.webp)

</details>

## Alte Bildgrößen aufräumen

Klicke in der WordPress-Seitenleiste auf **SmartBeaver Media** mit dem Biber, der den Fotostreifen hält. Wähle **Bildgrößen prüfen** und markiere die Gruppen, die du nicht mehr verwendest. Sichere zuerst Datenbank und Uploads. Externe Links, Theme-Dateien und dynamische Ausgaben können der Prüfung entgehen.

![Kopien prüfen, in Quarantäne verschieben und Sicherungen nach der Frist manuell löschen](docs/cleanup-de.webp)

Die Quarantäne belegt bis zur bestätigten Löschung Speicher. Standardmäßig sind Kopien 30 Tage geschützt. Du kannst sie wiederherstellen oder nach Ablauf der Frist manuell löschen. **Jetzt löschen** überspringt die Quarantäne und erfordert eine zusätzliche Bestätigung.

## Bildanleitung

Der Biber mit dem Fotostreifen führt durch die Übersicht. Der Biber mit der Lupe hilft beim Vergleichen von Dubletten. Öffne eine Ansicht unten oder den Reiter **Bildanleitung** im Plugin.

![Übersicht mit sechs Werkzeugen und dem Biber mit dem Fotostreifen](assets/guide/de-home.webp)

| Einrichten | Prüfen | Bearbeiten |
|---|---|---|
| [Übersicht](assets/guide/de-home.webp) | [Speicherplatz](assets/guide/de-storage.webp) | [Vorschauen prüfen](assets/guide/de-repair.webp) |
| [Upload und Farbprofile](assets/guide/de-upload.webp) | [Alte Kopien auswählen](assets/guide/de-cleanup.webp) | [WebP und AVIF](assets/guide/de-convert.webp) |
| [Größen verwalten](assets/guide/de-sizes.webp) | [Doppelte Bilder](assets/guide/de-duplicates.webp) | [Zuschneiden](assets/guide/de-editor.webp) |
| [Quarantäne öffnen](assets/guide/de-vault.webp) | [Bildlinks prüfen](assets/guide/de-links.webp) | [Verlauf](assets/guide/de-history.webp) |

Die Ansichten stammen aus einer WordPress-Testinstallation mit Beispielfotos. Uploadgrenzen, Menüreihenfolge und Bildformate hängen von der Website ab. Große Prüfungen können über WP-Cron weiterlaufen. Bei vorhandenen Bildern bleiben nach Zuschnitt oder Konvertierung frühere Dateien und ihre öffentlichen Adressen erhalten.

## Installation und Updates

1. Installiere das Plugin-ZIP über **Plugins → Neues Plugin hinzufügen → Plugin hochladen** und aktiviere es.
2. Die Oberfläche ist standardmäßig englisch. Wähle unter **Benutzer → Profil → Sprache** ausdrücklich **Deutsch**. Bei „Website-Standard“ bleibt das Plugin auf Englisch.
3. Ab 1.0.1 erscheinen signierte Updates unter **Plugins → Installierte Plugins**. Von 1.0.0 aus ersetze die Version einmal durch das Plugin-ZIP. Der Ordnername bleibt `smartbeaver-media`.

WordPress ab 7.1, PHP ab 8.0, lokale Medien, Administrator- und Uploadrechte. Bildfunktionen hängen von Imagick und GD ab. Updates benötigen OpenSSL und HTTPS-Zugriff auf GitHub. Eine GitHub-Anmeldung ist nicht erforderlich.

<details>
<summary>Release erstellen</summary>

Aktualisiere Plugin-Header, Versionskonstante, Stable-Tag und Änderungen. Starte unter Windows in PowerShell 7.2 oder neuer `./tools/build.ps1 -SigningKeyPath $keyPath` mit dem lokal geschützten Schlüssel außerhalb des Repositorys. Ohne Schlüssel entsteht ein unsigniertes Testpaket. Prüfe die Dateien unter `dist/X.Y.Z`. Veröffentliche unter `vX.Y.Z` das versionierte ZIP, die identische Datei `smartbeaver-media.zip`, das signierte Manifest `smartbeaver-media-manifest.json` und das separate Grafikpaket `smartbeaver-media-graphics.zip`. Prüfe die Downloads über das neueste Release.

</details>

[Anleitung und Versionsverlauf](readme.txt) · [Bildnachweise](docs/CREDITS.md) · [GPL-2.0-or-later](LICENSE)
