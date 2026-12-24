/**
 * The offline page's retry (templates/offline.twig): the worker answers a page it never
 * stored with that page on the address that was asked for, so trying again is a reload. The
 * button does it on a tap, and the page does it by itself once the phone is back online.
 */

document.addEventListener('click', event => {
	if (event.target.closest && event.target.closest('[data-retry]')) {
		location.reload();
	}
});

window.addEventListener('online', () => {
	const button = document.querySelector('[data-retry]');
	const screen = button && button.closest('[data-screen]');
	if (button && !(screen && screen.hidden)) {
		location.reload();
	}
});
