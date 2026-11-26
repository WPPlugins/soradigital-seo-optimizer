/** SoraDigital SEO Optimizer: QuickTags "FAQ" button (classic editor, Text tab). */
(function () {
	'use strict';
	if (typeof QTags !== 'undefined') {
		QTags.addButton(
			'sseo_faq',
			'FAQ',
			'[sora_faq]\nQ: Tulis pertanyaan?\nA: Tulis jawaban.\n',
			'[/sora_faq]',
			null,
			'Sisipkan FAQ (SoraDigital SEO Optimizer)'
		);
	}
})();
