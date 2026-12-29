# Changelog

All notable changes to this app are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this app uses [Semantic Versioning](https://semver.org/).

## 2.4.0 - 2026-12-29

### Added
- The administration settings list all folders that have a color or symbol of their own. Administrators can reset each of them, even without access to the folder. Names of folders that are not shared stay hidden.
- Option that allows only administrators to set the color and symbol of single folders. It is off by default.

## 2.3.0 - 2026-12-28

First release in the Nextcloud app store. The earlier versions listed below were not published there.

### Main features
- Color and symbol for each kind of folder: personal folders, favorites, shares, group folders and external storage
- Color and symbol for single group folders and, set by users in the Files app, for single folders
- Folders of other apps, such as Talk, Notes, Photos, Deck or Calendar, show the icon of their app
- Ready-made color styles and symbol series, 19 shapes and a "symbol only" mode
- Adjustable icon size in the list view

### Changed
- The symbol lists in the administration settings show each symbol next to its name and can be searched.

## 2.2.0 - 2026-12-28

### Added
- Apps that FolderDesign does not know, for example ones written for your own Nextcloud, are recognized by name: a folder at the top level that is named like the app in the navigation shows the icon of the app.

### Changed
- A group folder with a symbol of its own in the administration settings keeps it, even if an app uses that folder.

## 2.1.1 - 2026-12-28

### Fixed
- The earlier app "foldercolor" is disabled on installation and update. While both apps were enabled, the settings appeared twice.

## 2.1.0 - 2026-12-28

### Added
- Folders in which other apps store files, such as Talk, Notes, Photos, Deck or Calendar, show the icon of their app. Color and symbol can be set in the administration settings, and the recognition can be switched off there.
- Symbol "Apps"

## 2.0.0 - 2026-12-28

First version under the name FolderDesign.

### Added
- Color and symbol for each kind of folder: personal folders, favorites, shares, group folders and external storage
- Color and symbol for single group folders
- Color and symbol for single folders, set by users in the Files app, on request with subfolders
- Ready-made color styles and symbol series, 144 symbols, 19 shapes and a "symbol only" mode
- Adjustable icon size in the list view
- Settings and folder styles of the earlier app "foldercolor" are taken over on installation
- Changelog, security policy, screenshots and a more detailed description
