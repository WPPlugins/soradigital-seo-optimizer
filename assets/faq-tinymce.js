/** SoraDigital SEO Optimizer: TinyMCE "FAQ" button (classic editor). */
(function () {
	'use strict';
	if (typeof tinymce === 'undefined') {
		return;
	}
	var snippet = '[sora_faq]\nQ: Tulis pertanyaan?\nA: Tulis jawaban.\n[/sora_faq]';
	tinymce.PluginManager.add('sseo_faq', function (editor) {
		editor.addButton('sseo_faq', {
			text: 'FAQ',
			tooltip: 'Sisipkan FAQ (SoraDigital SEO Optimizer)',
			onclick: function () {
				editor.insertContent(snippet);
			}
		});
		editor.addMenuItem('sseo_faq', {
			text: 'FAQ (SoraDigital SEO Optimizer)',
			context: 'insert',
			onclick: function () {
				editor.insertContent(snippet);
			}
		});
	});
})();
