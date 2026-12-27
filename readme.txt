=== SmartBeaver Media ===
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Eigenständiges Werkzeug zum Prüfen, Bereinigen und Bearbeiten von WordPress-Bildern. Die Oberfläche folgt der Sprache des Benutzerkontos und ist auf Deutsch und Englisch verfügbar.

== Installation ==

1. In WordPress unter Plugins → Neues Plugin hinzufügen → Plugin hochladen die ZIP-Datei auswählen, installieren und aktivieren.
2. Medien → SmartBeaver Media öffnen. Für Änderungen brauchst du Administratorrechte sowie die jeweiligen Bearbeitungsrechte.
3. Bei umfangreichen Änderungen zuerst Datenbank und Uploads sichern.

SmartBeaver Media funktioniert ohne SmartBeaver. Beide Plugins dürfen gleichzeitig aktiv sein. Die Einstellungen, der Verlauf und die Quarantäne sind getrennt. Es werden keine früheren Sicherungen importiert. Bei aktivem SmartBeaver schützt Media zusätzlich die in dessen Galerien ausgewählten Bildgrößen. Auf der Bearbeitungsseite eines Bildes bleibt dann der vorhandene Editor von SmartBeaver sichtbar. Änderungen mit diesem Editor gehören zum bisherigen Plugin.

== Updates über WordPress ==

Ab 1.0.1 prüft das aktive Plugin im normalen WordPress-Updatezyklus die neueste stabile GitHub-Veröffentlichung von herrMartin/smartbeaver-media. Bei einer neueren Version erscheint unter Plugins → Installierte Plugins die Aktion Jetzt aktualisieren. Automatische Updates lassen sich dort optional aktivieren.

Für den Wechsel von 1.0.0 bitte einmal das neue ZIP über Plugin hochladen installieren und die vorhandene Version ersetzen. Das Plugin vorher nicht löschen. Verwende das Release-ZIP smartbeaver-media-1.0.1.zip und behalte den Ordnernamen smartbeaver-media bei.

WordPress benötigt ausgehenden HTTPS-Zugriff auf GitHub und die PHP-Erweiterung OpenSSL. Für die Abfrage wird eine kleine signierte JSON-Datei abgerufen. Beim Update wird das zur geprüften Version gehörende ZIP geladen und dessen SHA-256-Prüfsumme kontrolliert. Der Updater sendet keine Bilder, Einstellungen oder Website-URL an GitHub. Bei der Verbindung sieht GitHub die IP-Adresse des Servers.

== Alte Größen bereinigen ==

* Bildgrößen prüfen untersucht die in WordPress gespeicherten Kopien. Die Prüfung startet keine anderen Aufgaben.
* Unter Größen verwalten lassen sich ausgewählte WordPress-Größen für neue Uploads abschalten. Die Größe thumbnail bleibt geschützt. Eigene Bildbreiten werden proportional erzeugt. Nach Änderungen bitte die Größen erneut prüfen.
* Die Liste zeigt nur geeignete alte Kopien. Originale, aktive Größen, mehrdeutige Zuordnungen und erkannte Direktverweise bleiben geschützt. Verwendungen in externen Websites, Theme-Dateien oder dynamischen Ausgaben können unerkannt bleiben.
* Gewünschte Gruppen markieren und die Auswahl prüfen. Standardmäßig beträgt die Schutzfrist 30 Tage. Alternativ sind 7 oder 90 Tage möglich.
* Die Quarantäne hält die Dateien weiter auf dem Server. Nach Fristablauf kannst du freigegebene Sicherungen unter Quarantäne öffnen endgültig löschen. Die Freigabe erfolgt zeitabhängig, das Löschen nur auf Anforderung.
* Jetzt löschen benötigt eine zusätzliche Bestätigung und ist endgültig. Während der Prüfung und Verschiebung muss genügend freier Platz für eine vorübergehende Sicherung vorhanden sein.

== Weitere Werkzeuge ==

