<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/**
 * Shoprule form view
 *
 * @since   2.4.0
 */
class SellaciousViewShopRule extends SellaciousViewForm
{
	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $action_prefix = 'shoprule';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_item = 'shoprule';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_list = 'shoprules';
}
