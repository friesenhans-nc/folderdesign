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
		const adminOnly = root.querySelector('#folderdesign-admin-only')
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

		/** The symbol that a row shows without a choice of its own */
		function inheritedIcon(row) {
			const single = row.dataset.kind === 'group'
			return (single && typeRow('group').querySelector('select').value) || defaultSymbols[single ? 'group' : row.dataset.key]
		}

		/** The symbol and the name of an option of the hidden select */
		function choiceContent(row, option) {
			const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg')
			svg.setAttribute('viewBox', '0 0 24 24')
			svg.setAttribute('aria-hidden', 'true')
			const path = icons[option.value || inheritedIcon(row)]
			if (path) {
				svg.append(svgPath(path, 'currentColor'))
			}
			const name = document.createElement('span')
			name.textContent = option.textContent
			return [svg, name]
		}

		function refresh() {
			for (const row of rows) {
				const single = row.dataset.kind === 'group'
				const type = single ? 'group' : row.dataset.key
				const parent = single ? typeRow('group') : row
				const inherited = (single && parent.dataset.color) || (type === 'app' && typeRow('personal').dataset.color) || primary
				showColor(row, inherited)

				const color = row.dataset.color || inherited
				const select = row.querySelector('select')
				const icon = select.value || inheritedIcon(row)
				row.querySelector('.folderdesign-choice').replaceChildren(
					// Without a symbol there is no need for a gap in front of the name.
					...choiceContent(row, select.selectedOptions[0]).filter((element) => element.matches('span') || element.firstChild),
				)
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
			const config = { types: {}, groupFolders: {}, starColor: star.dataset.color, favoriteFirst: favoriteFirst.checked, iconSize: Number(size.value), folderShape: shapeList.dataset.shape, includeSubfolders: subfolders.checked, appFolders: appFolders.checked, adminOnly: adminOnly.checked }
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

		// One list for all rows: a select cannot show pictures next to the names.
		const picker = root.querySelector('#folderdesign-picker')
		const search = picker.querySelector('input')
		const list = picker.querySelector('[role=listbox]')
		let pickerRow = null
		let rowAtPointerDown = null

		function placePicker() {
			const gap = 4
			const button = pickerRow.querySelector('.folderdesign-choice').getBoundingClientRect()
			const below = window.innerHeight - button.bottom - 2 * gap
			const above = button.top - 2 * gap
			const isBelow = below >= Math.min(320, above)
			const width = Math.min(Math.max(button.width, 320), window.innerWidth - 2 * gap)
			picker.style.width = `${width}px`
			picker.style.maxHeight = `${Math.max(160, Math.min(440, isBelow ? below : above))}px`
			picker.style.left = `${Math.max(gap, Math.min(button.left, window.innerWidth - width - gap))}px`
			picker.style.top = isBelow ? `${button.bottom + gap}px` : 'auto'
			picker.style.bottom = isBelow ? 'auto' : `${window.innerHeight - button.top + gap}px`
		}

		function visibleOptions() {
			return [...list.children].filter((option) => !option.hidden)
		}

		function setActive(option) {
			list.querySelector('.active')?.classList.remove('active')
			option?.classList.add('active')
			if (option) {
				search.setAttribute('aria-activedescendant', option.id)
				option.scrollIntoView({ block: 'nearest' })
			} else {
				search.removeAttribute('aria-activedescendant')
			}
		}

		function openPicker(row) {
			if (picker.matches(':popover-open')) {
				picker.hidePopover()
			}
			pickerRow = row
			const select = row.querySelector('select')
			list.replaceChildren(...[...select.options].map((option, index) => {
				const item = document.createElement('div')
				item.id = `folderdesign-picker-${index}`
				item.dataset.value = option.value
				item.setAttribute('role', 'option')
				item.setAttribute('aria-selected', String(option.selected))
				item.append(...choiceContent(row, option))
				return item
			}))
			search.value = ''
			picker.querySelector('[role=status]').textContent = ''
			row.querySelector('.folderdesign-choice').setAttribute('aria-expanded', 'true')
			placePicker()
			picker.showPopover()
			search.focus()
			const selected = list.querySelector('[aria-selected=true]')
			setActive(selected)
			selected?.scrollIntoView({ block: 'center' })
		}

		function choose(option) {
			const select = pickerRow.querySelector('select')
			const changed = select.value !== option.dataset.value
			select.value = option.dataset.value
			const button = pickerRow.querySelector('.folderdesign-choice')
			picker.hidePopover()
			button.focus()
			if (changed) {
				save()
			}
		}

		picker.addEventListener('beforetoggle', (event) => {
			if (event.newState === 'closed') {
				pickerRow?.querySelector('.folderdesign-choice').setAttribute('aria-expanded', 'false')
			}
		})
		// Searching is no change of the settings.
		picker.addEventListener('change', (event) => event.stopPropagation())
		search.addEventListener('input', () => {
			const words = search.value.toLocaleLowerCase().split(/\s+/).filter(Boolean)
			for (const option of list.children) {
				const name = option.textContent.toLocaleLowerCase()
				option.hidden = !words.every((word) => name.includes(word))
			}
			const [first] = visibleOptions()
			setActive(first)
			const empty = picker.querySelector('[role=status]')
			empty.textContent = first ? '' : empty.dataset.empty
		})
		search.addEventListener('keydown', (event) => {
			const options = visibleOptions()
			const index = options.indexOf(list.querySelector('.active'))
			const target = { ArrowDown: index + 1, ArrowUp: index - 1, PageDown: index + 8, PageUp: index - 8 }[event.key]
			if (target !== undefined) {
				event.preventDefault()
				setActive(options[Math.max(0, Math.min(options.length - 1, target))])
			} else if (event.key === 'Enter') {
				event.preventDefault()
				if (options[index]) {
					choose(options[index])
				}
			} else if (event.key === 'Tab') {
				event.preventDefault()
				picker.hidePopover()
				pickerRow.querySelector('.folderdesign-choice').focus()
			}
		})
		// Keeps the focus in the search field.
		list.addEventListener('mousedown', (event) => event.preventDefault())
		list.addEventListener('click', (event) => {
			const option = event.target.closest('[role=option]')
			if (option) {
				choose(option)
			}
		})
		// Pressing the button of the open list already closes it, so the click must not open it again.
		root.addEventListener('pointerdown', (event) => {
			const button = event.target.closest('.folderdesign-choice')
			rowAtPointerDown = button && picker.matches(':popover-open') && button.closest('.folderdesign-row') === pickerRow ? pickerRow : null
		}, true)
		const keepPlace = (event) => {
			if (picker.matches(':popover-open') && !picker.contains(event.target)) {
				placePicker()
			}
		}
		window.addEventListener('resize', keepPlace)
		document.addEventListener('scroll', keepPlace, true)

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
			} else if (button?.classList.contains('folderdesign-choice')) {
				const row = button.closest('.folderdesign-row')
				if (rowAtPointerDown !== row) {
					openPicker(row)
				}
				rowAtPointerDown = null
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
				adminOnly.checked = false
				size.value = size.dataset.default
				shapeList.dataset.shape = 'standard'
				save()
			}
		})

		// The folders that users have given a style of their own
		const styled = root.querySelector('#folderdesign-styled')
		const styledMore = root.querySelector('#folderdesign-styled-more')
		const styledStatus = root.querySelector('#folderdesign-styled-status')

		async function requestStyled(method, path) {
			const response = await fetch(OC.generateUrl('/apps/folderdesign/styled-folders' + path), { method, headers: { requesttoken: OC.requestToken } })
			if (!response.ok) {
				throw new Error('HTTP ' + response.status)
			}
			return response.json()
		}

		function styledRow(folder) {
			const row = document.createElement('li')
			row.className = 'folderdesign-styled-row'
			row.dataset.id = folder.id
			const preview = document.createElement('span')
			preview.className = 'folderdesign-preview'
			preview.setAttribute('aria-hidden', 'true')
			preview.append(folderSvg(folder.color || primary, folder.icon, shapes[shapeList.dataset.shape]))
			const text = document.createElement('span')
			text.className = 'folderdesign-name'
			const name = document.createElement('strong')
			name.textContent = folder.name
			const details = document.createElement('small')
			details.textContent = folder.details
			text.append(name, details)
			const reset = document.createElement('button')
			reset.type = 'button'
			reset.textContent = styled.dataset.reset
			reset.setAttribute('aria-label', styled.dataset.resetLabel.replace('%s', () => folder.name))
			reset.addEventListener('click', () => resetStyled(row, reset))
			row.append(preview, text, reset)
			return row
		}

		async function loadStyled() {
			styledMore.disabled = true
			try {
				const { total, folders } = await requestStyled('GET', '?offset=' + styled.children.length)
				styled.append(...folders.map(styledRow))
				styledMore.hidden = folders.length === 0 || styled.children.length >= total
				styledStatus.textContent = total === 0 ? styledStatus.dataset.empty : ''
			} catch (error) {
				console.error('folderdesign', error)
				styledStatus.textContent = styledStatus.dataset.error
			}
			styledMore.disabled = false
		}

		async function resetStyled(row, button) {
			button.disabled = true
			try {
				await requestStyled('DELETE', '/' + row.dataset.id)
			} catch (error) {
				console.error('folderdesign', error)
				styledStatus.textContent = styledStatus.dataset.failed
				button.disabled = false
				return
			}
			const next = row.nextElementSibling ?? row.previousElementSibling
			row.remove()
			next?.querySelector('button').focus()
			styledStatus.textContent = styled.children.length === 0 && styledMore.hidden ? styledStatus.dataset.empty : ''
		}

		styledMore.addEventListener('click', loadStyled)
		loadStyled()

		refresh()
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init)
	} else {
		init()
	}
})()
