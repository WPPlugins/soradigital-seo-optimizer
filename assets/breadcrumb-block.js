/** SoraDigital SEO Optimizer: Gutenberg block "Breadcrumb" (dynamic; rendered server-side by PHP). */
(function (blocks, element) {
	'use strict';
	if (!blocks || !element) {
		return;
	}
	blocks.registerBlockType('sora-seo/breadcrumb', {
		title: 'Breadcrumb — SoraDigital SEO Optimizer',
		icon: 'arrow-right-alt2',
		category: 'widgets',
		description: 'Breadcrumb trail for the current post, built from the same trail as the BreadcrumbList schema.',
		supports: { html: false },
		attributes: {
			separator: { type: 'string', default: '' },
			homeLabel: { type: 'string', default: '' }
		},
		edit: function () {
			return element.createElement(
				'div',
				{ className: 'sseo-breadcrumb-block-placeholder' },
				element.createElement('strong', null, 'Breadcrumb — SoraDigital SEO Optimizer'),
				element.createElement(
					'p',
					{ style: { margin: '6px 0 0' } },
					'The breadcrumb trail will appear here (built automatically for the current post).'
				)
			);
		},
		save: function () {
			return null; // Dynamic block: rendered server-side.
		}
	});
})(window.wp.blocks, window.wp.element);
