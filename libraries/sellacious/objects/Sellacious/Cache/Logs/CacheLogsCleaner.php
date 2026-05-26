<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Cache\Logs;

use Exception;
use Sellacious\Logs\AbstractLogsCleaner;
use Sellacious\Config\ConfigHelper;
use JFolder;
use JFactory;
use JText;

/**
 * It clears the cache logs.
 *
 * @package   Sellacious\Logs
 *
 * @since     2.4.0
 */
class CacheLogsCleaner extends AbstractLogsCleaner
{
	/**
	 * Purge the logs
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function purge()
	{
		$config    = ConfigHelper::getInstance('com_sellacious');
		$directory = JFactory::getConfig()->get('tmp_path');

		if (!is_dir($directory) || !is_writeable($directory))
		{
			throw new Exception(JText::_('COM_SELLACIOUS_ERROR_JOOMLA_TMP_NOT_WRITEABLE'));
		}

		$period        = $config->get('cache_log_retention_period', '30');
		$thresholdTime = date('Y-m-d', strtotime('-' . $period . ' days'));

		$logFolders = array_diff(scandir($directory . '/cache-logs'), ['.', '..']);
		sort($logFolders);

		foreach ($logFolders as $folder)
		{
			// Log folder names are in the format YYYY-MM-DD
			if ($folder <= $thresholdTime)
			{
				$folderPath = $directory . '/cache-logs/' . $folder;

				if (JFolder::exists($folderPath) && !JFolder::delete($folderPath))
				{
					throw new Exception(JText::sprintf('FILES_JOOMLA_ERROR_FILE_FOLDER ' . $folder, $folder));
				}
			}
			else
			{
				break;
			}
		}
	}
}
