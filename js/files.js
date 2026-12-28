// SPDX-License-Identifier: AGPL-3.0-or-later
/**
 * Colors the folders of the Files app.
 *
 * The Files app announces the listed nodes on the Nextcloud event bus. For each
 * folder this script picks a style and writes CSS rules that address the row by
 * its file id. The rows themselves stay untouched, so the virtual scrolling of
 * the Files app cannot get out of step with the colors.
 */
(function() {
	'use strict'

	const element = document.getElementById('initial-state-folderdesign-files')
	if (!element) {
		return
	}
	const bytes = Uint8Array.from(atob(element.value), (char) => char.charCodeAt(0))
	const config = JSON.parse(new TextDecoder().decode(bytes))
	const { icons, shapes, defaultSymbols, contrast, svgUrl } = window.FolderDesign
	const shape = Object.hasOwn(shapes, config.folderShape) ? shapes[config.folderShape] : shapes.standard

	// Longest path first, so that nested group folders win over their parent.
	const groupPaths = Object.entries(config.groupFolderPaths).sort((a, b) => b[0].length - a[0].length)

	/** Folders of other apps with the URL of the app icon, longest path first */
	const appPaths = Object.entries(config.appFolders).sort((a, b) => b[0].length - a[0].length)

	const sheet = new CSSStyleSheet()
	document.adoptedStyleSheets = [...document.adoptedStyleSheets, sheet]

	// The Files app then asks for the style of single folders along with the other properties.
	const scope = ((window._nc_files_scope ??= {}).v4_0 ??= {})
	const property = 'nc:folderdesign'
	if (scope.davProperties) {
		scope.davProperties.push(property)
	} else {
		// Nobody has set up the list yet. Add to it once that happens, so as not to replace the defaults.
		let properties
		Object.defineProperty(scope, 'davProperties', {
			configurable: true,
			enumerable: true,
			get: () => properties,
			set: (value) => { properties = value.includes(property) ? value : [...value, property] },
		})
	}

	/** Styles of single folders by file id, where the list was loaded without them (share views) */
	const loaded = new Map()

	/** Folder nodes of the current list by file id */
	let nodes = new Map()

	/**
	 * What is known about folders by root and path, to pass on the style of a parent folder.
	 * null while a folder is being looked up or if that failed.
	 */
	const known = new Map()

	/** @param style color and symbol; for folders of other apps also appIcon, the URL that is used without a symbol */
	function declarations({ color, icon, appIcon }) {
		let css = ''
		if (/^#[0-9a-f]{6}$/.test(color)) {
			css += `--folderdesign:${color};--folderdesign-symbol:${shape.outline ? color : contrast(color)};`
		}
		if (icon === 'none') {
			css += '--folderdesign-overlay:hidden;'
			return css
		}
		const mask = Object.hasOwn(icons, icon) ? svgUrl(`<path d="${icons[icon]}"/>`) : (appIcon ? `url(${JSON.stringify(appIcon)})` : '')
		if (mask && shape.symbolOnly) {
			css += `--folderdesign-overlay:hidden;--folderdesign-svg:hidden;--folderdesign-shape:"";--folderdesign-shade:none;--folderdesign-shape-mask:${mask};`
		} else if (mask) {
			css += `--folderdesign-overlay:hidden;--folderdesign-content:"";--folderdesign-mask:${mask};`
		}
		return css
	}

	function groupFolderId(node) {
		const id = node.attributes?.['group-folder-id']
		if (id) {
			return Number(id)
		}
		// Other roots, such as the trash bin, have unrelated paths.
		if (!node.root?.startsWith('/files/')) {
			return undefined
		}
		return groupPaths.find(([path]) => node.path === path || node.path.startsWith(path + '/'))?.[1]
	}

	/** The folder at the top level and the icon of the app that has the same name, compared like in AppFolderService.php */
	function appByName(path) {
		const folder = path.split('/')[1] ?? ''
		const name = folder.normalize('NFC').toLowerCase().replace(/[\s_-]+/g, '')
		return name && Object.hasOwn(config.appNames, name) ? ['/' + folder, config.appNames[name]] : undefined
	}

	/** The icon of the app that uses this folder: a URL, '' if the app has none, undefined for other folders */
	function appIconOf(node) {
		if (!node.root?.startsWith('/files/')) {
			return undefined
		}
		const app = appPaths.find(([path]) => node.path === path || node.path.startsWith(path + '/')) ?? appByName(node.path)
		if (!app || node.path === app[0]) {
			return app?.[1]
		}
		// A subfolder with a marking of its own keeps the style for that.
		const own = describe(node)
		return config.includeSubfolders && own.type === 'personal' && !own.shares && !own.favorite ? app[1] : undefined
	}

	function hasShares(node) {
		const types = node.attributes?.['share-types']
		if (types === undefined || types === null || types === '') {
			return false
		}
		return typeof types === 'object' ? Object.values(types).flat().length > 0 : true
	}

	/** The storage a folder is in: a type, with the id for group folders, or 'personal' */
	function mountOf(node) {
		const mount = node.attributes?.['mount-type']
		if (config.publicShare && (!mount || mount === config.publicShare.type)) {
			return config.publicShare
		}
		const groupId = groupFolderId(node)
		if (groupId !== undefined || mount === 'group') {
			return { type: 'group', groupId }
		}
		if (mount === 'external' || mount === 'external-session') {
			return { type: 'external' }
		}
		return { type: mount === 'shared' ? 'shared' : 'personal' }
	}

	function describe(node) {
		return {
			...mountOf(node),
			mountRoot: String(node.attributes?.['is-mount-root']) === 'true',
			favorite: Number(node.attributes?.favorite) === 1,
			shares: hasShares(node),
		}
	}

	/** Paths of all parent folders, nearest first, without the root */
	function parentPaths(node) {
		if (!node.root?.startsWith('/files/')) {
			return []
		}
		const parts = node.path.split('/').filter(Boolean)
		return parts.slice(1).map((_, index) => '/' + parts.slice(0, index + 1).join('/')).reverse()
	}

	/** The kind of folder whose style applies: one of the types, or undefined for the Nextcloud default */
	function kindOf(node) {
		if (config.publicShare) {
			// Everything listed on a public page lies inside the shared folder.
			return config.includeSubfolders ? mountOf(node).type : undefined
		}
		const own = describe(node)
		const isSpecial = ({ type, shares }) => type !== 'personal' || shares
		const showsFavorite = (folder) => folder.favorite && (config.favoriteFirst || !isSpecial(folder))

		if (showsFavorite(own)) {
			return 'favorite'
		}
		if (!config.includeSubfolders) {
			if (own.type === 'personal' || own.mountRoot) {
				return own.type === 'personal' && own.shares ? 'shared' : own.type
			}
			return own.shares ? 'shared' : undefined
		}
		if (own.type === 'personal' && own.shares) {
			return 'shared'
		}

		for (const path of parentPaths(node)) {
			const parent = known.get(node.root + path)
			if (!parent) {
				continue
			}
			// A mounted folder does not take over the style of the folder it is mounted in.
			if (parent.type !== own.type || parent.groupId !== own.groupId) {
				break
			}
			if (showsFavorite(parent)) {
				return 'favorite'
			}
			if (own.type === 'personal' && parent.shares) {
				return 'shared'
			}
			if (parent.mountRoot) {
				break
			}
		}
		return own.type
	}

	/** The style set in the details of this folder or passed on by one of its parents */
	function folderStyle(node) {
		const value = node.attributes?.folderdesign ?? loaded.get(String(node.fileid ?? node.id)) ?? ''
		const [color = '', icon = ''] = String(value).split('/')
		return { color, icon }
	}

	function styleOf(node) {
		const { types } = config
		const kind = kindOf(node)
		const { type, groupId } = mountOf(node)

		// What the folder would be if it were not a favorite: fills in what the favorites style leaves open.
		const base = kind !== 'favorite' ? kind : (type === 'personal' && hasShares(node) ? 'shared' : type)
		let style = { ...types[base] }
		const own = kind && config.groupFolders[groupId]
		if (own) {
			style = { color: own.color || style.color, icon: own.icon || style.icon }
		}
		if (kind === 'favorite') {
			style = { color: types.favorite.color || style.color, icon: types.favorite.icon || style.icon }
		}
		// A symbol chosen for exactly this group folder counts more than the app.
		const appIcon = own?.icon ? undefined : appIconOf(node)
		if (appIcon !== undefined) {
			style = {
				color: (kind === 'favorite' && types.favorite.color) || types.app.color || style.color,
				icon: types.app.icon || (appIcon ? '' : defaultSymbols.app),
				appIcon,
			}
		} else if (shape.symbolOnly && kind) {
			style.icon ||= defaultSymbols[base]
		}
		const single = folderStyle(node)
		style = { ...style, color: single.color || style.color, icon: single.icon || style.icon }
		// Keep the key of encrypted folders and the tag of tag folders visible.
		if (Number(node.attributes?.['is-encrypted']) === 1 || node.attributes?.['is-tag']) {
			style.icon = style.appIcon = ''
		}
		return style
	}

	function add(node) {
		const id = node?.fileid ?? node?.id
		if (node?.type === 'folder' && id !== undefined) {
			nodes.set(String(id), node)
			remember(node)
		}
	}

	function remember(node) {
		// The share views deliver other attributes, without the storage of the folder.
		if (node?.type === 'folder' && node.attributes?.['mount-type'] !== undefined) {
			known.set(node.root + node.path, describe(node))
		}
	}

	/** Asks the server about a folder that was not listed yet, for example after opening a deep link */
	async function lookUp(root, path) {
		known.set(root + path, null)
		const url = (window.OC?.webroot ?? '') + '/remote.php/dav' + (root + path).split('/').map(encodeURIComponent).join('/')
		const response = await fetch(url, {
			method: 'PROPFIND',
			headers: { Depth: '0', 'Content-Type': 'application/xml', requesttoken: window.OC?.requestToken ?? '' },
			body: '<?xml version="1.0"?><d:propfind xmlns:d="DAV:" xmlns:oc="http://owncloud.org/ns" xmlns:nc="http://nextcloud.org/ns">'
				+ '<d:prop><oc:favorite/><oc:share-types/><nc:mount-type/><nc:is-mount-root/></d:prop></d:propfind>',
		})
		if (!response.ok) {
			return
		}
		const xml = new DOMParser().parseFromString(await response.text(), 'application/xml')
		const text = (name) => xml.getElementsByTagNameNS('*', name)[0]?.textContent ?? ''
		known.set(root + path, describe({
			root,
			path,
			attributes: {
				favorite: text('favorite'),
				'mount-type': text('mount-type'),
				'is-mount-root': text('is-mount-root'),
				'share-types': [...xml.getElementsByTagNameNS('*', 'share-type')].map((type) => type.textContent),
			},
		}))
	}

	/** Asks for the styles of single folders in the share views, which are not loaded over WebDAV */
	async function lookUpStyles() {
		if (config.publicShare || !config.hasFolderStyles) {
			return
		}
		const queue = [...nodes].filter(([id, node]) => node.attributes?.folderdesign === undefined && !loaded.has(id)).map(([id]) => id)
		if (queue.length === 0) {
			return
		}
		await Promise.all(Array.from({ length: 5 }, async () => {
			while (queue.length > 0) {
				const id = queue.shift()
				const response = await fetch(window.OC.generateUrl('/apps/folderdesign/folders/' + encodeURIComponent(id)), { headers: { requesttoken: window.OC.requestToken } }).catch(() => null)
				loaded.set(id, response?.ok ? (await response.json()).effective : '')
			}
		}))
		render()
	}

	/** After a change in the details: the open list can show the folder itself or folders inside it */
	async function onStyleChanged({ id, effective, source }) {
		config.hasFolderStyles = true
		loaded.clear()
		const own = nodes.get(String(id))
		if (own?.attributes?.folderdesign !== undefined) {
			own.attributes.folderdesign = effective
		} else {
			loaded.set(String(id), effective)
		}
		render()
		const inside = [...nodes].filter(([, node]) => node.source?.startsWith(source + '/'))
		await Promise.all(inside.map(async ([nodeId, node]) => {
			const response = await fetch(window.OC.generateUrl('/apps/folderdesign/folders/' + encodeURIComponent(nodeId)), { headers: { requesttoken: window.OC.requestToken } })
			if (response.ok) {
				node.attributes.folderdesign = (await response.json()).effective
			}
		})).catch((error) => console.warn('folderdesign', error))
		render()
		lookUpStyles()
	}

	async function lookUpParents() {
		const inherits = [config.types.favorite, config.types.shared].some(({ color, icon }) => color || icon)
		if (config.publicShare || !config.includeSubfolders || !inherits) {
			return
		}
		const missing = new Map()
		for (const node of nodes.values()) {
			for (const path of parentPaths(node)) {
				if (!known.has(node.root + path)) {
					missing.set(node.root + path, [node.root, path])
				}
			}
		}
		if (missing.size === 0) {
			return
		}
		// A few at a time: search results can lie in many different folders.
		const queue = [...missing.values()]
		await Promise.all(Array.from({ length: 5 }, async () => {
			while (queue.length > 0) {
				await lookUp(...queue.shift()).catch((error) => console.warn('folderdesign', error))
			}
		}))
		render()
	}

	function render() {
		const idsByCss = new Map()
		for (const [id, node] of nodes) {
			const css = declarations(styleOf(node))
			if (css) {
				idsByCss.has(css) ? idsByCss.get(css).push(id) : idsByCss.set(css, [id])
			}
		}
		let text = ''
		if (/^#[0-9a-f]{6}$/.test(config.starColor)) {
			text += `.files-list__row-icon-favorite{--color-favorite:${config.starColor};}`
		}
		if (config.iconSize !== 24) {
			// Only the list view: the grid view calculates its scrolling with a fixed tile size.
			text += `.files-list.files-list:not(.files-list--grid){--icon-preview-size:${Number(config.iconSize)}px;}`
		}
		if (shape !== shapes.standard && !shape.symbolOnly) {
			text += `.files-list__row-icon{--folderdesign-shape:"";--folderdesign-svg:hidden;--folderdesign-shape-mask:${svgUrl(`<path d="${shape.path}"/>`)};`
				+ `--folderdesign-shade:${shape.shade ? svgUrl(shape.shade) : 'none'};--folderdesign-size:${shape.size / 24};--folderdesign-shift:${(shape.middle - 12) / 24};`
				// Nextcloud draws its own symbols at 60% of the icon, a little below the middle.
				+ `--folderdesign-overlay-scale:${shape.size / 24 / 0.6};--folderdesign-overlay-shift:calc(var(--icon-preview-size) * ${(shape.middle - 13) / 24});}`
			if (shape.outline) {
				// Rows with a color of their own override this further down.
				text += '[data-cy-files-list-row-fileid]{--folderdesign-symbol:var(--color-primary-element);}'
			}
		}
		for (const [css, ids] of idsByCss) {
			const selector = ids.map((id) => `[data-cy-files-list-row-fileid="${CSS.escape(id)}"]`).join()
			text += `${selector}{${css}}`
		}
		sheet.replaceSync(text)
	}

	function onList({ folder, contents }) {
		nodes = new Map()
		remember(folder)
		contents.forEach(add)
		render()
		lookUpParents()
		lookUpStyles()
	}

	function onNode(node) {
		add(node)
		render()
	}

	function start() {
		const bus = window._nc_event_bus ?? window.OC?._eventBus
		if (!bus) {
			return false
		}
		bus.subscribe('files:list:updated', onList)
		bus.subscribe('folderdesign:folder:changed', onStyleChanged)
		for (const event of ['files:node:created', 'files:node:updated', 'files:node:renamed', 'files:favorites:added', 'files:favorites:removed']) {
			bus.subscribe(event, onNode)
		}
		return true
	}

	render()
	if (!start()) {
		document.addEventListener('DOMContentLoaded', start)
	}
})()
