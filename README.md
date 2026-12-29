# FolderDesign

[Deutsche Fassung](README.de.md)

Colors, symbols and shapes for the folders in the Nextcloud Files app. For Nextcloud 33 to 35 with PHP 8.2 or newer. The technical ID of the app is `folderdesign`.

![Color and symbol of a folder in the Files app](docs/screenshots/details.png)

## Features

- **Kinds of folders:** administrators choose a color and a symbol for personal folders, favorites, shares, group folders and external storage, and for every single group folder.
- **Folders of apps:** folders in which apps such as Talk, Notes, Photos, Deck or Calendar store files automatically show the icon of that app. Other apps, including your own, are recognized when a folder at the top level has the name of the app. This can be switched off.
- **Single folders:** users choose a color and a symbol under "Symbol and color" in the menu of a folder, on request with its subfolders. Everyone with access to the folder sees them. Administrators see all of these folders in the settings, can reset them there, and can reserve the choice for administrators.
- **Shapes:** nine folder shapes, ten other shapes, or just the symbol.
- **Size:** icons from 16 to 40 pixels in the list view.

The colors appear in the web interface, also on public share pages, but not in the desktop and mobile apps.

## Installation

Install the app from the app store of your Nextcloud, or unpack a release into the `apps/` (or `custom_apps/`) folder so that `apps/folderdesign/appinfo/info.xml` exists, and enable it:

    sudo -u www-data php occ app:enable folderdesign

The settings are under **Administration settings → Theming → FolderDesign**. Apart from the folders of apps, nothing changes until you choose a color or a symbol.

## Development

There is no build step. `lib/Service/AppFolderService.php` lists the apps whose folders are recognized, `js/files.js` colors the file list, `js/sidebar.js` adds the tab in the details, `js/admin.js` drives the settings and `js/icons.js` holds the symbols. `./make-release.sh` packs the committed state for the app store.

## License

AGPL-3.0-or-later. Most symbols are [Material Design Icons](https://pictogrammers.com) under the [Apache License 2.0](LICENSES/Apache-2.0.txt); the others were drawn for this app.
