/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(document).ready($ => {

	$('input[name="form_lock"]').each(function () {
		const input = $(this)
		const form = input.closest('form')
		const value = Joomla.getOptions(`${form.attr('id')}.form_lock`) || {}

		input.val(JSON.stringify(value))

		form.find('[data-field-lock]').each(function () {
			const el = $(this)
			const key = el.data('field-lock')
			el.toggleClass('locked', value.hasOwnProperty(key) && value[key] === true)
		})

		form.on('click', '[data-field-lock]', function () {
			const el = $(this).toggleClass('locked')

			value[el.data('field-lock')] = el.is('.locked') ? true : undefined

			input.val(JSON.stringify(value))
		})
	})

});
