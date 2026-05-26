<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Sellacious\Schema\SchemaHelper;
use Sellacious\Schema\Sync\Compare\SchemaComparator;

defined('_JEXEC') or die;

/**
 * Database maintenance database controller
 *
 * @since   2.6.0
 */
class DistymanMaintenanceControllerDatabase extends SellaciousControllerAdmin
{
	/**
	 * @var	  string  The name of the list view related to this
	 *
	 * @since   2.6.0
	 */
	protected $view_list = 'database';

	/**
	 * @var   string  The prefix to use with controller messages
	 *
	 * @since   2.6.0
	 */
	protected $text_prefix = 'COM_DISTYMAN_MAINTENANCE_DATABASE';

	/**
	 * @var   string
	 *
	 * @since   2.6.0
	 */
	protected $option = 'com_distyman_maintenance';

	/**
	 * Constructor
	 *
	 * @param   array  $config
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.0
	 */
	public function __construct($config = array())
	{
		parent::__construct($config);

		$this->registerTask('repairAll', 'repair');
	}

	/**
	 * Method to get a model object, loading it if required
	 *
	 * @param   string  $name
	 * @param   string  $prefix
	 * @param   array   $config
	 *
	 * @return  JModelLegacy  The model
	 *
	 * @since   2.6.0
	 */
	public function getModel($name = 'Database', $prefix = 'DistymanMaintenanceModel', $config = null)
	{
		return parent::getModel($name, $prefix, $config);
	}

	/**
	 * Task method to rescan the database for issues
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	public function rescan()
	{
		/** @var  JCache  $cache */
		$cache = JFactory::getCache($this->option, 'output');

		$cache->setCaching(true);
		$cache->setLifeTime(86400);

		$comparator = new SchemaComparator;
		$patches    = $comparator->compare();
		$items      = SchemaHelper::renderPatches($patches);

		if ($items)
		{
			$cache->store($items, 'schema.patches.rendered');
		}
		else
		{
			$cache->remove('schema.patches.rendered');
		}

		$this->setMessage(JText::_($this->text_prefix . '_RESCAN_SUCCESS'));
		$this->setRedirect(JRoute::_("index.php?option={$this->option}&view=database", false));
	}

	/**
	 * Task method to purge the database issues cache
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	public function purge()
	{
		/** @var  JCache  $cache */
		$cache = JFactory::getCache($this->option, 'output');

		$cache->remove('schema.patches.rendered');

		$this->setMessage(JText::_($this->text_prefix . '_PURGE_SUCCESS'));
		$this->setRedirect(JRoute::_("index.php?option={$this->option}&view=database", false));
	}

	/**
	 * Task method to repair ALL the database issues
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	public function repair()
	{
		$comparator = new SchemaComparator;
		$patches    = $comparator->compare();

		$safe = $this->getTask() !== 'repairAll';

		try
		{
			SchemaHelper::applyPatches($patches, $safe);

			$this->setMessage(JText::_($this->text_prefix . '_REPAIR_SUCCESS'));
		}
		catch (JDatabaseExceptionExecuting $e)
		{
			$this->setMessage($e->getMessage() . "; SQL: " . $e->getQuery(), 'warning');
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');
		}

		$this->setRedirect(JRoute::_("index.php?option={$this->option}&view=database", false));
	}
}
