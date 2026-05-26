<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\CustomField;

// no direct access.
defined('_JEXEC') or die;

use Exception;
use SellaciousHelper;

/**
 * Abstract class for loading list of custom fields
 *
 * @since   2.4.0
 */
abstract class AbstractCustomFieldCollection
{
	/**
	 * @var   CustomField[]
	 *
	 * @since  2.4.0
	 */
	protected $items = array();

	/**
	 * @var   SellaciousHelper
	 *
	 * @since   2.4.0
	 */
	protected $helper;

	/**
	 * @throws   Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct()
	{
		$this->helper = SellaciousHelper::getInstance();
	}

	/**
	 * Get list of custom fields, load first if its not already loaded
	 *
	 * @return   CustomField[]
	 *
	 * @since   2.4.0
	 */
	public function getList()
	{
		if (!$this->items)
		{
			$this->loadList();
		}

		return $this->items;
	}

	/**
	 * Reset the custom fields list
	 *
	 * @since version
	 */
	public function reset()
	{
		$this->items = array();
	}

	/**
	 * Load list of custom fields
	 *
	 * @since   2.4.0
	 */
	abstract protected function loadList();
}
