<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

// Static inline artwork. No third-party icon font or request.
function sbm_symbol($tool){
    $icons=[
        'storage'=>'<ellipse cx="20" cy="10" rx="14" ry="5.6" fill="#9de4d5"/><path d="M6 10v19c0 8 28 8 28 0V10c0 7.6-28 7.6-28 0Z" fill="#e1f8f2"/><path d="M6 19c0 8 28 8 28 0"/><path d="M12 19v.3m0 9v.3" stroke="#106054" stroke-width="3"/><circle cx="30" cy="29" r="7" fill="#ffb965"/><path d="M30 22v7h7"/>',
        'duplicates'=>'<rect x="4" y="6" width="25" height="27" rx="3.5" transform="rotate(-10 16 19)" fill="#9de4d5"/><rect x="12" y="9" width="24" height="26" rx="3" fill="#fffdf3"/><path d="m15.4 27 6-7 4 4 3-3.5 4.2 5V29H15.4Z" fill="#6ec7b7"/><circle cx="28" cy="16" r="2.8" fill="#ffb965"/>',
        'unused'=>'<rect x="3" y="7" width="28" height="24" rx="4" fill="#e1f8f2"/><path d="m4 26 9-10 6 6 5-5 7 8v3l-2 3H6Z" fill="#8bdacc"/><circle cx="23" cy="13" r="2.4" fill="#ffb965"/><circle cx="29" cy="28" r="8" fill="#ffca81"/><path d="M27 25c0-3 5-3 5 0 0 2-3 2-3 4m0 3v.2"/>',
        'repair'=>'<rect x="4" y="9" width="27" height="24" rx="3" fill="#e1f8f2"/><path d="m5 28 8-10 6 7 4-4 7 6v3l-3 3H7Z" fill="#8bdacc"/><path d="m29 3 2.8 7.2L38 13l-6.2 2.5L29 23l-2.7-7.5L20 13l6.3-2.8Z" fill="#ffbd6d"/><path d="M11 5v8M7 9h8"/>',
        'links'=>'<g transform="rotate(-42 20 20)"><rect x="1" y="13" width="17" height="14" rx="6" fill="#9de4d5"/><rect x="22" y="13" width="17" height="14" rx="6" fill="#ffe2a6"/><path d="M11 20h18" stroke-width="2.8"/></g><path d="M7 11 4 9m9-2-1-4m17 30 1 4m3-10 4 1"/>',
        'convert'=>'<rect x="9" y="10" width="22" height="20" rx="3" fill="#e1f8f2"/><circle cx="24" cy="16" r="2.7" fill="#ffbd6d"/><path d="m10 26 7-8 5 6 3-3 5 5v2l-2 2H12Z" fill="#8bdacc"/><path d="M4 20a16 16 0 0 1 27-12m0-5v5h-6m11 12A16 16 0 0 1 9 32m0 5v-5h6"/>'
    ];
    echo '<svg class="sbm-symbol" viewBox="0 0 40 40" width="38" height="38" fill="none" stroke="#124e44" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($icons[$tool]??'').'</svg>';
}

