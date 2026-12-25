/**
 * Domů from the event's start: the date heading, read on the Prague calendar, so it turns at
 * Prague's midnight on any phone.
 */

import {pragueParts} from '../ui/clock.js';

// "Pátek 21. 5." on the Prague calendar, as HomeModel::todayLabel()
const WEEKDAYS = ['Neděle', 'Pondělí', 'Úterý', 'Středa', 'Čtvrtek', 'Pátek', 'Sobota'];

export function dateLabel(nowMs) {
	const today = pragueParts(nowMs);
	const weekday = new Date(Date.UTC(Number(today.year), Number(today.month) - 1, Number(today.day))).getUTCDay();

	return WEEKDAYS[weekday] + ' ' + Number(today.day) + '. ' + Number(today.month) + '.';
}

export function drawHomeDate(nowMs) {
	const text = dateLabel(nowMs);
	document.querySelectorAll('[data-home-date]').forEach(heading => {
		if (heading.textContent !== text) {
			heading.textContent = text;
		}
	});
}
