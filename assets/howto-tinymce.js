/** SoraDigital SEO Optimizer: TinyMCE "HowTo" button (classic editor). */
(function () {
	'use strict';
	if (typeof tinymce === 'undefined') {
		return;
	}
	var snippet = '[sora_howto]\nS: Langkah pertama\nIsi langkah pertama.\n\nS: Langkah kedua\nIsi langkah kedua.\n[/sora_howto]';
	tinymce.PluginManager.add('sseo_howto', function (editor) {
		editor.addButton('sseo_howto', {
			text: 'HowTo',
			tooltip: 'Sisipkan HowTo (SoraDigital SEO Optimizer)',
			onclick: function () {
				editor.insertContent(snippet);
			}
		});
		editor.addMenuItem('sseo_howto', {
			text: 'HowTo (SoraDigital SEO Optimizer)',
			context: 'insert',
			onclick: function () {
				editor.insertContent(snippet);
			}
		});
	});
})();
