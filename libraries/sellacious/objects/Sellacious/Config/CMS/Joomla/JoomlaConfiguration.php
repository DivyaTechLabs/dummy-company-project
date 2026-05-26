<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Config\CMS\Joomla;

use Exception;
use JClientHelper;
use JConfig;
use JFile;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use JPath;
use JText;

defined('_JEXEC') or die;

/**
 * Abstract class for Joomla CMS configuration
 *
 * @since   2.5.3
 */
class JoomlaConfiguration
{
	/**
	 * Config store
	 *
	 * @var   Registry
	 *
	 * @since   2.5.3
	 */
	protected $config;

	/**
	 * Constructor
	 *
	 * @since   2.5.3
	 */
	public function __construct()
	{
		$cfg = null;

		if (class_exists('JConfig'))
		{
			$cfg = new JConfig;
			$cfg = ArrayHelper::fromObject($cfg);
		}

		$this->config = new Registry($cfg);
	}

	/**
	 * Set a single property value
	 *
	 * @param   string  $key
	 * @param   string  $value
	 *
	 * @return  static
	 *
	 * @since   2.5.3
	 */
	public function set($key, $value)
	{
		$this->config->set($key, $value);

		return $this;
	}

	/**
	 * Set an array of new property values
	 *
	 * @param   array  $values
	 *
	 * @return  static
	 *
	 * @since   2.5.3
	 */
	public function bind(array $values)
	{
		$this->config->loadArray($values);

		return $this;
	}

	/**
	 * Get a single property value
	 *
	 * @param   string  $key
	 * @param   string  $default
	 *
	 * @return  string
	 *
	 * @since   2.5.3
	 */
	public function get($key, $default)
	{
		return $this->config->get($key, $default);
	}

	/**
	 * Get an array of property values
	 *
	 * @return  array
	 *
	 * @since   2.5.3
	 */
	public function getAll()
	{
		return $this->config->toArray();
	}

	/**
	 * Method to save to Joomla configuration
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function save()
	{
		$file = JPATH_CONFIGURATION . '/configuration.php';
		$ftp  = JClientHelper::getCredentials('ftp', true);

		if (!$ftp['enabled'] && JPath::isOwner($file) && !JPath::setPermissions($file, '0644'))
		{
			throw new Exception(JText::_('COM_CONFIG_ERROR_CONFIGURATION_PHP_NOTWRITABLE'));
		}

		$configuration = $this->config->toString('PHP', array('class' => 'JConfig', 'closingtag' => false));

		if (!JFile::write($file, $configuration))
		{
			throw new Exception(JText::_('COM_CONFIG_ERROR_WRITE_FAILED'));
		}

		if (function_exists('opcache_invalidate'))
		{
			opcache_invalidate($file);
		}

		if (!$ftp['enabled'] && JPath::isOwner($file) && !JPath::setPermissions($file, '0444'))
		{
			throw new Exception(JText::_('COM_CONFIG_ERROR_CONFIGURATION_PHP_NOTUNWRITABLE'));
		}
	}
}
