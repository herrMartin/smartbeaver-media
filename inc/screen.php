<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;
?>
<div class="wrap" id="sbm-app" lang="<?= esc_attr(sbm_lang()) ?>"
     data-nonce="<?= esc_attr(wp_create_nonce('sbm_job')) ?>"
     data-post="<?= esc_url(admin_url('post.php')) ?>"
     data-stage="<?= esc_attr($previous['stage']) ?>"
     data-clean-active="<?= (int)sb_cleanup_active($cleanup) ?>">
    <header class="sbm-heading">
        <svg class="sbm-mark" viewBox="0 0 42 42" aria-hidden="true">
            <rect width="42" height="42" rx="11" fill="#11594e"/>
            <rect x="10" y="12" width="21" height="16" rx="3" transform="rotate(-13 20 20)" fill="#bcead3"/>
            <rect x="12" y="14" width="22" height="17" rx="3" stroke="#11594e" stroke-width="1.5" fill="#fffdf3"/>
            <path d="M14 27l5.5-6 4 4 3-3 5.5 5.5V29H14z" fill="#217365"/>
            <circle cx="27" cy="19" r="2" fill="#e89c48"/>
        </svg>
        <h1>SmartBeaver Media</h1>
        <span class="sbm-version"><?= esc_html(VERSION) ?></span>
        <a class="sbm-library" href="<?= esc_url(admin_url('upload.php?mode=list')) ?>"><span class="dashicons dashicons-format-image" aria-hidden="true"></span><?= $t('Mediathek öffnen','Open library') ?></a>
    </header>
    <hr class="wp-header-end">
    <nav aria-label="SmartBeaver Media" class="sbm-nav">
        <?php foreach(['home'=>sb_i('Übersicht','Overview'),'cleanup'=>sb_i('Alte Bildgrößen','Old image sizes'),'sizes'=>sb_i('Größen verwalten','Manage sizes'),'history'=>sb_i('Verlauf','History')] as $value=>$label): ?>
        <button type="button" data-tab="<?= esc_attr($value) ?>" <?= $value==='home'?'aria-current="page"':'' ?>><?= esc_html($label) ?></button>
        <?php endforeach; ?>
    </nav>
    <noscript><p><?= $t('Bitte JavaScript aktivieren.','Please enable JavaScript.') ?></p></noscript>
    <div data-notice role="status" aria-live="polite"></div>
    <div data-running hidden></div>
    <div data-view="home">
        <div class="sbm-hero">
            <svg viewBox="0 0 420 224" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <defs><linearGradient id="sbm-sky" x1="0" x2="1" y1="0" y2="1"><stop stop-color="#b2e3ca"/><stop offset="1" stop-color="#66b09b"/></linearGradient></defs>
                <path d="M48 224L242 46l191 174v12z" fill="#1e665b"/>
                <path d="M168 224L348 26l110 128v70z" fill="#287665"/>
                <g transform="rotate(-12 224 105)"><rect x="116" y="21" width="181" height="145" rx="11" fill="#9ecfba"/><rect x="125" y="30" width="163" height="119" rx="5" fill="#579f90"/></g>
                <g transform="rotate(8 266 118)">
                    <rect x="159" y="37" width="194" height="154" rx="11" fill="#103f37" opacity=".28" transform="translate(-5 8)"/>
                    <rect x="159" y="37" width="194" height="154" rx="11" fill="#fbf8e9"/>
                    <rect x="169" y="47" width="174" height="123" rx="5" fill="url(#sbm-sky)"/>
                    <circle cx="296" cy="85" r="21" fill="#ffe5a0"/>
                    <path d="M169 131L213 81l59 52 24-19 47 28v28H169z" fill="#448678"/>
                    <path d="M169 149l45-32 48 27 50-42 31 18v50H169z" fill="#205e54"/>
                    <path d="M169 145l31-8 76 25 67-22v30H169z" fill="#123f39"/>
                </g>
            </svg>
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
                <h2><span class="dashicons dashicons-<?= esc_attr($icon) ?>" aria-hidden="true"></span><?= esc_html($title) ?></h2>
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
