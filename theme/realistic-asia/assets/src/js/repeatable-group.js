/**
 * Repeatable group meta box behaviour.
 *
 * Progressive enhancement: rows are editable and saveable with this script
 * disabled. Drag-and-drop and add/remove are the enhancement, not the baseline.
 */
(function () {
	'use strict';

	var strings = window.raGroupStrings || {};

	function announce(group, message) {
		var status = group.querySelector('[data-ra-status]');
		if (status) {
			status.textContent = message;
		}
	}

	/** Rewrite row indexes so field names stay contiguous after add, remove, or move. */
	function reindex(group) {
		var key = group.getAttribute('data-ra-group');
		var labelKey = group.getAttribute('data-label-key');

		group.querySelectorAll('.ra-group__row').forEach(function (row, index) {
			row.querySelectorAll('[name]').forEach(function (field) {
				field.name = field.name.replace(
					new RegExp('^' + key + '\\[[^\\]]*\\]'),
					key + '[' + index + ']'
				);
			});

			row.querySelectorAll('[id]').forEach(function (field) {
				var updated = field.id.replace(
					new RegExp('^ra-' + key + '-[^-]*-'),
					'ra-' + key + '-' + index + '-'
				);
				var label = row.querySelector('label[for="' + field.id + '"]');
				field.id = updated;
				if (label) {
					label.setAttribute('for', updated);
				}
			});

			var number = row.querySelector('.ra-group__row-number');
			if (number) {
				number.textContent = String(index + 1) + '.';
			}

			syncLabel(row, labelKey);
		});
	}

	/** Mirror the row's label field into the collapsed header. */
	function syncLabel(row, labelKey) {
		if (!labelKey) {
			return;
		}

		var target = row.querySelector('.ra-group__row-label');
		if (!target) {
			return;
		}

		var source = Array.prototype.find.call(
			row.querySelectorAll('[name]'),
			function (field) {
				return field.name.indexOf('[' + labelKey + ']') !== -1;
			}
		);

		if (source) {
			target.textContent = source.value || strings.untitledRow || '';
		}
	}

	function addRow(group) {
		var template = group.querySelector('.ra-group__template');
		var rows = group.querySelector('.ra-group__rows');

		if (!template || !rows) {
			return;
		}

		var holder = document.createElement('div');
		holder.innerHTML = template.textContent.replace(/__INDEX__/g, String(rows.children.length));

		var row = holder.firstElementChild;
		if (!row) {
			return;
		}

		rows.appendChild(row);
		reindex(group);
		announce(group, strings.rowAdded || '');

		var firstField = row.querySelector('input[type="text"], textarea');
		if (firstField) {
			firstField.focus();
		}
	}

	function removeRow(group, row) {
		if (!window.confirm(strings.confirmRemove || 'Remove?')) {
			return;
		}

		row.remove();
		reindex(group);
		announce(group, strings.rowRemoved || '');
	}

	function moveRow(group, row, direction) {
		var sibling = direction < 0 ? row.previousElementSibling : row.nextElementSibling;

		if (!sibling) {
			return;
		}

		if (direction < 0) {
			row.parentNode.insertBefore(row, sibling);
		} else {
			row.parentNode.insertBefore(sibling, row);
		}

		reindex(group);
		announce(group, strings.rowMoved || '');
	}

	function selectMedia(container) {
		if (!window.wp || !window.wp.media) {
			return;
		}

		var frame = window.wp.media({
			title: strings.selectImage || 'Select image',
			button: { text: strings.useImage || 'Use image' },
			library: { type: 'image' },
			multiple: false
		});

		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			var input = container.querySelector('.ra-group__media-id');
			var preview = container.querySelector('.ra-group__media-preview');

			if (input) {
				input.value = attachment.id;
			}

			if (preview) {
				var url = attachment.sizes && attachment.sizes.thumbnail
					? attachment.sizes.thumbnail.url
					: attachment.url;
				preview.innerHTML = '';
				var img = document.createElement('img');
				img.src = url;
				img.alt = attachment.alt || '';
				preview.appendChild(img);
			}
		});

		frame.open();
	}

	function hydrateRowImages(row) {
		row.querySelectorAll('img[data-lazy-src]').forEach(function (img) {
			img.src = img.getAttribute('data-lazy-src');
			img.removeAttribute('data-lazy-src');
		});
	}

	function bind(group) {
		group.addEventListener('click', function (event) {
			var target = event.target;

			if (target.closest('.ra-group__add')) {
				event.preventDefault();
				addRow(group);
				return;
			}

			var row = target.closest('.ra-group__row');
			if (!row) {
				return;
			}

			if (target.closest('.ra-group__remove')) {
				event.preventDefault();
				removeRow(group, row);
			} else if (target.closest('.ra-group__move-up')) {
				event.preventDefault();
				moveRow(group, row, -1);
			} else if (target.closest('.ra-group__move-down')) {
				event.preventDefault();
				moveRow(group, row, 1);
			} else if (target.closest('.ra-group__toggle')) {
				event.preventDefault();
				var toggle = target.closest('.ra-group__toggle');
				var expanded = toggle.getAttribute('aria-expanded') === 'true';
				toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
				row.classList.toggle('is-collapsed', expanded);
				if (!expanded) {
					hydrateRowImages(row);
				}
			} else if (target.closest('.ra-group__media-select')) {
				event.preventDefault();
				selectMedia(target.closest('[data-ra-media]'));
			} else if (target.closest('.ra-group__media-clear')) {
				event.preventDefault();
				var container = target.closest('[data-ra-media]');
				container.querySelector('.ra-group__media-id').value = '';
				container.querySelector('.ra-group__media-preview').innerHTML = '';
			}
		});

		// Keep the collapsed row header in step with the label field.
		group.addEventListener('input', function (event) {
			var row = event.target.closest('.ra-group__row');
			if (row) {
				syncLabel(row, group.getAttribute('data-label-key'));
			}
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('[data-ra-group]').forEach(bind);
	});
})();
