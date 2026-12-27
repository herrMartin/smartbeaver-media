<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;
$gd=function_exists('imagewebp');
$limit=wp_max_upload_size();
?>
<div id="sbm-app" class="wrap sbm-import" lang="<?= esc_attr(sbm_lang()) ?>" data-uploader
   data-nonce="<?= esc_attr(wp_create_nonce('sbm_upload')) ?>" data-limit="<?= (int)$limit ?>"
   data-auto="<?= (int)sb_import_parallelism() ?>" data-post="<?= esc_url(admin_url('post.php')) ?>">
  <header class="sbm-heading">
    <img class="sbm-mark" alt="" width="55" height="55" src="<?= esc_url(sb_asset_url('upload.webp')) ?>">
    <h1><?= $t('Bilder hochladen','Upload images') ?></h1>
    <a class="sbm-library sbm-back" href="<?= esc_url(admin_url('upload.php?page=smartbeaver-media')) ?>">SmartBeaver Media</a>
    <a class="sbm-library" href="<?= esc_url(admin_url('upload.php?mode=list')) ?>"><?= $t('Mediathek öffnen','Open library') ?></a>
  </header>
  <hr class="wp-header-end">
  <noscript><?= $t('Für den Upload bitte JavaScript aktivieren.','Please enable JavaScript to upload images.') ?></noscript>
  <section class="sbm-drop" data-drop>
    <img width="200" height="200" src="<?= esc_url(sb_asset_url('upload.webp')) ?>" alt="">
    <div>
      <h2><?= $t('Fotos hier ablegen','Drop photos here') ?></h2>
      <?php if($imagick||$gd): ?>
      <p><?= $t('Geeignete JPEG- und PNG-Dateien landen direkt als WebP in der Mediathek. Behalte deine Originale auf dem Computer.','Eligible JPEG and PNG files go straight to the library as WebP. Keep your originals on your computer.') ?></p>
      <?php else: ?>
      <p><?= $t('Der Server kann keine WebP-Dateien erzeugen. Deine Bilder bleiben im ursprünglichen Format.','This server cannot create WebP files. Images will retain their original format.') ?></p>
      <?php endif; ?>
      <div class="sbm-actions">
        <input hidden data-files type="file" multiple accept="image/jpeg,image/png,image/webp,image/gif,image/avif">
        <input hidden data-folder type="file" webkitdirectory multiple>
        <button type="button" class="sbm-btn sbm-main" data-choose><span class="dashicons dashicons-upload" aria-hidden="true"></span><?= $t('Fotos hochladen','Upload photos') ?></button>
        <button type="button" hidden class="sbm-btn" data-directory><span class="dashicons dashicons-category" aria-hidden="true"></span><?= $t('Ordner hochladen','Upload folder') ?></button>
      </div>
      <small>JPEG · PNG · WebP · GIF · AVIF &nbsp; / &nbsp; <?= esc_html(size_format($limit,0)).' '.$t('pro Datei','per file') ?></small>
    </div>
  </section>
  <section class="sbm-panel sbm-config">
    <div class="sbm-row">
      <h2><?= $t('Bildgröße, Qualität & Upload','Image size, quality & uploads') ?></h2>
      <span class="sbm-support"><?= $imagick?'Imagick · WebP':($gd?'GD · WebP':$t('Ohne WebP','No WebP')) ?></span>
    </div>
    <fieldset data-options>
      <label><?= $t('Maximale WebP-Höhe','Maximum WebP height') ?>
        <select name="height" <?php disabled(!$imagick&&!$gd); ?>>
        <?php foreach(SBM_HEIGHTS as $n): ?><option value="<?= (int)$n ?>" <?php selected($n,2880); ?>><?= (int)$n ?> px</option><?php endforeach; ?>
        </select>
      </label>
      <label><?= $t('WebP-Qualität','WebP quality') ?>
        <select name="quality" <?php disabled(!$imagick&&!$gd); ?>>
        <?php foreach(SBM_QUALITIES as $n): ?><option value="<?= (int)$n ?>" <?php selected($n,80); ?>><?= (int)$n ?></option><?php endforeach; ?>
        </select>
      </label>
      <label><?= $t('Komprimierung (Imagick)','Compression (Imagick)') ?>
        <select name="effort" <?php disabled(!$imagick); ?>>
          <option value="0"><?= $t('Schnell','Fast') ?></option>
          <option value="3" selected><?= $t('Ausgewogen','Balanced') ?></option>
          <option value="6"><?= $t('Gründlich','Thorough') ?></option>
        </select>
      </label>
      <label><?= $t('Parallele Uploads','Parallel uploads') ?>
        <select name="parallel">
          <option value="auto">Auto</option>
          <option value="1">1</option><option value="2">2</option><option value="3">3</option>
        </select>
      </label>
    </fieldset>
    <details>
      <summary><?= $t('Farbprofile und Originaldateien','Color profiles and original files') ?></summary>
      <p><?= $t('Imagick wandelt unterstützte RGB- und CMYK-Profile nach sRGB um. GD übernimmt kompatible RGB-Profile unverändert in die WebP-Datei. Lässt sich eine Datei nicht sicher umwandeln, bleibt das Quellformat erhalten.','Imagick converts supported RGB and CMYK profiles to sRGB. GD preserves compatible RGB profiles in the WebP file. If conversion is unsafe, the original format is kept.') ?></p>
      <p><?= $t('Nach erfolgreicher Umwandlung ersetzt WebP die hochgeladene Kopie auf dem Server. Bei geschützten Farbprofilen oder fehlgeschlagener Umwandlung können zusätzliche Vorschaubilder entfallen.','After successful conversion WebP replaces the uploaded copy on the server. Additional previews may be skipped to protect color profiles or when conversion fails.') ?></p>
    </details>
  </section>
  <p data-warning role="alert"></p>
  <section class="sbm-panel sbm-queue" hidden data-queue>
    <div class="sbm-row">
      <h2 data-progress role="status" aria-live="polite"></h2>
      <div class="sbm-actions">
        <button type="button" class="sbm-btn" data-pause><?= $t('Pause','Pause') ?></button>
        <button type="button" class="sbm-btn" data-stop><?= $t('Warteschlange stoppen','Stop queue') ?></button>
        <button type="button" class="sbm-btn" data-clear hidden><?= $t('Liste leeren','Clear list') ?></button>
      </div>
    </div>
    <progress max="1" value="0" aria-label="<?= $t('Gesamtfortschritt','Total progress') ?>"></progress>
    <p data-summary></p>
    <div data-entries></div>
  </section>
</div>
