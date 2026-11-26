/** SoraDigital SEO Optimizer: QuickTags "HowTo" button (classic editor, Text tab). */
(function () {
	'use strict';
	if (typeof QTags !== 'undefined') {
		QTags.addButton(
			'sseo_howto',
			'HowTo',
			'[sora_howto]\nS: Langkah pertama\nIsi langkah pertama.\n\nS: Langkah kedua\nIsi langkah kedua.\n',
			'[/sora_howto]',
			null,
			'Sisipkan HowTo (SoraDigital SEO Optimizer)'
		);
	}
})();
