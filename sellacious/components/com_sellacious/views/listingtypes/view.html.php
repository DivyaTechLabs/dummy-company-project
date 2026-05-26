<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/**
 * View class for a list of Sellacious.
 *
 * @since  2.4.0
 */
class SellaciousViewListingtypes extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $action_prefix = 'listingtype';

	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $view_item = 'listingtype';

	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $view_list = 'listingtypes';

	/**
	 * @var  bool
	 *
	 * @since  2.4.0
	 */
	protected $is_nested = true;
}
