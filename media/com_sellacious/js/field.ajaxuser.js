/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
(function ($) {
	const load = el => {
		let data = {}
		const token = Joomla.getOptions('csrf.token')
		const multiple = !!$(el).attr('multiple');
		const input = $(el).closest('.jff-ajaxuser-container').find('.jff-ajaxuser-input')
		const label = $(el).closest('.jff-ajaxuser-container').find('.jff-ajaxuser-text')

		data[token] = 1

		$.ajax({
			url: 'index.php?option=com_sellacious&task=user.getUserAjax',
			type: 'POST',
			dataType: 'json',
			cache: false,
			data: {...data, key: 'email', value: el.value, multiple: multiple},
			beforeSend() {
				label.html('<i class="fa fa-spin fa-spinner"></i> Loading…').css('color', 'blue')
			},
			success(r) {
				if (r.success) {
					if (multiple) {
						let values = [];
						let html = [];

						$(r.data).each(function (key, item) {
							const {id, name, username} = item;
							values.push(id);
							html.push(`${name} (${username})`);
						});

						input.val(values.join(',')).trigger('change');
						label.html(html.join(',&nbsp;')).css('color', '')
					} else {
						const {id, name, username} = r.data;
						input.val(id).trigger('change');
						label.text(`${name} (${username})`).css('color', '')
					}
				} else {
					input.val('');
					label.text(r.message).css('color', 'red')
				}
			},
			error() {
				label.text('Loading failed. Try again…').css('color', 'red')
			}
		});
	}

	$(document).on('input', '.jff-ajaxuser-ui', e => {
		let t = $(e.target).data('jff-ajaxuser-defer')
		if (t) clearTimeout(t)
		$(e.target).data('jff-ajaxuser-defer', setTimeout(() => load(e.target), 500))
	})
})(jQuery);