* Speicher analysieren zählt lokale Bilddateien, Größen und Sicherungen aus den aktuellen WordPress-Metadaten. Eine Datei mit mehreren Größenbezeichnungen wird einmal gezählt. Der Wert kann von der gesamten Verzeichnisgröße abweichen.
* Dubletten suchen vergleicht den Dateiinhalt. Für geeignete Bilder bis 4 Megapixel und 8 MiB wird mit GD zusätzlich ein visueller Vergleich durchgeführt. Ähnliche Motive und Bilder ohne erkennbaren Verweis sind Prüfvorschläge. Hier werden keine Originale gelöscht.
* Vorschauen prüfen findet u. a. fehlende Standardgrößen, eigene Bildbreiten und inkonsistente Bilddaten. Eine Reparatur ist nur bei eindeutiger Zuordnung möglich. Für die Erzeugung und Prüfung bestimmter Kopien wird GD benötigt.
* Bildlinks prüfen findet auffällige Verweise auf Uploads. Eindeutige Korrekturen von Bildadressen in Beiträgen werden bei der Ausgabe mit aktivem Plugin angewendet. Der gespeicherte Beitrag bleibt unverändert.
* WebP und AVIF zeigen vor der Umwandlung geeignete lokale JPEG- und PNG-Dateien an. Die Formate hängen vom Bildeditor des Servers ab. Die Voreinstellung für die Qualität beträgt 82.
* Zum Zuschneiden eines einzelnen Bildes unter Medien → Mediathek in der Listenansicht Bearbeiten und anschließend Zuschneiden & umwandeln öffnen.

== Daten, Laufzeit und Wiederherstellung ==

Die Prüfung läuft in kleinen Schritten. Bei geöffneter Seite ruft der Browser den nächsten Arbeitsschritt ab. Bei geschlossenem Tab setzt WP-Cron die Arbeit fort, sobald WordPress die geplanten Ereignisse ausführt. Bei deaktiviertem WP-Cron ist dafür ein externer Cron-Aufruf erforderlich. Der jeweilige Prüfbericht ist zeitlich begrenzt und wird beim nächsten Scan derselben Werkzeuggruppe ersetzt.

Unter Verlauf siehst du die Änderungen deines Benutzerkontos. Wenn du dasselbe Bild mehrfach geändert hast, beginne mit der neuesten Änderung. Eine Wiederherstellung kann blockiert werden, wenn Metadaten oder Dateien inzwischen verändert wurden.

Zuschnitt und Konvertierung behalten die Medien-ID und erzeugen zusätzliche Dateien. Ältere Dateien und ihre öffentlichen Adressen bleiben erhalten, auch nach einer Wiederherstellung. Diese Vorgänge dienen nicht zum Entfernen vertraulicher Inhalte. Die Bildgrößenanalyse umfasst keine vollständige Suche nach verwaisten Dateien auf dem Server. Nach Änderungen gegebenenfalls den Seiten- und CDN-Cache deiner Website leeren.

Das Plugin verwendet eigene Einstellungen mit dem Präfix sbm_ und den Unterordner smartbeaver-media im WordPress-Uploadverzeichnis. Diesen Ordner mit den aktiven Versionen und Sicherungen beim Umzug mitnehmen. Deaktivieren stoppt die geplanten Aufträge. Varianten, Daten und Sicherungen bleiben erhalten. Nur mit aktivem Plugin greifen die Ausgabefilter und Regeln für künftige Uploads.

== Changelog ==

= 1.0.1 =
Eigenes GitHub-Repository und signierte Plugin-Updates über WordPress.

= 1.0.0 =
Erste eigenständige Fassung mit eigener Medienseite, Größenverwaltung, Bereinigung, Prüfung, Reparatur, Konvertierung und Verlauf.

== Lizenz ==

Basierend auf Medienfunktionen von SmartBeaver 2.3.12. Veröffentlicht unter GPL-2.0-or-later. Der vollständige Lizenztext liegt in LICENSE.
