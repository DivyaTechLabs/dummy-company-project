<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Form\FormLock;

defined('_JEXEC') or die;

use Exception;
use RuntimeException;
use Sellacious\Config\ConfigHelper;

/**
 * Form field lock class
 *
 * @since   2.4.0
 */
class FormLock
{
	/**
	 * The component name
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $component;

	/**
	 * The lock context
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $context;

	/**
	 * Constructor
	 *
	 * @param   string  $component
	 * @param   string  $context
	 * @param   int     $id
	 *
	 * @since   2.4.0
	 */
	public function __construct($component, $context, $id = 0)
	{
		$this->component = $component;
		$this->context   = $id ? $context . '.' . $id : $context;
	}

	/**
	 * Method to set the form field lock
	 *
	 * @param   array  $value
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function set(array $value)
	{
		$config = ConfigHelper::getInstance($this->component, $this->context);

		$config->set('form_lock', $value);

		$config->store();
	}

	/**
	 * Method to get the form field lock
	 *
	 * @param   string  $key
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function get($key)
	{
		$config = ConfigHelper::getInstance($this->component, $this->context);

		return $config->get('form_lock.' . $key) === true;
	}

	/**
	 * Method to save the form field lock
	 *
	 * @return  array
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.0
	 */
	public function toArray()
	{
		$config = ConfigHelper::getInstance($this->component, $this->context);

		return $config->getArray('form_lock');
	}

	/**
	 * Method to get the form field lock
	 *
	 * @return  string
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.0
	 */
	public function toString()
	{
		return json_encode($this->toArray());
	}
}
