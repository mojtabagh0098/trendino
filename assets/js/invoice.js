/* Print the invoice as soon as its fonts and pictures are ready, and again on request. */
(() => {
	'use strict';

	document.querySelector('[data-print]').addEventListener('click', () => window.print());

	window.addEventListener('load', async () => {
		await document.fonts.ready;
		window.print();
	});
})();
