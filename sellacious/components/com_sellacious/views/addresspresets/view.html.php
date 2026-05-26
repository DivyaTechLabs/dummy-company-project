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
 * View class for a list of address presets.
 *
 * @since   2.4.0
 */
class SellaciousViewAddressPresets extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $action_prefix = 'addresspreset';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_item = 'addresspreset';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_list = 'addresspresets';
}
