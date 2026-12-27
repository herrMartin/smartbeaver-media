![SmartBeaver Media · Your images in WordPress](docs/intro-en.webp)

**English** · [Deutsch](README.de.md) · [**Download plugin**](https://github.com/herrMartin/smartbeaver-media/releases/latest/download/smartbeaver-media.zip) · [Graphics kit](https://github.com/herrMartin/smartbeaver-media/releases/latest/download/smartbeaver-media-graphics.zip) · [Releases](https://github.com/herrMartin/smartbeaver-media/releases)

# SmartBeaver Media

Upload photos as WebP and see how much space old image sizes take up before removing them. SmartBeaver Media works on its own or alongside [SmartBeaver](https://github.com/herrMartin/smartbeaver).

## Upload images

Select the **beaver with the turquoise arrow** in the WordPress sidebar. Set the height and quality, then drop in photos or a folder. Leave the tab open until the queue finishes. **Pause** holds the next files while active uploads finish.

![WordPress sidebar with Upload images and the photo drop area](docs/sidebar-en.webp)

**Keep the originals on your computer.** Only this uploader converts eligible JPEG and PNG files to WebP as they arrive. Once verified, WebP replaces the uploaded copy on the server. Existing images and the standard WordPress upload form are unaffected.

Imagick converts supported RGB and CMYK profiles to sRGB. GD preserves compatible RGB profiles. If conversion is unsafe, the uploader keeps the original format. Additional thumbnails may be skipped in that case or to preserve a retained profile.

<details>
<summary>See an example · Evening Breeze from 392 KiB to 96 KiB</summary>

In a local test, a 401,758-byte JPEG became a 97,950-byte WebP. Results vary with the photo and settings.

![Results showing file sizes and color profiles](docs/results-en.webp)

</details>

## Clean up old image sizes

In the WordPress sidebar, select **SmartBeaver Media** beside the beaver holding a photo strip. Click **Scan image sizes** and select the groups you no longer use. Back up your database and uploads first. The scan can miss external links, theme files and dynamic output.

![Scan copies, quarantine them and manually delete released backups](docs/cleanup-en.webp)

Quarantine uses storage until you confirm deletion. Copies are protected for 30 days by default. You can restore them or manually delete them once released. **Delete now** skips quarantine and requires separate confirmation.

## Visual guide

The photo strip beaver marks the overview. The beaver with the magnifying glass helps you compare duplicate photos. Open any view below or choose the **Visual guide** tab in the plugin.

![Overview with six library tools and the photo strip mascot](assets/guide/en-home.webp)

| Set up | Review | Edit |
|---|---|---|
| [Overview](assets/guide/en-home.webp) | [Storage](assets/guide/en-storage.webp) | [Check previews](assets/guide/en-repair.webp) |
| [Upload and color profiles](assets/guide/en-upload.webp) | [Select old copies](assets/guide/en-cleanup.webp) | [WebP and AVIF](assets/guide/en-convert.webp) |
| [Manage sizes](assets/guide/en-sizes.webp) | [Duplicate images](assets/guide/en-duplicates.webp) | [Crop a photo](assets/guide/en-editor.webp) |
| [Open quarantine](assets/guide/en-vault.webp) | [Check links](assets/guide/en-links.webp) | [History](assets/guide/en-history.webp) |

Screens show a WordPress test library with sample photos. Upload limits, menu order and formats depend on your site. Large scans can continue through WP-Cron. When you crop or convert existing images, previous files and their public URLs are retained.

## Installation and updates

1. Install the plugin ZIP under **Plugins → Add Plugin → Upload Plugin**, then activate it.
2. The interface defaults to English. Choose **German** explicitly under **Users → Profile → Language** to switch. Site Default keeps the interface in English.
3. Starting with 1.0.1, signed updates appear under **Plugins → Installed Plugins**. For 1.0.0, replace it once using the plugin ZIP. Keep the `smartbeaver-media` folder name.

Requires WordPress 7.1+, PHP 8.0+, local media, administrator privileges and upload permission. Image features depend on Imagick and GD support. Updates require OpenSSL and outbound HTTPS to GitHub. No GitHub account is needed.

<details>
<summary>Build a release</summary>

Update the plugin header, version constant, stable tag and changelog. On Windows with PowerShell 7.2 or newer run `./tools/build.ps1 -SigningKeyPath $keyPath` with the protected publisher key outside this repository. Omit the key to build an unsigned test ZIP. Check `dist/X.Y.Z`. Publish the versioned ZIP, identical `smartbeaver-media.zip`, signed `smartbeaver-media-manifest.json` and separate `smartbeaver-media-graphics.zip` under `vX.Y.Z`. Verify downloads through the latest release.

</details>

[Manual and changelog](readme.txt) · [Credits](docs/CREDITS.md) · [GPL-2.0-or-later](LICENSE)
