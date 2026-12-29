# FolderDesign

Die technische ID der App ist `folderdesign`. So heißt auch der Ordner auf dem Server.

Nextcloud-App für Nextcloud 33, 34 und 35 (PHP 8.2 oder neuer). Administratoren legen fest, welche Farbe und welches Symbol Ordner in der Dateien-App haben:

- Persönliche Ordner
- Favoriten (zusätzlich ist die Farbe des Sterns einstellbar)
- Freigaben, selbst geteilte und empfangene
- Gruppenordner, gemeinsam oder einzeln mit eigener Farbe und eigenem Symbol
- Externer Speicher
- Ordner anderer Apps, zum Beispiel von Talk, Notizen, Fotos, Deck oder Kalender. Sie zeigen automatisch das Symbol ihrer App.

Für einen schnellen Start gibt es fertige Farbstile und, davon getrennt, Symbolserien. Ein Farbstil ändert nur Farben, eine Symbolserie nur Symbole. Einzelne Gruppenordner mit eigener Einstellung bleiben dabei unverändert.

Die Grundform ist für alle Ordner gemeinsam wählbar. Es gibt neun Ordnerformen und, statt eines Ordners, Kreis, Quadrat, Sechseck, Karton, Aktentasche, Buch, Klemmbrett, Wolke, Haus und Schild. Mit „Nur Symbol“ entfällt der Ordner ganz: Jede Ordnerart erscheint als das Symbol, das für sie gewählt ist.

In der Dateien-App kann jeder einzelne Ordner über das Menü mit den drei Punkten → „Symbol und Farbe“ (oder Details → „FolderDesign“) ein eigenes Symbol und eine eigene Farbe bekommen, auf Wunsch auch für seine Unterordner.

Die Größe der Datei- und Ordnersymbole in der Listenansicht ist zwischen 16 und 40 Pixeln einstellbar (Standard: 24). Die Kachelansicht behält ihre Größe.

## Installation

1. Das Archiv in das App-Verzeichnis der Nextcloud entpacken, sodass `apps/folderdesign/appinfo/info.xml` existiert (oder `custom_apps/`, falls vorhanden):

       unzip -o FolderDesign-2.4.0.zip -d /var/www/nextcloud/apps/
       chown -R www-data:www-data /var/www/nextcloud/apps/folderdesign

2. Die App in Nextcloud unter „Apps“ aktivieren, oder:

       sudo -u www-data php /var/www/nextcloud/occ app:enable folderdesign

3. Unter **Administrationseinstellungen → Design → FolderDesign** einstellen.

Pfade und Benutzer (`www-data`) müssen gegebenenfalls angepasst werden.

## Umstieg von der App `foldercolor`

Bis Version 1.9 hatte die App die ID `foldercolor`. Beim Installieren übernimmt diese App die Einstellungen und die Symbole und Farben einzelner Ordner und schaltet die alte App ab. Wenn alles stimmt, kann die alte App entfernt werden.

    sudo -u www-data php occ app:enable folderdesign

## Verhalten

- Direkt nach der Installation ändern sich nur die Ordner von Apps. Alles andere bleibt, bis Farben oder Symbole gesetzt werden.
- Ordner von Apps erkennt FolderDesign am Speicherort, den die App in den Einstellungen des Benutzers hinterlegt hat, oder am üblichen Namen des Ordners. Andere Apps, auch selbst entwickelte, erkennt es, wenn ein Ordner auf der obersten Ebene so heißt wie die App in der Navigation. Die App muss aktiviert sein. Die Erkennung lässt sich abschalten.
- Mit „Unterordner mit einbeziehen“ (Standard: an) übernehmen Unterordner auf allen Ebenen Farbe und Symbol des Favoriten, der Freigabe, des Gruppenordners oder des externen Speichers, in dem sie liegen. Hat ein Unterordner eine eigene Markierung, gilt diese. Ausgeschaltet wird nur der oberste Ordner gestaltet.
- Ist ein Ordner dieser Art zugleich Favorit, gilt die Favoriten-Einstellung. Das lässt sich über das Kontrollkästchen abschalten; der Stern bleibt in jedem Fall sichtbar.
- Symbol und Farbe eines einzelnen Ordners sehen alle, die Zugriff auf ihn haben. Ändern kann sie, wer den Ordner bearbeiten darf, oder auf Wunsch nur ein Administrator. Sie gehen allen anderen Einstellungen vor. In den Einstellungen stehen alle einzeln gestalteten Ordner in einer Liste und lassen sich dort zurücksetzen. Bei nicht geteilten Ordnern anderer Benutzer bleibt der Name verborgen.
- Das Symbol wird je nach Helligkeit der Ordnerfarbe schwarz oder weiß dargestellt.
- Die Farben erscheinen in der Dateiliste und der Kachelansicht im Browser, auch auf öffentlichen Freigabeseiten, aber nicht in den Desktop- und Mobil-Apps oder im Dateiauswahldialog. Auf einer Freigabeseite haben Ordner das Aussehen von „Freigaben“ oder, wenn der geteilte Ordner dort liegt, des Gruppenordners oder externen Speichers.

## Entwicklung

Es gibt keinen Build-Schritt. `lib/Service/AppFolderService.php` enthält die Apps, deren Ordner erkannt werden, `js/files.js` färbt die Dateiliste, `js/sidebar.js` ergänzt den Bereich in den Details, `js/admin.js` steuert die Einstellungen, `js/icons.js` enthält die Symbole.

Lizenz: AGPL-3.0-or-later. Symbole: Material Design Icons (Pictogrammers), Apache License 2.0.
