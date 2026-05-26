<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
use Sellacious\Schema\Schema\ComponentSchemaReader;
use Sellacious\Schema\SchemaHelper;
use Sellacious\Schema\Sync\Compare\SchemaComparator;
use Joomla\CMS\Factory;

defined('_JEXEC') or die;

/**
 * Installer script base class for sellacious extensions
 *
 * @since   1.6.0
 */
abstract class SellaciousInstallerAdapter
{
	/**
	 * @var   SellaciousHelper
	 *
	 * @since   1.5.0
	 */
	protected $helper;

	/**
	 * SellaciousInstallerComponent constructor.
	 *
	 * @since   1.5.0
	 */
	public function __construct()
	{
		$this->helper = SellaciousHelper::getInstance();

		$this->detectPath();
	}

	/**
	 * Runs just before any installation action is preformed on the component.
	 * Verifications and pre-requisites should run in this function.
	 *
	 * @param   string      $type       Type of PreFlight action. Possible values are: install, update, discover_install
	 * @param   JInstaller  $installer  Parent object calling object.
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	public function preflight($type, $installer)
	{
	}

	/**
	 * Runs right after any installation action is preformed on the component.
	 *
	 * @param   string      $type       Type of PostFlight action. Possible values are: install, update, discover_install
	 * @param   JInstaller  $installer  Parent object calling object.
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	public function postflight($type, $installer)
	{
	}

	/**
	 * This method is called after a component is installed.
	 *
	 * @param   JInstaller  $installer  Parent object calling this method.
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   1.6.0
	 */
	public function install($installer)
	{
		$this->setupSchema($installer);
	}

	/**
	 * This method is called after a component is uninstalled.
	 *
	 * @param   JInstaller  $installer  Parent object calling this method.
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   1.6.0
	 */
	public function uninstall($installer)
	{
		$this->removeSchema($installer);
	}

	/**
	 * This method is called after a component is updated.
	 *
	 * @param   JInstaller  $installer  Parent object calling object.
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   1.6.0
	 */
	public function update($installer)
	{
		$this->setupSchema($installer);
	}

	/**
	 * Get the base path for sellacious backend directory
	 * When upgrading from v1.5.3 to above this JPATH_SELLACIOUS constant is not available, so we need a workaround.
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	protected function detectPath()
	{
		if (!defined('JPATH_SELLACIOUS_DIR'))
		{
			// If the path does not exist, we'd try to auto-detect before we give up.
			jimport('joomla.filesystem.folder');

			$folders = JFolder::folders(JPATH_ROOT);

			foreach ($folders as $folder)
			{
				if (file_exists(JPATH_ROOT . '/' . $folder . '/sellacious.xml'))
				{
					define('JPATH_SELLACIOUS_DIR', $folder);

					return;
				}
			}

			// Fallback to default and let the installation go to default path
			define('JPATH_SELLACIOUS_DIR', 'sellacious');
		}
	}

	/**
	 * Fixup the database tables for this component
	 *
	 * @param   JInstaller  $installer  Parent object calling object
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	protected function setupSchema($installer)
	{
		$app = Factory::getApplication();

		try
		{
			$extId     = (int) $installer->get('extension')->get('extension_id');
			$extension = SchemaHelper::getExtension($extId);

			if ($extension)
			{
				$comparator = new SchemaComparator;
				$patches    = $comparator->schemaCompare($extension);

				SchemaHelper::applyPatches($patches);
			}
		}
		catch (JDatabaseExceptionExecuting $e)
		{
			$app->enqueueMessage($e->getMessage() . "; SQL: " . $e->getQuery(), 'warning');
		}
		catch (Exception $e)
		{
			$app->enqueueMessage($e->getMessage());
		}
	}

	/**
	 * Remove the database tables for this component
	 *
	 * @param   JInstaller  $installer  Parent object calling object
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	protected function removeSchema($installer)
	{
		$app = Factory::getApplication();
		$dbo = Factory::getDbo();

		$extId     = (int) $installer->get('extension')->get('extension_id');
		$extension = SchemaHelper::getExtension($extId);

		if (!$extension)
		{
			return;
		}

		$reader = SchemaHelper::getSchemaReader($extension);
		$tables = $reader->getTables();

		foreach ($tables as $table)
		{
			try
			{
				$dbo->setQuery('DROP TABLE IF EXISTS ' . $dbo->qn($table))->execute();
			}
			catch (JDatabaseExceptionExecuting $e)
			{
				$app->enqueueMessage($e->getMessage() . "; SQL: " . $e->getQuery(), 'warning');
			}
			catch (Exception $e)
			{
				$app->enqueueMessage($e->getMessage());
			}
		}
	}
}
