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

use DirectoryIterator;
use Exception;
use IteratorIterator;
use JFactory;
use JFile;
use JText;
use RegexIterator;
use Sellacious\Config\ConfigHelper;
use Sellacious\Logs\AbstractLogsCleaner;

/**
 * It clears the cache logs from legacy path.
 *
 * @package   Sellacious\Logs
 *
 * @since     2.4.0
 */
class LegacyCacheLogsCleaner extends AbstractLogsCleaner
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
		$thresholdTime = date('Ymd-His', strtotime('-' . $period . ' days'));

		$dirIterator = new DirectoryIterator($directory);
		$iterator    = new IteratorIterator($dirIterator);
		$logFiles    = new RegexIterator($iterator, '/s-cache-[0-9]+-[0-9]+\\.log/', RegexIterator::MATCH);

		foreach ($logFiles as $file)
		{
			$fileName  = $file->getFilename();
			$cacheTime = substr($fileName, 8, 15);

			if ($cacheTime <= $thresholdTime)
			{
				$filePath = $file->getPathname();

				if (JFile::exists($filePath) && !JFile::delete($filePath))
				{
					throw new Exception(JText::sprintf('FILES_JOOMLA_ERROR_FILE_FOLDER', $fileName));
				}
			}
		}
	}
}
