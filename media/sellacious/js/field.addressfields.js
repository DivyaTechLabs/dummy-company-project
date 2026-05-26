/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */

/** @var  Vue */

Vue.filter('t', str => Joomla.JText._(str, str));

Vue.use('draggable')

let addressFieldMixins = {
	props: ['field', 'id'],
}

Vue.component('field-text', {
	template: '#vue-address-field-text',
	mixins: [addressFieldMixins],
})

Vue.component('field-address', {
	template: '#vue-address-field-address',
	mixins: [addressFieldMixins],
	data: function () {
		return {
			showEditor: false,
		}
	},
	methods: {

	}
})

Vue.component('field-location', {
	template: '#vue-address-field-location',
	mixins: [addressFieldMixins],
	data: function () {
		return {
			showEditor: false,
		}
	},
})

Vue.component('field-context', {
	template: '#vue-address-field-context',
	mixins: [addressFieldMixins],
	data: function () {
		return {
			showEditor: false,
		}
	},
})

Vue.component('field-radio', {
	template: '#vue-address-field-radio',
	mixins: [addressFieldMixins],
	data: function () {
		return {

		}
	}
})

const initAddressFields = (el, info, fields) => new Vue({
	el,
	data: function () {
		return {
			fields,
			id: info.id,
			name: info.name,
			show_lang_keys: info.show_lang_keys,
			disable_drag: info.disable_drag,
			disable_rename: info.disable_rename,
		}
	},
	mounted: function () {

	},
	computed: {
		output: function () {
			let thisOutput = [];
			this.fields.forEach(field => {
				thisOutput.push({
					label: field.label,
					labelValue: field.labelValue,
					name: field.name,
					lines: field.lines,
					line2: field.line2,
					line3: field.line3,
					separator: field.separator,
					show: field.show,
					textOnly: field.textOnly,
					options: field.options ? field.options : []
				})
			})
			return JSON.stringify(thisOutput)
		}
	},
	methods: {
		t: function (text) {
			const translate = Vue.filter('t');
			return (translate(text));
		}
	}
});

(function ($) {
	$(document).ready(function () {
		const elements = $('.addressfields');
		elements.each((i, el) => {
			const fields   = $(el).data('fields')
			const info     = $(el).data('info')
			initAddressFields(el, info, fields)
		});

		$(document).on('click', '.field-status',function (){
			$('.address-lang-key').each(function(){
				adjustHeights($(this));
			});
		});
	});

	function adjustHeights($element) {
		var fieldClass = $element.data('field-class');
		var height = $('.address-fields-section .' + fieldClass).outerHeight();

		$element.css('height', height + 'px');
	}

	$(window).load(function (){
		$('.address-lang-key').each(function(){
			adjustHeights($(this));
		});
	});
})(jQuery);
