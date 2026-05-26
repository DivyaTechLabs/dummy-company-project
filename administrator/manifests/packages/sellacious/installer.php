<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('JPATH_PLATFORM') or die;

/**
 * Class pkg_sellaciousInstallerScript
 *
 * @since   1.0.0
 */
class pkg_sellaciousInstallerScript
{
	/**
	 * method to run before package install
	 *
	 * @param   string                 $type
	 * @param   JInstallerAdapterFile  $installer
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.0
	 */
	public function preflight($type, $installer)
	{
		// Sellacious products cache plugin faces issue due to changed table structure. Just kill that old plugin.
		// Todo: Remove this workaround and make extended extensions not load when package versions differ
		$fileName = JPATH_PLUGINS . '/system/sellaciouscache/sellaciouscache.php';

		if (is_file($fileName))
		{
			$contents = @file_get_contents($fileName);

			if (preg_match('/@version\s+(1\.[0-4]\.\d+)/', $contents))
			{
				$text = '<?php' . PHP_EOL .
					'// This file was removed due to Sellacious v1.5.0 version incompatibility.' . PHP_EOL .
					'// Install v1.5.0 and new plugin will be here.' . PHP_EOL;

				if (!JFile::write($fileName, $text) && !JFile::delete($fileName))
				{
					// Finally, fallback to disabling the plugin. User may need to enable it later manually.
					$table = JTable::getInstance('Extension');
					$table->load(array('type' => 'plugin', 'folder' => 'system', 'element' => 'sellaciouscache'));
					$table->set('enabled', 0);
					$table->store();
				}
			}
		}
	}

	/**
	 * method to run before package install
	 *
	 * @param   string                 $type
	 * @param   JInstallerAdapterFile  $installer
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.0
	 */
	public function postflight($type, $installer)
	{
		// Delete the old version files
		if ($type == 'update')
		{
			$this->cleanupOldFiles();
		}

		JFactory::getApplication()->redirect('index.php?option=com_sellacious&view=install');
	}

	/**
	 * method to run before package uninstall
	 *
	 * @param   JInstallerAdapterPackage  $installer
	 *
	 * @throws  Exception
	 *
	 * @since   1.4.4
	 */
	public function uninstall($installer)
	{
		$table = JTable::getInstance('Extension');
		$files = $table->load(array('type' => 'file', 'element' => 'sellacious'));

		$table = JTable::getInstance('Extension');
		$lib   = $table->load(array('type' => 'library', 'element' => 'sellacious'));

		if ($files || $lib)
		{
			JLog::add('You need to uninstall "Sellacious Extended Package" first. The list has been filtered for your convenience.', JLog::WARNING, 'jerror');

			JFactory::getApplication()->redirect('index.php?option=com_installer&view=manage&filter[search]=Sellacious&filter[type]=package');
		}
	}

	/**
	 * Delete the files which existed in earlier versions but not in this version
	 *
	 * @return  void
	 *
	 * @since   1.5.2
	 */
	protected function cleanupOldFiles()
	{
		$files = array(
			'__DELETED_FILES__'
		);

		foreach ($files as $file)
		{
			JFile::delete(JPATH_ROOT . '/' . $file);
		}
	}
}
