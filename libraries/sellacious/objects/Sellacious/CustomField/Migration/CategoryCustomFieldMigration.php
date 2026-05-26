<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\CustomField\Migration;

// no direct access.
defined('_JEXEC') or die;

use Exception;
use JDatabaseDriver;
use JLog;
use Joomla\CMS\Factory;
use stdClass;

/**
 * This class is used to migrate old category custom fields data to new table
 *
 * @since   2.4.0
 */
class CategoryCustomFieldMigration
{
	/**
	 * Category Fields to insert
	 *
	 * @var   array
	 *
	 * @since   2.4.0
	 */
	protected $records = array();

	/**
	 * Number of records to hold before inserting data to new table. Zero value means no auto insert
	 *
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected $flushSize = 0;

	/**
	 * Record index to track how many records are currently appended
	 *
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected $cursor;

	/**
	 * Record index to track how many records are currently migrated
	 *
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected $migrated;

	/**
	 * @var   JDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	protected $dbo;

	/**
	 *
	 * @param   int  $flushSize  Number of records to hold before inserting data to new table
	 *
	 * @since   2.4.0
	 */
	private function __construct($flushSize = 1000)
	{
		// Initialise properties
		$this->migrated  = 0;
		$this->flushSize = $flushSize;

		$this->reset();
	}

	/**
	 * Check whether any custom fields are left to migrate for a category
	 * This method is only used when a category is being edited
	 *
	 * @param   int  $categoryId  Id of the category
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public static function isDue($categoryId)
	{
		try
		{
			$obj = new CategoryCustomFieldMigration();

			// If there is field data (core_fields, variant_fields) present in category, then it needs to be migrated
			list($coreFields, $variantFields) = $obj->getCustomFields($categoryId);

			return $coreFields || $variantFields;
		}
		catch (Exception $e)
		{
			// There is nothing to migrate
			return false;
		}
	}

	/**
	 * Migrate old custom fields for all categories into new tables
	 *
	 * @since   2.4.0
	 */
	public static function execute()
	{
		$obj   = new CategoryCustomFieldMigration();
		$dbo   = $obj->getDbo();
		$query = $dbo->getQuery(true)
			->select('a.id, a.core_fields, a.variant_fields')
			->from($dbo->qn('#__sellacious_categories', 'a'))
			->where('a.type LIKE ' . $dbo->q('product/%'));

		$iterator = $dbo->setQuery($query)->getIterator();

		foreach ($iterator as $category)
		{
			list($coreFieldIds, $variantFieldIds) = static::parseFieldIds($category);

			$obj->setFieldsToQueue($category->id, $coreFieldIds, $variantFieldIds);
		}

		$obj->flush();

		if ($obj->migrated)
		{
			$obj->clear();
		}
	}

	/**
	 * Migrate old custom fields for a particular category into new tables
	 *
	 * @return   int  Number of custom fields migrated
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function executeForCategory($categoryId)
	{
		$obj          = new CategoryCustomFieldMigration();
		$customFields = $obj->getCustomFields($categoryId);

		if (!$customFields)
		{
			return 0;
		}

		list($coreFieldIds, $variantFieldIds) = $customFields;

		$obj->setFieldsToQueue($categoryId, $coreFieldIds, $variantFieldIds);
		$obj->flush();

		if ($obj->migrated)
		{
			$obj->clear($categoryId);
		}

		return $obj->migrated;
	}

	/**
	 * Get database driver object
	 *
	 * @return   JDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	protected function getDbo()
	{
		if (!$this->dbo)
		{
			$this->dbo = Factory::getDbo();
		}

		return $this->dbo;
	}

	/**
	 * Get Core and variant fields for product category
	 *
	 * @param   int  $categoryId  Id of the category
	 *
	 * @return  array  Returns core and variant fields separately
	 *
	 * @since   2.4.0
	 */
	protected function getCustomFields($categoryId)
	{
		$dbo = $this->getDbo();
		$query = $dbo->getQuery(true)
			->select('a.core_fields, a.variant_fields')
			->from($dbo->qn('#__sellacious_categories', 'a'))
			->where('a.id = ' . (int) $categoryId);

		$dbo->setQuery($query);

		$category = $dbo->loadObject();

		list($coreFieldIds, $variantFieldIds) = static::parseFieldIds($category);

		return array($coreFieldIds, $variantFieldIds);
	}

