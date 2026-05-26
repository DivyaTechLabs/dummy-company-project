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
	$('.email-user-container').each((i, el) => {
		const re = /^(([^<>()[\]\\.,;:\s@"]+(\.[^<>()[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
		const element = document.getElementById(`${el.id}_args`);
		const args = JSON.parse(element.innerText) || {};

		const items = args.items || [];

		items.forEach(item => item.valid = re.test(item.email))

		new Vue({
			el,
			data() {
				items.length || items.push({email: '', name: '', valid: false});
				return {
					items
				}
			},
			methods: {
				add() {
					this.items.push({email: '', name: '', valid: false});
				},
				remove(i) {
					this.items.splice(i, 1)
				},
				validate(i) {
					this.items[i].valid = re.test(this.items[i].email);
				}
			}
		});
	});

	document.formvalidator.setHandler('field_email_user', function(value, element) {
		return !$(element).hasClass('invalid');
	});
});
