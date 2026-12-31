=== SmartBeaver Media ===
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.5
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Upload images as WebP, review old image sizes and manage your WordPress media library. SmartBeaver Media works on its own or alongside SmartBeaver.

== Getting started ==

1. Install the release ZIP via Plugins → Add Plugin → Upload Plugin. Activate SmartBeaver Media. Administrators need permission to upload and edit the relevant files.
2. Select SmartBeaver Media in the WordPress sidebar to manage existing images. Look for the beaver holding a photo strip. The Visual guide tab includes twelve examples. Use the separate Upload images entry with the turquoise arrow to add files.
3. English is the default, even on a German site. Choose German explicitly in Users → Profile → Language to use German. No site language settings are changed.

== Upload images ==

Select photos or a folder, or drop files into the upload area. Choose WebP height and quality before adding photos. Auto determines concurrency or you can select 1 to 3 uploads at a time. Pause stops the next file from starting. Keep the tab open until the queue finishes. Your browser and server determine folder support and file limits.

Only this uploader converts eligible JPEG and PNG files on arrival. Imagick converts supported RGB and CMYK profiles to sRGB. GD can retain compatible RGB profiles. If conversion is unsafe, the uploader keeps the original format. Additional previews may be skipped to protect color profiles. WebP, GIF and AVIF files pass through to WordPress when supported.

Keep the originals on your computer. After a successful conversion and verification, the new WebP replaces the uploaded server copy. This does not change existing library files or the standard WordPress upload form.

== Working with existing images ==

* Back up uploads and the database first. Scan image sizes lists eligible old copies. Active sizes, originals, ambiguous matches and detected direct links are protected. External links, dynamic uses and theme files can be missed. Manage sizes affects future uploads. The thumbnail size stays enabled.
* Select groups and review the total. Quarantine keeps files on disk for at least 7, 30 (default) or 90 days. After that, open quarantine and confirm Delete backups to free space. You can also restore copies. Delete now requires separate confirmation and is permanent. Allow space for temporary backups.
* Storage counts local files, sizes and backups in WordPress metadata once per file. This is not a full directory scan. Duplicate checks compare file contents. GD also compares similar images up to 4 megapixels and 8 MiB. Check suggestions for unused or similar photos manually.
* Check previews for missing sizes and inconsistent metadata. Some repairs require GD. Link corrections for unambiguous post image URLs apply when content is displayed with the plugin active. Saved posts remain unchanged.
* Convert existing JPEG or PNG files to WebP or AVIF where supported. The default quality for existing images is 82. For cropping, edit an image in the library list. With SmartBeaver active its own attachment editor remains in place. The two plugins keep separate settings, backups and history. Active SmartBeaver gallery sizes are also protected.
* Existing library scans work in batches and can continue through WP-Cron. If disabled, schedule an external cron trigger. Reports expire and a new scan replaces the previous report for that tool group. History is per user. Undo the latest change first. Modified files or metadata may block a restore.
* Editing and conversion of existing files keep the attachment ID and older public URLs. Old versions can remain accessible even after a restore. Clear site and CDN caches as needed. Keep the smartbeaver-media upload directory when migrating. Deactivation stops scheduled jobs and output filters but keeps data, versions and backups.

== Updates ==

From 1.0.1, the active plugin checks the latest stable release from herrMartin/smartbeaver-media during the usual WordPress update cycle. Use Plugins → Installed Plugins to update or enable automatic updates. To upgrade from 1.0.0, upload the release ZIP once and replace the existing version. Keep the smartbeaver-media folder name.

Updates require OpenSSL and outbound HTTPS to GitHub. WordPress downloads a signed manifest and checks the SHA-256 digest of the versioned ZIP. The updater does not send images, settings or the site URL to GitHub. GitHub sees the server IP address.

== Deutsch ==

SmartBeaver Media ist ein eigenständiges Werkzeug für die WordPress-Mediathek. Englisch ist voreingestellt. Wähle unter Benutzer → Profil → Sprache ausdrücklich Deutsch. Bei „Website-Standard“ bleibt das Plugin auch auf einer deutschen Website auf Englisch.

== Installation ==

1. In WordPress unter Plugins → Neues Plugin hinzufügen → Plugin hochladen die ZIP-Datei auswählen, installieren und aktivieren.
2. Öffne SmartBeaver Media in der WordPress-Seitenleiste. Du erkennst den Eintrag am Biber mit dem Fotostreifen. Neue Fotos fügst du über Bilder hochladen mit dem türkisfarbenen Pfeil hinzu. Für Änderungen brauchst du Administratorrechte sowie die jeweiligen Bearbeitungsrechte.
3. Im Reiter Bildanleitung findest du zwölf Beispiele. Sichere vor Änderungen die Datenbank und die Uploads.

