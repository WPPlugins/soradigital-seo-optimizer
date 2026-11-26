/** SoraDigital SEO Optimizer: QuickTags "Recipe" button (classic editor, Text tab). */
(function () {
	'use strict';
	if (typeof QTags !== 'undefined') {
		QTags.addButton(
			'sseo_recipe',
			'Recipe',
			'[sora_recipe]\nBahan:\nBahan pertama\nBahan kedua\n\nLangkah:\nS: Langkah pertama\nIsi langkah pertama.\n',
			'[/sora_recipe]',
			null,
			'Sisipkan Recipe (SoraDigital SEO Optimizer)'
		);
	}
})();
