<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Cache\Builder;

defined('_JEXEC') or die;

use Exception;
use JFactory;
use Joomla\Registry\Registry;
use Sellacious\Cache\CacheHelper;
use Sellacious\Cache\Record\FieldCacheRecord;
use Sellacious\Cache\Storage\AbstractCacheStorageBuild;
use Sellacious\Database\Table\Filter\AbstractFilter;
use Sellacious\Event\EventHelper;

/**
 * Class FieldsCacheBuilder
 *
 * @package  Sellacious\Cache
 *
 * @since   2.5.4
 */
class FieldsCacheBuilder extends AbstractCacheBuilder
{
	/**
	 * FieldsCacheBuilder constructor
	 *
	 * @since   2.5.4
	 */
	public function __construct()
	{
		parent::__construct('fields');
	}

	/**
	 * Build the complete cache
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.4
	 */
	public function build()
	{
		$this->reset();
		$this->implicitFlush(10);

		$columns = $this->getColumns();
		$storage = $this->getStorage();

		$storage->initialise($this->getName(), $columns);

		$categories = $this->getCategories();

		$start = microtime(true);
		$total = count($categories);

		$this->stdout('Starting fields cache build for ' . $total . ' categories…');

		foreach ($categories as $i => $categoryId)
		{
			$record  = FieldCacheRecord::getRecord($categoryId);
			$choices = $record->choices;

			$record->choices = json_encode($choices);

			$this->append(new Registry($record));

			$this->stdout(sprintf("%s @ %d of %d = Category ID: %d processed…", gmdate('H:i:s', microtime(true) - $start), $i + 1, $total, $categoryId));
		}

		$this->flush();

		EventHelper::trigger('onAfterCacheRebuild', ['context' => 'com_sellacious.cache.fields']);

		$storage->finalise($this->getName());
		$storage->setLive();
	}

	/**
	 * Build specific field cache¡
	 *
	 * @param   int|int[]  $pks  The list of all field ids for which we are rebuilding cache
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @fixme
	 *
	 * @since   2.5.4
	 */
	public function rebuild($pks)
	{
	}

	/**
	 * Update specific field cache records
	 *
	 * @param   array  $batch  A list of updates each containing [values, conditions]
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @fixme
	 *
	 * @since   2.5.4
	 */
	public function update(array $batch)
	{
	}

	/**
	 * Delete specific field cache records from all possible stores
	 *
	 * @param   AbstractFilter  $filter  Additionally applied all filters to fetch results
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @fixme
	 *
	 * @since   2.5.4
	 */
	public function remove(AbstractFilter $filter)
	{
		$this->getStorage()->remove('fields', $filter);
	}

	/**
	 * Get a list of columns relevant to the given table
	 *
	 * @return  array
	 *
	 * @since   2.5.4
	 */
	public function getColumns()
	{
		return FieldCacheRecord::getColumns();
	}

	/**
	 * Get a list of product categories for building cache for
	 *
	 * @return  array
	 *
	 * @since   2.5.4
	 */
	protected function getCategories()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id')
			->from($db->qn('#__sellacious_categories', 'a'))
			->where('a.type LIKE ' . $db->quote('product/%', false))
			->where('a.state = 1')
			->where('a.level > 0')
			->order('a.lft ASC');

		return $db->setQuery($query)->loadColumn();
	}

	/**
	 * Get a storage object for the cache data
	 *
	 * @return  AbstractCacheStorageBuild
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.4
	 */
	protected function getStorage()
	{
		if (!isset($this->store))
		{
			$indexes = FieldCacheRecord::getIndexes();

			$this->store = CacheHelper::getBuildStorage($this->getName());

			$this->store->setIndexes($indexes);
		}

		return $this->store;
	}
}
