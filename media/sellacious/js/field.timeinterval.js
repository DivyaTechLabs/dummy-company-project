/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

/** @var  Vue */
jQuery(document).ready($ => {

	const intervals = {
		second: Joomla.JText._('JPERIOD_SECONDS'),
		minute: Joomla.JText._('JPERIOD_MINUTES'),
		hour: Joomla.JText._('JPERIOD_HOURS'),
		day: Joomla.JText._('JPERIOD_DAYS'),
		week: Joomla.JText._('JPERIOD_WEEKS'),
		month: Joomla.JText._('JPERIOD_MONTHS'),
		year: Joomla.JText._('JPERIOD_YEARS'),
	};

	/** @namespace  VueSelect.VueSelect */
	$('.timeinterval-wrapper').each((i, el) => {
		const arg = $(el).data('periods') || '';
		const val = $(el).data('value');

		new Vue({
			el,
			components: {
				'v-select': VueSelect.VueSelect
			},
			data() {
				let periods = [];

				if (arg === '') {
					for (const name in intervals) {
						if (intervals.hasOwnProperty(name)) {
							periods.push({label: intervals[name], name})
						}
					}
				} else {
					arg.split(',').forEach(i => {
						if (typeof intervals[i] !== 'undefined') periods.push({label: intervals[i], name: i});
					});
				}

				const m = /^([1-9]\d*) (day|week|month|year)s?$/.exec(val);
				const [, number, name] = m && m.length === 3 ? m : [null, 30, 'day'];

				return {number, period: {name, label: intervals[name]}, periods}
			},
			computed: {
				value() {
					return `${this.number} ${this.period.name}`;
				}
			},
			methods: {
				setPeriod(value) {
					this.period = value;
				}
			}
		});
	});
});
