#!/bin/sh
# SPDX-License-Identifier: AGPL-3.0-or-later
# Packs the committed state into build/FolderDesign-<version>.tar.gz and .zip.
set -eu
cd "$(dirname "$0")"
version=$(sed -n 's|.*<version>\(.*\)</version>.*|\1|p' appinfo/info.xml)
mkdir -p build
for format in tar.gz zip; do
	git archive --format="$format" --prefix=folderdesign/ -o "build/FolderDesign-$version.$format" HEAD
done
ls -l build
