<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Config;

// No direct access
defined('_JEXEC') or die;

use Exception;
use JForm;
use Joomla\Registry\Registry;

/**
 * Class for configuration form
 *
 * @since   2.4.0
 */
class ConfigForm
{
	/**
	 * Base context of the configuration
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $context = 'com_sellacious';

	/**
	 * The context within the base context
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $subcontext;

	/**
	 * Config object instance
	 *
	 * @var   Config
	 *
	 * @since   2.4.0
	 */
	protected $config;

	/**
	 * @param   string  $subcontext  Context within the base context
	 * @param   string  $context     Base context
	 *
	 * @since   2.4.0
	 */
	public function __construct($subcontext, $context = 'com_sellacious')
	{
		$this->subcontext = (string) $subcontext;

		if ($context)
		{
			$this->context = (string) $context;
		}

		$this->config = ConfigHelper::getInstance($this->context, $this->subcontext);
	}

	/**
	 * Process an existing form to load fields for this config
	 *
	 * @param   JForm   $form   The form object
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  The name of the plugin group to import (defaults to "content").
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function processForm($form, $data, $group = 'content')
	{
		if (!$form instanceof JForm || !$this->subcontext)
		{
			return false;
		}

		$form->loadFile('setting/' . $this->subcontext);

		return true;
	}

	/**
	 * Process data on the config form
	 *
	 * @param   mixed  $data  The form data
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function processFormData(&$data)
	{
		// Do nothing
		return true;
	}

	/**
	 * Save config form data
	 *
	 * @param   array|object  $data  Data to save for the config
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function save($data)
	{
		$this->config->bind($data);

		return $this->config->store();
	}

	/**
	 * Get data saved for the configuration form
	 *
	 * @return  Registry
	 *
	 * @since   2.4.0
	 */
	public function getData()
	{
		return $this->config->getParams();
	}

	/**
	 * Get a configuration value.
	 *
	 * @param   string  $key      Registry path format identifier (e.g. 'user.category.default')
	 * @param   mixed   $default  Optional default value, returned if the internal value is null.
	 *
	 * @return  mixed  Value of entry or null
	 *
	 * @since   2.4.0
	 */
	public function getConfig($key, $default = null)
	{
		return $this->config->get($key, $default);
	}
}
