/**
 * Můj program on Domů: every one of the participant's programmes is a card carrying its
 * instants. The server (HomeModel) already shows the running one and the next two, each with
 * its lead line, and hides the rest; this script redoes that pick and those lines by the
 * device clock, so a stored or long-open page stays right. The times are the server's (data-time, data-until: Prague wall-clock), so a phone in another
 * zone still reads the event's own.
 */

import {pragueDay} from '../ui/clock.js';
import {daysUntil} from './countdown.js';

export const NEXT_SHOWN = 3;
const HOUR = 3600000;

// the weekday in short, as Programs\Times::dayLabel() names it
const SHORT_DAYS = ['ne', 'po', 'út', 'st', 'čt', 'pá', 'so'];

/** What a start on another day than today is prefixed with: "Zítra ", "ne 13. 6. ", '' for today. */
export function dayPrefix(startMs, nowMs) {
	const day = pragueDay(startMs);
	const ahead = daysUntil(day, nowMs);
	if (ahead <= 0) {
		return '';
	}
	if (ahead === 1) {
		return 'Zítra ';
	}
	const [year, month, date] = day.split('-').map(Number);

	return SHORT_DAYS[new Date(Date.UTC(year, month - 1, date)).getUTCDay()] + ' ' + date + '. ' + month + '. ';
}

/** The lead line of a card ({start, end, time, until, location}: a card's dataset) at nowMs. */
export function nextLead(card, nowMs) {
	const place = card.location ? ' · ' + card.location : '';
	const start = Date.parse(card.start);
	if (start <= nowMs) {
		return 'Právě · ' + card.until + place;
	}
	if (start - nowMs <= HOUR) {
		return 'Za ' + Math.ceil((start - nowMs) / 60000) + ' min · ' + card.time + place;
	}

	return dayPrefix(start, nowMs) + card.time + place;
}

/** How much of a programme is gone at nowMs, in whole percent, as HomeModel::done(). */
export function done(card, nowMs) {
	const start = Date.parse(card.start);
	const length = Date.parse(card.end) - start;

	return length <= 0 ? 0 : Math.floor((100 * Math.min(Math.max(nowMs - start, 0), length)) / length);
}

/** The indexes of the cards shown at nowMs: those not yet over, in order, at most limit. */
export function shownCards(cards, nowMs, limit) {
	const shown = [];
	cards.forEach((card, index) => {
		if (shown.length < limit && Date.parse(card.end) > nowMs) {
			shown.push(index);
		}
	});

	return shown;
}

export function drawNextUp(nowMs) {
	document.querySelectorAll('[data-next-up]').forEach(box => {
		const cards = Array.from(box.querySelectorAll('.next-card'));
		const data = cards.map(card => card.dataset);
		const shown = shownCards(data, nowMs, NEXT_SHOWN);
		cards.forEach((card, index) => {
			const show = shown.includes(index);
			if (show) {
				const lead = card.querySelector('[data-next-lead]');
				const text = nextLead(card.dataset, nowMs);
				if (lead && lead.textContent !== text) {
					lead.textContent = text;
				}
				const bar = card.querySelector('[data-next-progress]');
				const share = done(card.dataset, nowMs) + '%';
				if (bar && bar.style.getPropertyValue('--done') !== share) {
					bar.style.setProperty('--done', share);
				}
			}
			const running = show && Date.parse(card.dataset.start) <= nowMs;
			if (card.hasAttribute('data-running') !== running) {
				card.toggleAttribute('data-running', running);
			}
			if (card.hidden === show) {
				card.hidden = !show;
			}
		});
		if (box.hidden !== (shown.length === 0)) {
			box.hidden = shown.length === 0;
		}
	});
}
