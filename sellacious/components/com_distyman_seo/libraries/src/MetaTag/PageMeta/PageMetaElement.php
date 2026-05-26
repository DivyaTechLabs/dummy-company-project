<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\MetaTag\PageMeta;

defined('_JEXEC') or die;

use JText;
use Sellacious\Config\ConfigHelper;

/**
 * Object containing information of meta element
 *
 * @since    2.4.6
 */
class PageMetaElement
{
	/**
	 * @var   string
	 *
	 * @since   2.4.6
	 */
	public $value;

	/**
	 * @var   string
	 *
	 * @since   2.4.6
	 */
	public $label;

	/**
	 * @var   string
	 *
	 * @since   2.4.6
	 */
	public $title;

	/**
	 * @var   integer
	 *
	 * @since   2.4.6
	 */
	public $is_default = 1;

	/**
	 * @var   string
	 *
	 * @since   2.4.6
	 */
	public $example;

	/**
	 * @param   array  $record  The record to bind to the object
	 *
	 * @since   2.4.6
	 */
	public function __construct($record = null)
	{
		if ($record)
		{
			$this->bind($record);
		}
	}

	/**
	 * Method to bind a record to the object
	 *
	 * @param   array  $record  Record to bind
	 *
	 * @return  void
	 *
	 * @since   2.4.6
	 */
	public function bind(array $record)
	{
		if ($record)
		{
			foreach ($record as $key => $value)
			{
				$this->__set($key, $value);
			}
		}
	}

	/**
	 * Setter method to disallow any invalid property name to be accessed
	 *
	 * @param   string  $name   The property name
	 * @param   mixed   $value  The new property value
	 *
	 * @return  void
	 *
	 * @since  2.4.6
	 */
	public function __set($name, $value)
	{
		switch ($name)
		{
			case 'title':
			case 'label':
				if ($value)
				{
					$this->$name = JText::_((string) $value);
				}
				break;
			case 'is_default':
				$this->$name = (int) $value == 0 ? 0 : 1;
				break;
			case 'value':
				$this->$name = (string) $value;
				break;
			case 'example':
				if ($value)
				{
					$this->example = (string) $value;
					$parts         = array_filter(explode('.', $this->example));

					// Set example using a config value, if available
					if (count($parts) == 2)
					{
						$config        = ConfigHelper::getInstance($parts[0]);
						$this->example = (string) $config->get($parts[1], '');
					}
				}
				break;
			default:
				// Do not set
				break;
		}
	}
}