SmartBeaver Media funktioniert ohne SmartBeaver. Beide Plugins dürfen gleichzeitig aktiv sein. Die Einstellungen, der Verlauf und die Quarantäne sind getrennt. Es werden keine früheren Sicherungen importiert. Bei aktivem SmartBeaver schützt Media zusätzlich die in dessen Galerien ausgewählten Bildgrößen. Auf der Bearbeitungsseite eines Bildes bleibt dann der vorhandene Editor von SmartBeaver sichtbar. Änderungen mit diesem Editor gehören zum bisherigen Plugin.

== Bilder hochladen ==

Öffne Bilder hochladen in der WordPress-Seitenleiste. Stelle Höhe und Qualität ein, bevor du Fotos oder Ordner ablegst. Wähle Auto oder ein bis drei parallele Uploads. Pause hält die nächsten Dateien an. Lass den Tab geöffnet, bis alle Uploads abgeschlossen sind. Ordnerauswahl und Dateigrenzen hängen vom Browser und vom Server ab.

Nur dieser Uploader wandelt geeignete JPEG- und PNG-Dateien direkt in WebP um. Imagick überführt unterstützte RGB- und CMYK-Profile in sRGB. GD kann kompatible RGB-Profile erhalten. Bei unsicherer Umwandlung bleibt das Ausgangsformat erhalten. Zum Schutz der Farben können zusätzliche Vorschauen entfallen. WebP, GIF und AVIF werden bei entsprechender WordPress-Unterstützung direkt übernommen.

Behalte die Originale auf deinem Computer. Nach erfolgreicher Umwandlung und Prüfung ersetzt WebP die neu hochgeladene Kopie auf dem Server. Vorhandene Bilder und das normale Upload-Formular von WordPress bleiben davon unberührt.

== Updates über WordPress ==

Ab 1.0.1 prüft das aktive Plugin im normalen WordPress-Updatezyklus die neueste stabile GitHub-Veröffentlichung von herrMartin/smartbeaver-media. Bei einer neueren Version erscheint unter Plugins → Installierte Plugins die Aktion Jetzt aktualisieren. Automatische Updates lassen sich dort optional aktivieren.

Für den Wechsel von 1.0.0 bitte einmal das neue ZIP über Plugin hochladen installieren und die vorhandene Version ersetzen. Das Plugin vorher nicht löschen. Verwende das Release-ZIP smartbeaver-media.zip und behalte den Ordnernamen smartbeaver-media bei.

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

= 1.0.5 =
* Check groups of old image sizes together. The final check still reads current references before a removal. Incomplete results block removal.
* Alte Bildgrößen werden gemeinsam geprüft. Vor dem Löschen prüft das Plugin die Verweise erneut. Bei unvollständiger Antwort bleibt die Datei erhalten.
* Run a dry check on your selection or a paused cleanup. The check leaves images and saved progress untouched.
* Mit dem Probelauf prüfst du eine Stichprobe deiner Auswahl oder der verbleibenden Kopien eines pausierten Auftrags. Bilder und Fortschritt bleiben unverändert.

= 1.0.4 =
* View pause and stop reasons, progress and recent events for each job. Old jobs without an event record are identified as such.
* Distinguish an interrupted connection from a confirmed job pause. Background scheduling, worker errors and skipped items now have separate messages.

= 1.0.3 =
SmartBeaver Media now has a top-level sidebar entry with the photo strip beaver. Upload images keeps its own menu item. Existing bookmarks still work.
SmartBeaver Media hat jetzt einen eigenen Hauptmenüpunkt mit dem Biber und seinem Fotostreifen. Bilder hochladen bleibt separat erreichbar. Bisherige Lesezeichen funktionieren weiter.

= 1.0.2 =
New Upload images menu, WebP conversion with ICC profile handling, photo strip mascot and bilingual visual guide. English is the default unless the profile explicitly selects German.
Neues Menü Bilder hochladen, WebP-Umwandlung mit ICC-Profilen, Biber mit Fotostreifen und zweisprachige Bildanleitung. Deutsch bei ausdrücklicher Auswahl im Profil, sonst Englisch.

= 1.0.1 =
Independent GitHub repository and signed WordPress updates.
Eigenes GitHub-Repository und signierte Plugin-Updates über WordPress.

= 1.0.0 =
First standalone media tools, including cleanup, repair, conversion and history.
Erste eigenständige Fassung mit eigener Medienseite, Größenverwaltung, Bereinigung, Prüfung, Reparatur, Konvertierung und Verlauf.

== License / Lizenz ==

Based on SmartBeaver 2.3.12. GPL-2.0-or-later. See LICENSE.
Basierend auf Medienfunktionen von SmartBeaver 2.3.12. Veröffentlicht unter GPL-2.0-or-later. Der vollständige Lizenztext liegt in LICENSE.

ICC profile / Farbprofil (CC0) — sRGB-v2-magic.icc, saucecontrol, https://github.com/saucecontrol/Compact-ICC-Profiles
Sample photographs / Beispielfotos (CC0) — Twenty Twenty-Five, https://github.com/WordPress/twentytwentyfive/tree/trunk/assets/images
