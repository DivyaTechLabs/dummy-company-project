<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access
defined('_JEXEC') or die;

use Distyman\RSFirewall\GeoIP;
use Distyman\RSFirewall\Helper\RSFHelper;

/**
 * Setting controller class for AJAX requests
 *
 * @since   2.4.0
 */
class Distyman_RsFirewallControllerSetting extends SellaciousControllerForm
{
	/**
	 * Download GeoIP Database (RSFirewall)
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function downloadGeoIPDatabase()
	{
		try
		{
			if (!$this->checkToken('post', false))
			{
				throw new Exception(JText::_('JINVALID_TOKEN_NOTICE'));
			}

			if (!RSFHelper::isEnabled())
			{
				throw new Exception(JText::_('COM_DISTYMAN_RSFIREWALL_NOT_INSTALLED'));
			}

			$geoIp    = new GeoIP;
			$filename = $geoIp::GEOIP_FILENAME;
			$tmpPath  = $geoIp::GEOIP_PATH;
			$tmpName  = $filename . '.gz';

			// Make sure tmp folder is writable
			if (!is_writable($tmpPath))
			{
				throw new Exception(JText::sprintf('COM_RSFIREWALL_GEOIP_DB_FOLDER_NOT_WRITABLE', $tmpPath));
			}

			// Check if license key is supplied
			$licenseKey = $this->input->getString('license_key');

			if (!$licenseKey)
			{
				throw new Exception(JText::_('COM_RSFIREWALL_GEOIP_DB_NO_LICENSE_KEY'));
			}

			// Save it
			RSFirewallConfig::getInstance()->set('maxmind_license_key', $licenseKey);

			// Craft URL
			$url = 'https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-Country'
			. '&license_key=' . urlencode($licenseKey) . '&suffix=tar.gz';

			// Connect to server
			$http     = JHttpFactory::getHttp();
			$response = $http->get($url, array(), 10);

			// Check if request is successful
			if ($response->code != 200)
			{
				if ($response->code === 401)
				{
					throw new Exception(JText::sprintf('COM_RSFIREWALL_GEOIP_DB_ERROR_RESPONSE_BODY', strip_tags(trim($response->body))));
				}

				throw new Exception(JText::sprintf('COM_RSFIREWALL_HTTP_ERROR_RESPONSE_CODE', $response->code));
			}

			// Write to a temporary file
			if (!file_put_contents($tmpPath . '/' . $tmpName, $response->body))
			{
				throw new Exception(JText::sprintf('COM_RSFIREWALL_GEOIP_DB_UNABLE_TO_WRITE', $tmpPath . '/' . $tmpName));
			}

			// Upload the file
			$geoIp->upload($tmpName, $tmpPath . '/' . $tmpName);

			// Remove the tmp file
			if (file_exists($tmpPath . '/' . $tmpName))
			{
				JFile::delete($tmpPath . '/' . $tmpName);
			}

			echo new JResponseJson(true, JText::_('COM_RSFIREWALL_GEOIP_SETUP_CORRECTLY'));
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}
}
