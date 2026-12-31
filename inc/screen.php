<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;
?>
<div class="wrap" id="sbm-app" lang="<?= esc_attr(sbm_lang()) ?>"
     data-nonce="<?= esc_attr(wp_create_nonce('sbm_job')) ?>"
     data-inspector="<?= esc_url(sb_asset_url('inspector.webp')) ?>"
     data-post="<?= esc_url(admin_url('post.php')) ?>"
     data-stage="<?= esc_attr($previous['stage']) ?>"
     data-clean-result="<?= esc_attr($cleanup['stage']==='stopped'?'stopped':'') ?>"
     data-clean-active="<?= (int)sb_cleanup_active($cleanup) ?>">
    <header class="sbm-heading">
        <img class="sbm-mark" width="56" height="56" alt="" src="<?= esc_url(sb_asset_url('icon-128x128.png')) ?>">
        <h1>SmartBeaver Media</h1>
        <span class="sbm-version"><?= esc_html(VERSION) ?></span>
        <a class="sbm-btn sbm-main sbm-go-upload" href="<?= esc_url(admin_url('admin.php?page=smartbeaver-upload')) ?>"><span class="dashicons dashicons-upload" aria-hidden="true"></span><?= $t('Bilder hochladen','Upload images') ?></a>
        <a class="sbm-library" href="<?= esc_url(admin_url('upload.php?mode=list')) ?>"><span class="dashicons dashicons-format-image" aria-hidden="true"></span><?= $t('Mediathek öffnen','Open library') ?></a>
    </header>
    <hr class="wp-header-end">
    <nav aria-label="SmartBeaver Media" class="sbm-nav">
        <?php foreach(['home'=>sb_i('Übersicht','Overview'),'cleanup'=>sb_i('Alte Bildgrößen','Old image sizes'),'sizes'=>sb_i('Größen verwalten','Manage sizes'),'history'=>sb_i('Verlauf','History'),'guide'=>sb_i('Bildanleitung','Visual guide')] as $value=>$label): ?>
        <button type="button" data-tab="<?= esc_attr($value) ?>" <?= $value==='home'?'aria-current="page"':'' ?>><?= esc_html($label) ?></button>
        <?php endforeach; ?>
    </nav>
    <noscript><p><?= $t('Bitte JavaScript aktivieren.','Please enable JavaScript.') ?></p></noscript>
    <div data-notice role="status" aria-live="polite"></div>
    <div data-running hidden></div>
    <div data-view="home">
        <div class="sbm-hero">
            <img class="sbm-hero-image" src="<?= esc_url(sb_asset_url('photostrip.webp')) ?>" alt="" width="256" height="256">
            <div>
                <h2><?= $t('Alte Bildgrößen aufräumen','Clean up old image sizes') ?></h2>
                <p><?= $t('Finde überflüssige Kopien und sieh vor dem Löschen, wie viel Platz frei werden kann. Die Originale bleiben erhalten.','Find redundant copies and see how much space you could free before deleting. Your originals are kept.') ?></p>
                <div class="sbm-actions">
                    <button class="sbm-btn sbm-white" data-open-clean="scan" type="button"><?= $t('Bildgrößen prüfen','Scan image sizes') ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></button>
                    <button class="sbm-btn sbm-light" data-open-clean="vault" type="button"><?= $t('Quarantäne öffnen','Open quarantine') ?></button>
                </div>
            </div>
        </div>
        <div class="sbm-tools">
        <?php foreach($tasks as $task=>[$icon,$title,$text,$button]): ?>
            <section class="sbm-tool">
                <h2><?php sbm_symbol($task); ?><?= esc_html($title) ?></h2>
                <p><?= esc_html($text) ?></p>
                <div class="sbm-actions">
                <?php if($button): ?>
                    <button class="sbm-btn" type="button" data-task="<?= esc_attr($task) ?>"><?= esc_html($button) ?></button>
                <?php else:
                    foreach(['webp'=>'WebP','avif'=>'AVIF'] as $type=>$name): ?>
                    <button class="sbm-btn" type="button" data-task="<?= esc_attr($type) ?>" <?php disabled(!in_array($type,$formats,true)); ?>><?= esc_html($name) ?></button>
                <?php endforeach;
                    if(array_diff(['webp','avif'],$formats)): ?><small><?= $t('Inaktive Formate werden vom Server nicht unterstützt.','Inactive formats are unsupported by the server.') ?></small><?php endif;
                endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
        </div>
        <p class="sbm-foot"><span class="dashicons dashicons-image-crop" aria-hidden="true"></span> <?= $t('Ein einzelnes Bild zuschneiden oder umwandeln? Öffne in der Mediathek beim Bild „Bearbeiten“.','To crop or convert one image, choose Edit in the media library.') ?></p>
    </div>
    <?php sb_cleanup_panel(); ?>
    <section class="sbm-panel" data-view="report" hidden>
        <div class="sbm-row"><h2 data-heading tabindex="-1"></h2><button class="sbm-btn" type="button" data-back><?= $t('Zur Übersicht','Back to overview') ?></button></div>
        <div data-result></div>
    </section>
    <section class="sbm-panel" data-view="sizes" hidden>
        <h2><?= $t('Bildgrößen für neue Uploads','Image sizes for future uploads') ?></h2>
        <p><?= $t('Aktiviere die Größen, die WordPress künftig erzeugen soll. Bestehende Dateien bleiben unverändert.','Enable the sizes WordPress should generate. Existing files are unchanged.') ?></p>
        <form data-settings>
            <fieldset>
                <legend><?= $t('WordPress-Größen','WordPress sizes') ?></legend>
                <?php foreach(SWITCHABLE as $key):
                    if(!isset($sizes[$key]))continue; ?>
                    <label class="sbm-choice">
                        <input type="checkbox" name="size" value="<?= esc_attr($key) ?>" <?php checked(!in_array($key,$config['disabled'],true)); ?>>
                        <?= esc_html(['medium'=>sb_i('Mittel','Medium'),'medium_large'=>sb_i('Mittelgroß','Medium large'),'large'=>sb_i('Groß','Large')][$key]??$key) ?>
                        <small><?= esc_html(implode(' × ',array_filter([(int)$sizes[$key]['width'],(int)$sizes[$key]['height']]))).' px' ?></small>
                    </label>
                <?php endforeach; ?>
            </fieldset>
            <label for="sbm-widths"><?= $t('Eigene Bildbreiten in Pixeln','Custom image widths in pixels') ?></label>
            <input id="sbm-widths" type="text" value="<?= esc_attr(implode(', ',$config['custom'])) ?>" placeholder="480, 960, 1280" aria-describedby="sbm-width-help">
            <small id="sbm-width-help"><?= $t('Bis zu zwölf Breiten von 64 bis 4096, durch Kommas getrennt. Das Seitenverhältnis bleibt erhalten.','Up to twelve widths from 64 to 4096, separated by commas. The aspect ratio is preserved.') ?></small>
            <button type="submit" class="sbm-btn sbm-main"><?= $t('Größen speichern','Save sizes') ?></button>
        </form>
    </section>
    <section class="sbm-panel" data-view="history" hidden>
        <h2><?= $t('Deine Änderungen','Your changes') ?></h2>
        <p><?= $t('Beginne bei mehreren Änderungen am selben Bild mit der neuesten. Frühere Bildversionen bleiben als Dateien erhalten.','Undo the latest change to an image first. Earlier image versions are retained on disk.') ?></p>
        <div data-history></div>
    </section>
    <section class="sbm-panel" data-view="guide" hidden>
        <h2><?= $t('Bildanleitung','Visual guide') ?></h2>
        <p><?= $t('Die Bilder zeigen eine Beispielmediathek. Klicke auf eine Ansicht, um sie zu vergrößern.','The images show a sample media library. Select any view to enlarge it.') ?></p>
        <?php sbm_guide(); ?>
    </section>
    <dialog aria-labelledby="sbm-confirm-title" class="sbm-confirm">
        <form method="dialog">
            <h2 id="sbm-confirm-title"></h2>
            <p data-confirm-text></p>
            <div class="sbm-actions">
                <button class="sbm-btn" value="cancel" autofocus><?= $t('Abbrechen','Cancel') ?></button>
                <button class="sbm-btn sbm-main" value="ok"></button>
            </div>
        </form>
    </dialog>
</div>
