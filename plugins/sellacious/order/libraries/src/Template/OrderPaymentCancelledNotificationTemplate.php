<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Template;

// No access
defined('_JEXEC') or die;

/**
 * @package  Sellacious\Template
 *
 * @since    2.6.0
 */
class OrderPaymentCancelledNotificationTemplate extends OrderNotificationTemplate
{
	/**
	 * Method to get the name of this template object. Must be unique for each context
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	public function getName(): string
	{
		return 'order_payment_cancelled';
	}
}
