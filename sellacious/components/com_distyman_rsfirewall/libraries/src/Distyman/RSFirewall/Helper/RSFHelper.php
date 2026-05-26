<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Distyman\RSFirewall\Helper;

// No direct access
defined('_JEXEC') or die;

use JModelLegacy;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use JTable;

/**
 * Helper for common methods related to RSFirewall component
 *
 * @since   2.4.0
 */
class RSFHelper
{
	/**
	 * Check if RSFirewall component is enabled
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public static function isEnabled()
	{
		static $rsfEnabled = null;

		if (!isset($rsfEnabled))
		{
			$rsfEnabled = ComponentHelper::isEnabled('com_rsfirewall');
		}

		return $rsfEnabled;
	}

	/**
	 * Include RSFirewall dependencies only once
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function loadDependencies()
	{
		static $loaded = false;

		if (!$loaded && static::isEnabled())
		{
			require_once JPATH_ADMINISTRATOR . '/components/com_rsfirewall/helpers/config.php';
			require_once JPATH_ADMINISTRATOR . '/components/com_rsfirewall/helpers/adapters/input.php';
			require_once JPATH_ADMINISTRATOR . '/components/com_rsfirewall/helpers/ip/ip.php';
			require_once JPATH_ADMINISTRATOR . '/components/com_rsfirewall/helpers/geoip/geoip.php';
			require_once JPATH_ADMINISTRATOR . '/components/com_rsfirewall/helpers/log.php';

			JTable::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_rsfirewall/tables');
			JModelLegacy::addIncludePath(JPATH_SELLACIOUS . '/components/com_distyman_rsfirewall/models');
			JModelLegacy::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_rsfirewall/models');

			$loaded = true;
		}
	}

	/**
	 * Load languages required for RSFirewall only once
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function loadLanguages()
	{
		static $loaded = false;

		if (!$loaded)
		{
			$language = Factory::getLanguage();

			$language->load('com_distyman_rsfirewall', JPATH_SELLACIOUS . '/components/com_distyman_rsfirewall');
			$language->load('com_rsfirewall', JPATH_ADMINISTRATOR);
			$language->load('com_rsfirewall', JPATH_SITE);

			$loaded = true;
		}
	}
}
