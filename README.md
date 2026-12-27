# SmartBeaver Media

Ein eigenständiges WordPress-Plugin für große Bildarchive. **SmartBeaver Media** funktioniert allein und parallel zu [SmartBeaver](https://github.com/herrMartin/smartbeaver).

[**Aktuelles Plugin-ZIP herunterladen**](https://github.com/herrMartin/smartbeaver-media/releases/latest/download/smartbeaver-media.zip) · [Releases](https://github.com/herrMartin/smartbeaver-media/releases) · [Anleitung](readme.txt)

## Installation und Updates

1. Das Plugin-ZIP in WordPress über **Plugins → Neues Plugin hinzufügen → Plugin hochladen** installieren und aktivieren.
2. Unter **Medien → SmartBeaver Media** die gewünschte Prüfung starten.
3. Neue Versionen erscheinen unter **Plugins → Installierte Plugins**. Dort kannst du auch automatische Updates einschalten.

**Wechsel von 1.0.0**

Lade das neue ZIP einmal manuell hoch und wähle **Aktuelle Version durch hochgeladene ersetzen**. Ab 1.0.1 ist der GitHub-Updater integriert. Verwende das fertige Plugin-ZIP aus den Releases. Der Ordnername muss `smartbeaver-media` bleiben.

## Funktionen

- Alte Bildgrößen gezielt prüfen und mögliche Speicherersparnis vor der Auswahl sehen
- Quarantäne für 7, 30 oder 90 Tage, Wiederherstellung und separat bestätigte Löschung
- Speicherverbrauch, Dubletten, ähnliche Bilder und fehlende Verweise untersuchen
- Vorschauen ergänzen und Bildverknüpfungen korrigieren
- Bilder zuschneiden, Bildgrößen verwalten und JPEG oder PNG nach WebP oder AVIF umwandeln
- Große Aufträge pausieren und mit WP-Cron im Hintergrund fortsetzen

Externe Verweise und dynamische Ausgaben können unerkannt bleiben. Sichere Datenbank und Uploads vor dem Löschen. Eine Quarantäne belegt bis zur endgültigen Löschung Speicher. Die Konvertierung behält ältere Dateien zur Wiederherstellung bei.

## Voraussetzungen

WordPress ab 7.1, PHP ab 8.0 und lokale Bilddateien. Einige Bildfunktionen benötigen GD oder einen passenden WordPress-Bildeditor. Für Updates benötigt WordPress OpenSSL und HTTPS-Zugriff auf GitHub. Eine Anmeldung bei GitHub ist nicht erforderlich.

## Releases erstellen

1. Versionsnummer in Plugin-Header, Konstante und Stable-Tag sowie die Änderungsliste aktualisieren.
2. Unter Windows mit PowerShell 7 `./tools/build.ps1 -SigningKeyPath $keyPath` aufrufen. Der Pfad verweist auf den lokal geschützten Signaturschlüssel des Herausgebers außerhalb des Repositorys. Ohne Schlüssel lässt sich ein unsigniertes Test-ZIP bauen.
3. Die erzeugten Dateien in `dist` prüfen. Ein stabiles Release mit Tag `vX.Y.Z` anlegen und die versionierte ZIP-Datei, die identische Datei `smartbeaver-media.zip` und das signierte Manifest `smartbeaver-media-manifest.json` gemeinsam veröffentlichen.
4. Den Download über die Links des neuesten Releases prüfen. Der Updater verwendet die signierte Versionsnummer und lädt ausschließlich das zugehörige versionierte Paket.

## Lizenz

GPL-2.0-or-later. Die Medienfunktionen basieren auf SmartBeaver 2.3.12. [Lizenztext](LICENSE)
