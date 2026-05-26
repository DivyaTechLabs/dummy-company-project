<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Message;

// no direct access.
defined('_JEXEC') or die;

use SellaciousHelper;

/**
 * Base Class for Message Reference
 *
 * @since   2.4.0
 */
abstract class AbstractReference
{
	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $value;

	/**
	 * @var  SellaciousHelper
	 *
	 * @since   2.4.0
	 */
	protected $helper;

	/**
	 * AbstractReference constructor.
	 *
	 * @param   string  $value
	 *
	 * @since   2.4.0
	 */
	public function __construct($value)
	{
		$this->value   = $value;
		$this->helper  = SellaciousHelper::getInstance();
	}

	/**
	 * Method to get message reference as text
	 *
	 * @return   string
	 *
	 * @since    2.4.0
	 */
	abstract public function asText();
}
