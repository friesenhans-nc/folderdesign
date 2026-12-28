// SPDX-License-Identifier: AGPL-3.0-or-later
(function() {
	'use strict'


	function init() {
		const root = document.getElementById('folderdesign-admin')
		if (!root) {
			return
		}
		const { icons, shapes, defaultSymbols, contrast } = window.FolderDesign
		const rows = [...root.querySelectorAll('.folderdesign-row')]
		const cards = [...root.querySelectorAll('.folderdesign-card[data-series]')]
		const shapeList = root.querySelector('#folderdesign-shapes')
		const shapeCards = [...shapeList.querySelectorAll('.folderdesign-card')]
		const star = root.querySelector('.folderdesign-star')
		const favoriteFirst = root.querySelector('#folderdesign-favorite-first')
		const size = root.querySelector('#folderdesign-size')
		const subfolders = root.querySelector('#folderdesign-subfolders')
		const appFolders = root.querySelector('#folderdesign-app-folders')
		const status = root.querySelector('#folderdesign-status')
		const typeRow = (type) => rows.find((row) => row.dataset.kind === 'type' && row.dataset.key === type)

		function themeColor(name, fallback) {
			const context = document.createElement('canvas').getContext('2d')
			context.fillStyle = fallback
			context.fillStyle = getComputedStyle(document.body).getPropertyValue(name).trim() || fallback
			return /^#[0-9a-f]{6}$/.test(context.fillStyle) ? context.fillStyle : fallback
		}
		const primary = themeColor('--color-primary-element', '#00679e')
		const starDefault = themeColor('--color-favorite', '#a37200')

		function svgPath(d, fill, transform) {
			const path = document.createElementNS('http://www.w3.org/2000/svg', 'path')
			path.setAttribute('d', d)
			path.setAttribute('fill', fill)
			if (transform) {
				path.setAttribute('transform', transform)
			}
			return path
		}

		function folderSvg(color, icon, shape = shapes.standard) {
			const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg')
			svg.setAttribute('viewBox', '0 0 24 24')
			if (shape.symbolOnly && icons[icon]) {
				svg.append(svgPath(icons[icon], color))
				return svg
			}
			svg.append(svgPath(shape.path, color))
			svg.insertAdjacentHTML('beforeend', shape.shade ?? '')
			if (icons[icon]) {
				svg.append(svgPath(
					icons[icon],
					shape.outline ? color : contrast(color),
					`translate(${12 - shape.size / 2} ${shape.middle - shape.size / 2}) scale(${shape.size / 24})`,
				))
			}
			return svg
		}

		// The previews of the two kinds stay apart: plain folders for the colors, gray ones for the symbols.
		for (const card of cards) {
			const isColor = card.dataset.series === 'color'
			card.querySelector('.folderdesign-card-preview').append(...Object.entries(JSON.parse(card.dataset.values)).filter(([type]) => type !== 'app').map(
				([type, value]) => isColor ? folderSvg(value || primary) : folderSvg('#6b7075', value || defaultSymbols[type]),
			))
		}

		for (const card of shapeCards) {
			const shape = shapes[card.dataset.shapeName]
			card.querySelector('.folderdesign-card-preview').append(folderSvg(primary, shape.symbolOnly ? 'briefcase' : '', shape), folderSvg(primary, 'account-group', shape))
		}

		function markCards() {
			for (const card of shapeCards) {
				card.setAttribute('aria-pressed', String(card.dataset.shapeName === shapeList.dataset.shape))
			}
			for (const card of cards) {
				const isColor = card.dataset.series === 'color'
				const active = Object.entries(JSON.parse(card.dataset.values)).every(([type, value]) => {
					const row = typeRow(type)
					return value === (isColor ? row.dataset.color : row.querySelector('select').value)
				}) && (!isColor || card.dataset.star === star.dataset.color)
				card.setAttribute('aria-pressed', String(active))
			}
		}

		function applyCard(card) {
			const isColor = card.dataset.series === 'color'
			for (const [type, value] of Object.entries(JSON.parse(card.dataset.values))) {
				if (isColor) {
					typeRow(type).dataset.color = value
				} else {
					typeRow(type).querySelector('select').value = value
				}
			}
			if (isColor) {
				star.dataset.color = card.dataset.star
			}
		}

		/** Shows sample rows as high as in the Files app */
		function showSize() {
			const output = root.querySelector('.folderdesign-size output')
			output.textContent = `${size.value} px` + (size.value === size.dataset.default ? ` (${output.dataset.default})` : '')
			root.querySelector('.folderdesign-size-preview').replaceChildren(...['personal', 'shared', 'group'].map((type) => {
				const row = document.createElement('span')
				const svg = typeRow(type).querySelector('.folderdesign-preview svg').cloneNode(true)
				svg.style.width = svg.style.height = `${size.value}px`
				row.append(svg, typeRow(type).querySelector('strong').textContent)
				return row
			}))
		}

		function showColor(holder, inherited) {
			const { color } = holder.dataset
			const value = holder.querySelector('.folderdesign-value')
			holder.querySelector('input[type=color]').value = color || inherited
			value.textContent = color || value.dataset.default
			holder.querySelector('.folderdesign-clear').style.visibility = color ? '' : 'hidden'
		}

		function refresh() {
			for (const row of rows) {
				const single = row.dataset.kind === 'group'
				const type = single ? 'group' : row.dataset.key
				const parent = single ? typeRow('group') : row
				const inherited = (single && parent.dataset.color) || (type === 'app' && typeRow('personal').dataset.color) || primary
				showColor(row, inherited)

				const color = row.dataset.color || inherited
				const icon = row.querySelector('select').value || parent.querySelector('select').value || defaultSymbols[type]
				const svg = folderSvg(color, icon, shapes[shapeList.dataset.shape])
				if (type === 'favorite') {
					const path = svgPath(icons.star, star.dataset.color || starDefault, 'translate(14 0) scale(0.42)')
					path.setAttribute('stroke', 'var(--color-main-background)')
					path.setAttribute('stroke-width', '5')
					path.setAttribute('paint-order', 'stroke')
					svg.append(path)
				}
				row.querySelector('.folderdesign-preview').replaceChildren(svg)
			}
			showColor(star, starDefault)
			showSize()
			markCards()
		}

		function collect() {
			const config = { types: {}, groupFolders: {}, starColor: star.dataset.color, favoriteFirst: favoriteFirst.checked, iconSize: Number(size.value), folderShape: shapeList.dataset.shape, includeSubfolders: subfolders.checked, appFolders: appFolders.checked }
			for (const row of rows) {
				const target = row.dataset.kind === 'group' ? config.groupFolders : config.types
				target[row.dataset.key] = { color: row.dataset.color, icon: row.querySelector('select').value }
			}
			return config
		}

		// One request at a time, so that an older state never overwrites a newer one.
		let queue = Promise.resolve()
		let pending = 0
		function save() {
			refresh()
			pending++
			status.textContent = root.dataset.saving
			const body = JSON.stringify(collect())
			queue = queue.then(async () => {
				let ok = false
				try {
					const response = await fetch(OC.generateUrl('/apps/folderdesign/config'), {
						method: 'PUT',
						headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
						body,
					})
					ok = response.ok
				} catch (error) {
					console.error('folderdesign', error)
				}
				if (--pending === 0) {
					status.textContent = ok ? root.dataset.saved : root.dataset.error
				}
			})
		}

		root.addEventListener('input', (event) => {
			if (event.target.type === 'color') {
				event.target.closest('[data-color]').dataset.color = event.target.value
				refresh()
			} else if (event.target === size) {
				showSize()
			}
		})
		root.addEventListener('change', save)
		root.addEventListener('click', (event) => {
			const button = event.target.closest('button')
			if (button?.classList.contains('folderdesign-clear')) {
				const holder = button.closest('[data-color]')
				holder.dataset.color = ''
				holder.querySelector('input[type=color]').focus()
				save()
			} else if (button?.dataset.series) {
				applyCard(button)
				save()
			} else if (button?.dataset.shapeName) {
				shapeList.dataset.shape = button.dataset.shapeName
				save()
			} else if (button?.id === 'folderdesign-reset') {
				for (const row of rows) {
					row.dataset.color = ''
					row.querySelector('select').value = ''
				}
				star.dataset.color = ''
				favoriteFirst.checked = true
				subfolders.checked = true
				appFolders.checked = true
				size.value = size.dataset.default
				shapeList.dataset.shape = 'standard'
				save()
			}
		})

		refresh()
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init)
	} else {
		init()
	}
})()
