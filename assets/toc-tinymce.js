/** SoraDigital SEO Optimizer: TinyMCE "TOC" button (classic editor). */
(function () {
	'use strict';
	if (typeof tinymce === 'undefined') {
		return;
	}
	tinymce.PluginManager.add('sseo_toc', function (editor) {
		editor.addButton('sseo_toc', {
			text: 'TOC',
			tooltip: 'Sisipkan Daftar Isi (SoraDigital SEO Optimizer)',
			onclick: function () {
				editor.insertContent('[sora_toc]');
			}
		});
		editor.addMenuItem('sseo_toc', {
			text: 'Daftar Isi (SoraDigital SEO Optimizer)',
			context: 'insert',
			onclick: function () {
				editor.insertContent('[sora_toc]');
			}
		});
	});
})();
