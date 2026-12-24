/**
 * Přehled's search: the field and the section chips narrow the rows already in the document,
 * so it works offline and answers as the reader types. A row stays when every typed word is
 * in its name, section or place (maths.js, matchesQuery()) and its section is the pressed one.
 * Days left without a row are hidden and their chips fade. The choice is the reader's: a
 * background morph may bring new rows, so afterMorph() applies it again.
 */

import {setAttr, setText} from '../ui/dom.js';
import {countLabel, matchesQuery} from './maths.js';

export function setup(ctx) {
	const {root} = ctx;
	const field = () => root.querySelector('[data-pg-query]');
	const chips = () => Array.from(root.querySelectorAll('[data-pg-section]'));

	ctx.applyFind = () => {
		const input = field();
		if (!input) {
			return;
		}
		const query = input.value;
		const pressed = chips().find(chip => chip.getAttribute('aria-pressed') === 'true');
		const section = pressed ? pressed.dataset.pgSection : null;
		const active = query.trim() !== '' || section !== null;
		let found = 0;
		ctx.listDays('overview').forEach(day => {
			let shown = 0;
			day.querySelectorAll('.pl-item').forEach(item => {
				const text = () => Array.from(item.querySelectorAll('.pl-name, .pl-meta'), part => part.textContent).join(' ');
				const hit = !active || ((section === null || item.dataset.section === section) && matchesQuery(text(), query));
				item.hidden = !hit;
				shown += hit ? 1 : 0;
			});
			day.hidden = shown === 0;
			found += shown;
			const chip = root.querySelector('[data-pg-days="overview"] [data-pg-page="' + day.dataset.key + '"]');
			if (chip) {
				chip.toggleAttribute('data-empty', day.hidden);
			}
		});
		const status = root.querySelector('[data-pg-found]');
		if (status) {
			setText(status, active && found > 0 ? countLabel(found) : '');
		}
		const none = root.querySelector('[data-pg-none]');
		if (none) {
			none.hidden = !active || found > 0;
		}
		root.querySelectorAll('[data-pg-find-open]').forEach(button => {
			button.toggleAttribute('data-active', active);
		});
	};

	/** A section chip: pressed alone, or let go. */
	ctx.toggleSection = id => {
		chips().forEach(chip => {
			setAttr(chip, 'aria-pressed', String(chip.dataset.pgSection === id && chip.getAttribute('aria-pressed') !== 'true'));
		});
		ctx.applyFind();
	};

	/** The strip's magnifier: up to the field, ready to type. */
	ctx.openFind = () => {
		window.scrollTo(0, 0);
		const input = field();
		if (input) {
			input.focus({preventScroll: true});
		}
	};

	ctx.resetFind = () => {
		field().value = '';
		ctx.toggleSection(null);
		field().focus({preventScroll: true});
	};

	root.addEventListener('input', event => {
		if (event.target.matches('[data-pg-query]')) {
			ctx.applyFind();
		}
	});
	// the rows have answered already: Enter only puts the phone's keyboard away
	root.addEventListener('keydown', event => {
		if (event.key === 'Enter' && event.target.matches('[data-pg-query]')) {
			event.target.blur();
		}
	});
}
