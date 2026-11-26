/** SoraDigital SEO Optimizer: TinyMCE "Recipe" button (classic editor). */
(function () {
	'use strict';
	if (typeof tinymce === 'undefined') {
		return;
	}
	var snippet = '[sora_recipe]\nBahan:\nBahan pertama\nBahan kedua\n\nLangkah:\nS: Langkah pertama\nIsi langkah pertama.\n[/sora_recipe]';
	tinymce.PluginManager.add('sseo_recipe', function (editor) {
		editor.addButton('sseo_recipe', {
			text: 'Recipe',
			tooltip: 'Sisipkan Recipe (SoraDigital SEO Optimizer)',
			onclick: function () {
				editor.insertContent(snippet);
			}
		});
		editor.addMenuItem('sseo_recipe', {
			text: 'Recipe (SoraDigital SEO Optimizer)',
			context: 'insert',
			onclick: function () {
				editor.insertContent(snippet);
			}
		});
	});
})();
