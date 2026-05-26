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
	$('.measurement-wrapper').each((i, el) => {
		const arg = $(el).data('units') || {};
		const val = $(el).data('value');

		/** @namespace  VueSelect.VueSelect */
		new Vue({
			el,
			components: {
				'v-select': VueSelect.VueSelect
			},
			data() {
				const opts = typeof arg === 'object' ? arg : {};
				const units = Object.values(opts);

				const m = /^([+-]?[\d.]*\d+) (.+)$/.exec(val);
				const [, number, name] = m && m.length === 3 ? m : [null, '', ''];

				const unit = typeof opts[name] === 'undefined' ? {name: '', label: ''} : {name, label: opts[name].label};

				return {number, unit, units}
			},
			computed: {
				value() {
					return +this.number > 0 && this.unit.name !== '' ? `${+this.number} ${this.unit.name}`.trim() : ''
				}
			},
			methods: {
				setUnit(value) {
					this.unit = value;
				}
			}
		});
	});
});
