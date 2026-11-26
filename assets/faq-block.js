/** SoraDigital SEO Optimizer: Gutenberg block "FAQ" (dynamic; rendered server-side by PHP). */
(function (blocks, element, components) {
	'use strict';
	if (!blocks || !element) {
		return;
	}
	var el = element.createElement;
	var TextControl = components ? components.TextControl : null;
	var TextareaControl = components ? components.TextareaControl : null;
	var Button = components ? components.Button : null;

	blocks.registerBlockType('sora-seo/faq', {
		title: 'FAQ — SoraDigital SEO Optimizer',
		icon: 'editor-help',
		category: 'widgets',
		description: 'Seksi FAQ dari daftar tanya/jawab. Otomatis menjadi schema FAQPage bila kolom FAQ meta box kosong.',
		supports: { html: false },
		attributes: {
			title: { type: 'string', default: 'Pertanyaan yang Sering Dicari' },
			items: { type: 'array', default: [] }
		},
		edit: function (props) {
			var items = props.attributes.items || [];

			function setItems(next) {
				props.setAttributes({ items: next });
			}
			function updateItem(index, key, value) {
				var next = items.slice();
				var item = { q: items[index].q || '', a: items[index].a || '' };
				item[key] = value;
				next[index] = item;
				setItems(next);
			}
			function addItem() {
				setItems(items.concat([{ q: '', a: '' }]));
			}
			function removeItem(index) {
				var next = items.slice();
				next.splice(index, 1);
				setItems(next);
			}
			function moveItem(index, delta) {
				var target = index + delta;
				if (target < 0 || target >= items.length) {
					return;
				}
				var next = items.slice();
				var tmp = next[index];
				next[index] = next[target];
				next[target] = tmp;
				setItems(next);
			}

			if (!TextControl || !TextareaControl || !Button) {
				return el(
					'div',
					{ className: 'sseo-faq-block-placeholder' },
					el('strong', null, 'FAQ — SoraDigital SEO Optimizer'),
					el('p', { style: { margin: '6px 0 0' } }, items.length + ' pasang tanya/jawab tersimpan di blok ini.')
				);
			}

			var children = [
				el(TextControl, {
					key: 'title',
					label: 'Judul seksi FAQ',
					value: props.attributes.title,
					onChange: function (value) {
						props.setAttributes({ title: value });
					}
				})
			];

			items.forEach(function (item, index) {
				children.push(
					el(
						'div',
						{
							key: 'item-' + index,
							style: {
								border: '1px solid #dcdcde',
								padding: '10px 12px',
								margin: '0 0 10px'
							}
						},
						el(TextareaControl, {
							label: 'Pertanyaan ' + (index + 1),
							value: item.q || '',
							rows: 2,
							onChange: function (value) {
								updateItem(index, 'q', value);
							}
						}),
						el(TextareaControl, {
							label: 'Jawaban ' + (index + 1),
							value: item.a || '',
							rows: 3,
							onChange: function (value) {
								updateItem(index, 'a', value);
							}
						}),
						el(
							'div',
							null,
							el(
								Button,
								{
									isSmall: true,
									onClick: function () {
										moveItem(index, -1);
									}
								},
								'Naik'
							),
							el(
								Button,
								{
									isSmall: true,
									onClick: function () {
										moveItem(index, 1);
									}
								},
								'Turun'
							),
							el(
								Button,
								{
									isSmall: true,
									isDestructive: true,
									onClick: function () {
										removeItem(index);
									}
								},
								'Hapus'
							)
						)
					)
				);
			});

			children.push(
				el(
					Button,
					{
						key: 'add',
						isSecondary: true,
						onClick: addItem
					},
					'+ Tambah pertanyaan'
				)
			);

			return el('div', { className: 'sseo-faq-block-editor' }, children);
		},
		save: function () {
			return null; // Dynamic block: rendered server-side.
		}
	});
})(window.wp.blocks, window.wp.element, window.wp.components);
