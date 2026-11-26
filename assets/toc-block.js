/** SoraDigital SEO Optimizer: Gutenberg block "TOC" (dynamic; rendered server-side by PHP). */
(function (blocks, element) {
	'use strict';
	if (!blocks || !element) {
		return;
	}
	blocks.registerBlockType('sora-seo/toc', {
		title: 'Daftar Isi (TOC) — SoraDigital SEO Optimizer',
		icon: 'list-view',
		category: 'widgets',
		description: 'Daftar isi otomatis dari subjudul H2/H3 post ini.',
		supports: { html: false },
		edit: function () {
			return element.createElement(
				'div',
				{ className: 'sseo-toc-block-placeholder' },
				element.createElement('strong', null, 'Daftar Isi — SoraDigital SEO Optimizer'),
				element.createElement(
					'p',
					{ style: { margin: '6px 0 0' } },
					'Daftar Isi akan tampil di sini (dibangun otomatis dari subjudul H2/H3).'
				)
			);
		},
		save: function () {
			return null; // Dynamic block: rendered server-side.
		}
	});
})(window.wp.blocks, window.wp.element);
