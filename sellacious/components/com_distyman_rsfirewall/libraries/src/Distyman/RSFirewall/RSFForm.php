<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Distyman\RSFirewall;

// No direct access
defined('_JEXEC') or die;

use Distyman\RSFirewall\Helper\RSFHelper;
use Distyman\RSFirewall\Traits\ConfigTrait;
use JForm;
use JFormHelper;
use JHtml;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Registry\Registry;
use JTable;
use JText;
use Sellacious\Config\ConfigHelper;
use stdClass;

/**
 * Class for processing RSFirewall form fields on Security settings page
 *
 * @since   2.4.0
 */
class RSFForm
{
	use ConfigTrait;

	/**
	 * Prepare RSForm config fields on the form
	 *
	 * @param   JForm  $form  Form object
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function prepareForm(JForm $form)
	{
		$obj = new self;

		$form->loadFile('country_blocking');
		$form->loadFile('backend_password');
		$form->loadFile('active_scanner');
		$form->loadFile('lockdown');
		$form->loadFile('logging_utility');

		if (RSFHelper::isEnabled())
		{
			$form->removeGroup('rsf_error_messages');

			$obj->loadDependencies();

			// Process GeoIP country blocking fields
			$geoIP   = new GeoIP;
			$blocked = $obj->getRSFConfigValue('blocked_countries');
			$class   = in_array('US', $blocked) ? 'alert alert-danger us-country-blocked' : 'alert alert-danger us-country-blocked hidden';

			$form->setFieldAttribute('geoip_us_country_blocked', 'class', $class, 'com_rsfirewall');

			// Add Download GeoIP database button
			$btnHtml = '<button type="button" class="btn btn-primary" onclick="RSFirewall.GeoIPDownload(this)">';
			$btnHtml .= '<i class="icon-refresh"></i>&nbsp;' . JText::_('COM_RSFIREWALL_DOWNLOAD_GEOIP_DB_LITE') . '</button>';

			$form->setFieldAttribute('geoip_download', 'description', $btnHtml, 'com_rsfirewall');

			// Process GeoIP note fields
			if (!$geoIP->isAvailable())
			{
				$form->setFieldAttribute('blocked_continents', 'disabled', true, 'com_rsfirewall');
				$form->setFieldAttribute('blocked_countries_checkall', 'disabled', true, 'com_rsfirewall');
				$form->setFieldAttribute('blocked_countries', 'disabled', true, 'com_rsfirewall');

				$form->removeField('geoip_available_note', 'com_rsfirewall');
				$form->removeField('geoip_old_note', 'com_rsfirewall');
			}
			elseif ($geoIP->isOld())
			{
				$desc = JText::sprintf('COM_RSFIREWALL_GEOIP_DB_UPDATE_INSTRUCTIONS', $geoIP->getLastModified());

				$form->removeField('geoip_available_note', 'com_rsfirewall');
				$form->removeField('geoip_unavailable_note', 'com_rsfirewall');
				$form->setFieldAttribute('geoip_old_note', 'description', $desc, 'com_rsfirewall');
			}
			else
			{
				$form->removeField('geoip_unavailable_note', 'com_rsfirewall');
				$form->removeField('geoip_old_note', 'com_rsfirewall');
				$form->removeField('geoip_download', 'com_rsfirewall');
			}

			// Process Active Scanner notices
			if ($obj->getRSFConfigValue('active_scanner_status', false))
			{
				$form->removeField('active_scanner_disabled', 'com_rsfirewall');
			}
			else
			{
				$form->removeField('active_scanner_enabled', 'com_rsfirewall');
			}

			// Process backend password notices
			if ($obj->getRSFConfigValue('backend_password'))
			{
				$form->removeField('backend_password_missing', 'com_rsfirewall');
			}
			else
			{
				$form->removeField('backend_password_set', 'com_rsfirewall');
			}

			$cfg = ConfigHelper::getInstance('com_sellacious', 'security');

			if ($cfg->get('sellacious_password.password'))
			{
				$form->removeField('password_missing', 'sellacious_password');
			}
			else
			{
				$form->removeField('password_missing', 'sellacious_password');
			}

			if (PluginHelper::isEnabled('captcha', 'recaptcha'))
			{
				$form->removeField('recaptcha_v2_disabled_note', 'com_rsfirewall');
			}
		}
		else
		{
			$form->removeGroup('com_rsfirewall');
			$form->removeGroup('sellacious_password');
		}
	}

	/**
	 * Prepare form data with RSFirewall configurations
	 *
	 * @param   stdClass  $data  Form data
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function prepareData($data)
	{
		$obj = new self;

		if (RSFHelper::isEnabled())
		{
			$config = $obj->getRSFConfig();

			if (!isset($data->com_rsfirewall))
			{
				$data->com_rsfirewall = new stdClass;
			}

			foreach ($config->getData() as $key => $value)
			{
				if ($key == 'backend_password')
				{
					continue;
				}

				$data->com_rsfirewall->$key = $value;
			}

			unset($data->sellacious_password->password);
		}
	}

	/**
	 * Save RSFirewall config data to its component
	 *
	 * @param   Registry  $registry  Form submitted data converted to Registry object
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function save($registry)
	{
		$obj    = new self;
		$config = $registry->extract('com_rsfirewall');

		if (!RSFHelper::isEnabled() || !$config)
		{
			return;
		}

		$data = $config->toArray();

		if (!$data)
		{
			return;
		}

		$config = $obj->getRSFConfig();

		if (isset($data['backend_password']))
		{
			if (strlen($data['backend_password']))
			{
				$data['backend_password'] = md5($data['backend_password']);
			}
			else
			{
				// Do not save the blank password
				unset($data['backend_password']);
			}
		}

		// Process monitor files, only if there is a change in value
		if ($config->get('monitor_files') != $data['monitor_files'])
		{
			$obj->saveMonitorFiles($data['monitor_files']);
		}

		// Each key-value pair has its own row in RsFirewall config table
		foreach ($data as $key => $value)
		{
			$config->set($key, $value);
		}

		// Save empty values if no checkboxes are checked
		if (!isset($data['blocked_countries']))
		{
			$config->set('blocked_countries', []);
		}

		if (!isset($data['blocked_continents']))
		{
			$config->set('blocked_continents', []);
		}
	}

	/**
	 * Save files to monitor on RSFirewall config
	 *
	 * @param   array  $files  List of files
	 *
	 * @return  void
	 *
	 * @since  2.4.0
	 */
	protected function saveMonitorFiles($files)
	{
		JTable::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_rsfirewall/tables');

		// Cleanup the table
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->delete('#__rsfirewall_hashes')
			->where($db->qn('type') . '=' . $db->q('protect'));

		$db->setQuery($query)->execute();

		// Save new values
		$values = explode("\n", str_replace(array("\r\n", "\r"), "\n", $files));

		foreach ($values as $value)
		{
			$value = trim($value);

			if (!file_exists($value) || !is_readable($value))
			{
				continue;
			}

			$table = JTable::getInstance('Hashes', 'RsfirewallTable');

			$array = array(
				'id'   => null,
				'file' => $value,
				'hash' => md5_file($value),
				'type' => 'protect',
				'flag' => '',
				'date' => Factory::getDate()->toSql()
			);

			$table->bind($array);
			$table->store();
		}
	}