function sbm_steps(){
    return [
        'home'=>[sb_i('Die passende Prüfung starten','Start the right check'),sb_i('Wähle in der Seitenleiste SmartBeaver Media mit dem Fotostreifen-Biber. Jeder Button startet nur die gewählte Aufgabe. Die Prüfung verändert keine Bilddateien.','In the sidebar, select SmartBeaver Media beside the beaver holding a photo strip. Each button runs just the selected check. Scans leave image files untouched.')],
        'upload'=>[sb_i('Fotos direkt als WebP hochladen','Upload photos as WebP'),sb_i('Öffne Bilder hochladen in der Seitenleiste. Wähle Höhe und Qualität vor dem Ablegen der Dateien. WebP ersetzt die hochgeladene Kopie bei erfolgreicher Umwandlung. Behalte die Originale auf deinem Computer.','Open Upload images in the sidebar. Set the height and quality before dropping files. Successful conversion replaces the uploaded copy with WebP. Keep your originals on your computer.')],
        'sizes'=>[sb_i('Neue Bildgrößen festlegen','Set sizes for future uploads'),sb_i('Unter Größen verwalten bestimmst du, welche Kopien künftig entstehen. Trenne eigene Breiten mit Kommas. Bestehende Dateien bleiben erhalten.','Under Manage sizes, choose which copies to generate in future. Separate custom widths with commas. Existing files are kept.')],
        'cleanup'=>[sb_i('Alte Kopien auswählen','Choose old copies'),sb_i('Klicke auf Bildgrößen prüfen. Markiere nur Gruppen, die du nicht mehr nutzt. Die Summe zeigt den Platz, der nach dem Löschen frei würde. Prüfe auch Theme und externe Verlinkungen.','Click Scan image sizes. Select only groups you no longer need. The total shows how much space deletion would free. Also check your theme and external links.')],
        'vault'=>[sb_i('Quarantäne und Wiederherstellung','Quarantine and restore'),sb_i('Öffne die Quarantäne, um Kopien zurückzuholen. Die Schutzfrist beträgt 7, 30 oder 90 Tage. Danach kannst du Sicherungen manuell löschen. Erst das gibt Speicher frei.','Open quarantine to restore copies. After 7, 30 or 90 days you can manually delete released backups. Only deletion frees disk space.')],
        'storage'=>[sb_i('Speicherverbrauch verstehen','Understand storage usage'),sb_i('Vergleiche die aktuellen Bilddateien mit dem Anteil der Vorschauen. Auch wenn eine Datei mehrere Namen für Bildgrößen hat, wird sie nur einmal gezählt.','Compare active image files with the space used by previews. A file shared by multiple size names counts only once.')],
        'duplicates'=>[sb_i('Doppelte Bilder vergleichen','Compare duplicate images'),sb_i('Identisch bedeutet gleicher Dateiinhalt. Ähnliche Motive sind Vorschläge. Öffne die Dateinamen und prüfe die Verwendung vor dem Aufräumen.','Identical means the files have the same content. Similar images are suggestions. Open the file links and check usage before cleaning up.')],
        'repair'=>[sb_i('Vorschauen ergänzen','Restore missing previews'),sb_i('Wähle die Bilder aus, deren fehlende Größen oder Bilddaten du reparieren möchtest. Bestätige erst nach der Prüfung.','Select the images with missing sizes or incorrect metadata. Review the proposed changes before confirming.')],
        'links'=>[sb_i('Bildlinks kontrollieren','Review image links'),sb_i('Prüfe die alte und die neue Adresse. Eindeutige Korrekturen greifen bei der Ausgabe mit aktivem Plugin. Die gespeicherten Beiträge bleiben erhalten.','Check both the old and new addresses. The active plugin applies unambiguous corrections on display. Stored posts stay intact.')],
        'convert'=>[sb_i('Vorhandene Bilder umwandeln','Convert existing images'),sb_i('Wähle WebP oder AVIF, dann die Bilder und die Qualität. Anders als beim Direktupload bleiben bisherige Dateien als frühere Versionen erhalten und belegen Platz.','Select WebP or AVIF, then the images and quality. Converting existing images retains the previous files for recovery, using extra space.')],
        'editor'=>[sb_i('Ein einzelnes Foto zuschneiden','Crop a single photo'),sb_i('Öffne in der Mediathek Bearbeiten und anschließend Zuschneiden & umwandeln. Wähle das Seitenverhältnis und verschiebe den Rahmen auf das Motiv.','In the library choose Edit, then Crop & convert. Pick an aspect ratio and move the frame over your subject.')],
        'history'=>[sb_i('Änderungen rückgängig machen','Undo changes'),sb_i('Öffne den Verlauf und beginne beim betroffenen Bild mit seiner neuesten Änderung. Endgültig gelöschte Kopien lassen sich nicht zurückholen.','Open History and undo the latest change to the image first. Permanently deleted copies cannot be recovered.')]
    ];
}

function sbm_guide($details=false){
    $i=0;
    $lang=sbm_lang();
    if(!$details)echo '<div class="sbm-guide-grid">';
    foreach(sbm_steps() as $key=>[$title,$hint]){
        $src=esc_url(sb_asset_url("guide/$lang-$key.webp"));
        $i++;
        if(!$details)echo '<article>';
        echo '<h3>'.esc_html($i.'. '.$title).'</h3><p>'.esc_html($hint).'</p>';
        echo '<a href="'.$src.'" target="_blank" rel="noopener noreferrer"><img src="'.$src.'" alt="'.esc_attr($title).'" loading="lazy" decoding="async" style="width:100%;height:auto"></a>';
        if(!$details)echo '</article>';
    }
    if(!$details)echo '</div>';
}