	/**
	 * Add fields to queue for migration
	 *
	 * @param   int    $categoryId
	 * @param   int[]  $coreFieldIds
	 * @param   int[]  $variantFieldIds
	 *
	 * @since   2.4.0
	 */
	protected function setFieldsToQueue($categoryId, $coreFieldIds, $variantFieldIds)
	{
		$order = 0;

		foreach ($coreFieldIds as $coreFieldId)
		{
			$this->append($categoryId, $coreFieldId, ++$order);
		}

		// Previously, a field was allowed to be saved in both core and variant scopes
		// On the new table, a field can either be core or variant only
		// Which is why, old fields which were in both core and variant, will now be marked as variant by default on new table
		foreach ($variantFieldIds as $variantFieldId)
		{
			$this->append($categoryId, $variantFieldId, ++$order, 'variant');
		}
	}

	/**
	 * Append a new record for migration
	 *
	 * @param   int     $categoryId
	 * @param   int     $fieldId
	 * @param   int     $ordering
	 * @param   string  $scope
	 *
	 * @since   2.4.0
	 */
	protected function append($categoryId, $fieldId, $ordering = 1, $scope = 'core')
	{
		$key = $categoryId . '_' . $fieldId;

		$this->records[$key] = array(
			'category_id' => (int) $categoryId,
			'field_id'    => (int) $fieldId,
			'scope'       => $this->getDbo()->q($scope),
			'ordering'    => (int) $ordering
		);

		$this->cursor++;

		// Flush data if the queue has reached the flush size
		if ($this->flushSize > 0 && $this->cursor >= $this->flushSize)
		{
			static::flush();
		}
	}

	/**
	 * Insert the queued records
	 *
	 * @since   2.4.0
	 */
	protected function flush()
	{
		if (!$this->records)
		{
			return;
		}

		try
		{
			// We will retain field info (title, required, filterable) for older data
			$dbo   = $this->getDbo();
			$query = $dbo->getQuery(true)
				->insert('#__sellacious_category_fields')
				->columns(array('category_id', 'field_id', 'scope', 'ordering'));

			$records = array_values($this->records);

			foreach ($records as $record)
			{
				$query->values(implode(',', $record));
			}

			// Create category field records at once
			$dbo->setQuery($query)->execute();

			$this->migrated += $dbo->getAffectedRows();

			// Reset the queue again after flushing, so that the next batch can be inserted later
			$this->reset();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}
	}

	/**
	 * Reset the queue
	 *
	 * @since   2.4.0
	 */
	protected function reset()
	{
		$this->records = array();
		$this->cursor  = 0;
	}

	/**
	 * Clear custom fields in old table for the category (or all categories) after they're migrated
	 *
	 * @param   int  $categoryId  Id of the category
	 *
	 * @since   2.4.0
	 */
	protected function clear($categoryId = null)
	{
		try
		{
			// Clear core and variant fields data in category table if they're migrated
			$dbo   = $this->getDbo();
			$query = $dbo->getQuery(true)
				->update('#__sellacious_categories')
				->set('core_fields = ' . $dbo->q('[]'))
				->set('variant_fields = ' . $dbo->q('[]'));

			if ($categoryId > 0)
			{
				$query->where('id = ' . (int) $categoryId);
			}

			$dbo->setQuery($query)->execute();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}
	}

	/**
	 * Get parsed core and variant fields from category
	 *
	 * @param   stdClass  $category
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected static function parseFieldIds($category)
	{
		$coreFieldIds = json_decode($category->core_fields);
		$coreFieldIds = $coreFieldIds ? array_filter($coreFieldIds) : array();

		$variantFieldIds = json_decode($category->variant_fields);
		$variantFieldIds = $variantFieldIds ? array_filter($variantFieldIds) : array();

		return array($coreFieldIds, $variantFieldIds);
	}
}
