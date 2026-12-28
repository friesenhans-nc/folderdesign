// SPDX-License-Identifier: AGPL-3.0-or-later
/**
 * Adds a tab to the details of a folder in the Files app, to choose its color and symbol,
 * and a menu entry that opens it.
 */
(function() {
	'use strict'

	const element = document.getElementById('initial-state-folderdesign-symbols')
	if (!element) {
		return
	}
	const bytes = Uint8Array.from(atob(element.value), (char) => char.charCodeAt(0))
	const symbols = Object.entries(JSON.parse(new TextDecoder().decode(bytes)))
	const { icons } = window.FolderDesign
	const t = (text) => window.OC?.L10N?.translate('folderdesign', text) ?? text

	const TAG = 'folderdesign-sidebar-tab'
	/** Permissions to update or create. The roots of group folders and external storage lack the former here, as they cannot be renamed. */
	const CHANGE = 2 | 4
	const SWATCHES = ['#e03131', '#e8590c', '#f2b705', '#2f9e44', '#0c8599', '#0082c9', '#7048e8', '#d6336c', '#8d6e63', '#6b7280']
	const RESET = 'M19,6.41L17.59,5L12,10.59L6.41,5L5,6.41L10.59,12L5,17.59L6.41,19L12,13.41L17.59,19L19,17.59L13.41,12L19,6.41Z'

	function create(tag, properties = {}, ...children) {
		const created = Object.assign(document.createElement(tag), properties)
		created.append(...children)
		return created
	}

	function svg(path) {
		const image = document.createElementNS('http://www.w3.org/2000/svg', 'svg')
		image.setAttribute('viewBox', '0 0 24 24')
		image.setAttribute('aria-hidden', 'true')
		const shape = document.createElementNS('http://www.w3.org/2000/svg', 'path')
		shape.setAttribute('d', path)
		image.append(shape)
		return image
	}

	class SidebarTab extends HTMLElement {
		#node
		#style = { color: '', icon: '', subfolders: true }
		/** Changes are saved one after the other, so that the last one wins */
		#saving = Promise.resolve()

		/** Set by the Files app, again after every update of the node */
		set node(node) {
			const changed = String(node?.fileid) !== String(this.#node?.fileid)
			this.#node = node
			if (changed && this.isConnected) {
				this.#load()
			}
		}

		get node() {
			return this.#node
		}

		connectedCallback() {
			if (!this.firstChild) {
				this.#build()
			}
			if (this.#node) {
				this.#load()
			}
		}

		#build() {
			this.classList.add('folderdesign-tab')

			this.colors = create('div', { className: 'folderdesign-tab__colors' })
			this.colors.setAttribute('role', 'group')
			this.colors.setAttribute('aria-label', t('Color'))
			const automatic = this.#choice('color', '', t('Automatic'), svg(RESET))
			this.picker = create('input', { type: 'color', title: t('Other color') })
			this.picker.setAttribute('aria-label', t('Other color'))
			this.picker.addEventListener('change', () => this.#change({ color: this.picker.value }))
			this.colors.append(automatic, ...SWATCHES.map((color) => {
				const button = this.#choice('color', color, color)
				button.style.backgroundColor = color
				return button
			}), this.picker)

			this.search = create('input', { type: 'search', placeholder: t('Search symbol') })
			this.search.setAttribute('aria-label', t('Search symbol'))
			this.search.addEventListener('input', () => this.#filter())
			this.symbols = create('div', { className: 'folderdesign-tab__symbols' })
			this.symbols.setAttribute('role', 'group')
			this.symbols.setAttribute('aria-label', t('Symbol'))
			this.symbols.append(
				this.#choice('icon', '', t('Automatic'), t('Automatic')),
				this.#choice('icon', 'none', t('No symbol'), t('No symbol')),
				...symbols.filter(([name]) => Object.hasOwn(icons, name)).map(([name, label]) => this.#choice('icon', name, label, svg(icons[name]))),
			)
			this.empty = create('p', { className: 'folderdesign-tab__hint', hidden: true }, t('No symbol found'))
			this.chosen = create('span', { className: 'folderdesign-tab__hint' })

			this.subfolders = create('input', { type: 'checkbox', className: 'checkbox', id: 'folderdesign-tab-subfolders' })
			this.subfolders.addEventListener('change', () => this.#change({ subfolders: this.subfolders.checked }))
			this.status = create('p', { className: 'folderdesign-tab__hint' })
			this.status.setAttribute('role', 'status')
			this.reset = create('button', { type: 'button' }, t('Reset color and symbol'))
			this.reset.addEventListener('click', () => this.#change({ color: '', icon: '' }))

			this.form = create('fieldset', {},
				create('h3', {}, t('Color')), this.colors,
				create('h3', {}, t('Symbol')), this.chosen, this.search, this.symbols, this.empty,
				create('div', { className: 'folderdesign-tab__subfolders' }, this.subfolders, create('label', { htmlFor: this.subfolders.id }, t('Include subfolders'))),
				create('p', { className: 'folderdesign-tab__hint' }, t('Everyone with access to this folder sees the color and the symbol. A subfolder can have its own.')),
				this.reset,
			)
			this.append(this.form, this.status)
		}

		#choice(key, value, label, ...content) {
			const button = create('button', { type: 'button', title: label }, ...content)
			button.setAttribute('aria-label', label)
			button.dataset.value = value
			button.addEventListener('click', () => this.#change({ [key]: value }))
			return button
		}

		#filter() {
			const words = this.search.value.toLocaleLowerCase().split(/\s+/).filter(Boolean)
			let found = false
			for (const button of this.symbols.children) {
				button.hidden = !words.every((word) => button.title.toLocaleLowerCase().includes(word))
				found ||= !button.hidden
			}
			this.empty.hidden = found
		}

		#show() {
			const { color, icon, subfolders } = this.#style
			for (const [group, value] of [[this.colors, color], [this.symbols, icon]]) {
				for (const button of group.querySelectorAll('button')) {
					button.setAttribute('aria-pressed', String(button.dataset.value === value))
				}
			}
			this.picker.value = color || '#0082c9'
			this.picker.classList.toggle('folderdesign-tab__picked', color !== '' && !SWATCHES.includes(color))
			this.chosen.textContent = [...this.symbols.children].find((button) => button.dataset.value === icon)?.title ?? icon
			this.subfolders.checked = subfolders
			this.reset.disabled = !color && !icon
		}

		async #request(method, body) {
			const response = await fetch(window.OC.generateUrl('/apps/folderdesign/folders/' + encodeURIComponent(this.#node.fileid)), {
				method,
				headers: { requesttoken: window.OC.requestToken, 'Content-Type': 'application/json' },
				body: body && JSON.stringify(body),
			})
			if (!response.ok) {
				throw new Error('HTTP ' + response.status)
			}
			return response.json()
		}

		async #load() {
			const node = this.#node
			this.form.disabled = true
			this.status.textContent = ''
			try {
				const { color, icon, subfolders, editable } = await this.#request('GET')
				if (node.fileid !== this.#node.fileid) {
					return
				}
				this.#style = { color, icon, subfolders }
				this.form.disabled = !editable
				this.status.textContent = editable ? '' : t('You may not change this folder.')
				this.#show()
			} catch (error) {
				console.error('folderdesign', error)
				if (node.fileid === this.#node.fileid) {
					this.status.textContent = t('The settings of this folder could not be loaded.')
				}
			}
		}

		#change(change) {
			const node = this.#node
			this.#style = { ...this.#style, ...change }
			this.#show()
			const style = this.#style
			this.#saving = this.#saving.then(async () => {
				if (node.fileid !== this.#node.fileid) {
					return
				}
				try {
					const { effective } = await this.#request('PUT', style)
					this.status.textContent = t('Saved')
					const bus = window._nc_event_bus ?? window.OC?._eventBus
					bus?.emit('folderdesign:folder:changed', { id: node.fileid, effective, source: node.source })
				} catch (error) {
					console.error('folderdesign', error)
					await this.#load()
					this.status.textContent = t('Saving failed')
				}
			})
		}
	}

	const isSupported = (node) => node?.type === 'folder' && node.path !== '/' && Boolean(node.root?.startsWith('/files/')) && (node.permissions & CHANGE) !== 0
	const palette = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="${icons.palette}"/></svg>`

	// The register functions of @nextcloud/files do the same; this app has no build step to include them.
	const scope = ((window._nc_files_scope ??= {}).v4_0 ??= {})
	scope.filesSidebarTabs ??= new Map()
	scope.filesSidebarTabs.set('folderdesign', {
		id: 'folderdesign',
		tagName: TAG,
		order: 60,
		displayName: 'FolderDesign',
		iconSvgInline: palette,
		enabled: ({ node }) => isSupported(node),
		onInit: async () => customElements.define(TAG, SidebarTab),
	})

	scope.fileActions ??= new Map()
	scope.fileActions.set('folderdesign', {
		id: 'folderdesign',
		displayName: () => t('Symbol and color'),
		iconSvgInline: () => palette,
		// Right after "Details"
		order: -40,
		enabled: ({ nodes }) => nodes.length === 1 && isSupported(nodes[0]) && Boolean(window.OCA?.Files?._sidebar?.()),
		exec: async ({ nodes }) => {
			window.OCA.Files._sidebar().open(nodes[0], 'folderdesign')
			return null
		},
	})
})()
