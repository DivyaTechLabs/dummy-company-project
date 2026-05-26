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
 * View class for a list of licenses.
 *
 * @since  3.0
 */
class SellaciousViewLicenses extends SellaciousViewList
{
	/** @var  string */
	protected $action_prefix = 'license';

	/** @var  string */
	protected $view_item = 'license';

	/** @var  string */
	protected $view_list = 'licenses';

	/** @var array */
	protected $lists = array();
}
