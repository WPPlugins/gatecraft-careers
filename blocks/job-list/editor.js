/* Job list block: the editor shows the real list from the server; there is nothing to set. */
(function (blocks, element, blockEditor, serverSideRender) {
	'use strict';
	var el = element.createElement;
	blocks.registerBlockType('gatecraft-careers/job-list', {
		edit: function () {
			return el('div', blockEditor.useBlockProps(), el(serverSideRender, { block: 'gatecraft-careers/job-list' }));
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.serverSideRender);