	/**
	 * Load RSFirewall component dependencies, if applicable
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadDependencies()
	{
		static $loaded = false;

		if (!$loaded)
		{
			JText::script('COM_RSFIREWALL_GEOIP_DB_TRY_TO_DOWNLOAD_MANUALLY');
			JText::script('COM_RSFIREWALL_GEOIP_DB_CANNOT_DOWNLOAD');
			JText::script('COM_RSFIREWALL_GEOIP_DB_CANNOT_DOWNLOAD_CONTINUED');
			JText::script('COM_RSFIREWALL_DOWNLOAD_GEOIP_SERVER_ERROR');
			JText::script('COM_DISTYMAN_RSFIREWALL_BACKEND_CONFIG_PASSWORD_EXAMPLE');

			Factory::getDocument()->addScriptOptions('jpath_sellacious_dir', JPATH_SELLACIOUS_DIR);

			JFormHelper::addFieldPath(JPATH_ADMINISTRATOR . '/components/com_rsfirewall/models/fields');

			JHtml::_('jquery.framework');
			JHtml::_('script', 'com_rsfirewall/rsfirewall.js', array('version' => 'auto', 'relative' => true));
			JHtml::_('script', 'com_distyman_rsfirewall/view.setting.rsfirewall.js', array('version' => 'auto', 'relative' => true));

			$loaded = true;
		}
	}
}
