/** SoraDigital SEO Optimizer: Gutenberg block "HowTo" (dynamic; rendered server-side by PHP). */
(function (blocks, element, components) {
	'use strict';
	if (!blocks || !element) {
		return;
	}
	var el = element.createElement;
	var TextControl = components ? components.TextControl : null;
	var TextareaControl = components ? components.TextareaControl : null;
	var Button = components ? components.Button : null;

	blocks.registerBlockType('sora-seo/howto', {
		title: 'HowTo — SoraDigital SEO Optimizer',
		icon: 'list-view',
		category: 'widgets',
		description: 'Seksi panduan langkah demi langkah. Otomatis menjadi schema HowTo dari badan artikel.',
		supports: { html: false },
		attributes: {
			title: { type: 'string', default: '' },
			description: { type: 'string', default: '' },
			steps: { type: 'array', default: [] }
		},
		edit: function (props) {
			var steps = props.attributes.steps || [];

			function setSteps(next) {
				props.setAttributes({ steps: next });
			}
			function updateStep(index, key, value) {
				var next = steps.slice();
				var step = { name: steps[index].name || '', text: steps[index].text || '' };
				step[key] = value;
				next[index] = step;
				setSteps(next);
			}
			function addStep() {
				setSteps(steps.concat([{ name: '', text: '' }]));
			}
			function removeStep(index) {
				var next = steps.slice();
				next.splice(index, 1);
				setSteps(next);
			}
			function moveStep(index, delta) {
				var target = index + delta;
				if (target < 0 || target >= steps.length) {
					return;
				}
				var next = steps.slice();
				var tmp = next[index];
				next[index] = next[target];
				next[target] = tmp;
				setSteps(next);
			}

			if (!TextControl || !TextareaControl || !Button) {
				return el(
					'div',
					{ className: 'sseo-howto-block-placeholder' },
					el('strong', null, 'HowTo — SoraDigital SEO Optimizer'),
					el('p', { style: { margin: '6px 0 0' } }, steps.length + ' langkah tersimpan di blok ini.')
				);
			}

			var children = [
				el(TextControl, {
					key: 'title',
					label: 'Judul panduan (kosong = judul post)',
					value: props.attributes.title,
					onChange: function (value) {
						props.setAttributes({ title: value });
					}
				}),
				el(TextareaControl, {
					key: 'description',
					label: 'Deskripsi (opsional)',
					value: props.attributes.description,
					rows: 2,
					onChange: function (value) {
						props.setAttributes({ description: value });
					}
				})
			];

			steps.forEach(function (step, index) {
				children.push(
					el(
						'div',
						{
							key: 'step-' + index,
							style: {
								border: '1px solid #dcdcde',
								padding: '10px 12px',
								margin: '0 0 10px'
							}
						},
						el(TextControl, {
							label: 'Nama langkah ' + (index + 1) + ' (kosong = "Langkah ' + (index + 1) + '")',
							value: step.name || '',
							onChange: function (value) {
								updateStep(index, 'name', value);
							}
						}),
						el(TextareaControl, {
							label: 'Isi langkah ' + (index + 1),
							value: step.text || '',
							rows: 3,
							onChange: function (value) {
								updateStep(index, 'text', value);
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
										moveStep(index, -1);
									}
								},
								'Naik'
							),
							el(
								Button,
								{
									isSmall: true,
									onClick: function () {
										moveStep(index, 1);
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
										removeStep(index);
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
						onClick: addStep
					},
					'+ Tambah langkah'
				)
			);

			return el('div', { className: 'sseo-howto-block-editor' }, children);
		},
		save: function () {
			return null; // Dynamic block: rendered server-side.
		}
	});
})(window.wp.blocks, window.wp.element, window.wp.components);
