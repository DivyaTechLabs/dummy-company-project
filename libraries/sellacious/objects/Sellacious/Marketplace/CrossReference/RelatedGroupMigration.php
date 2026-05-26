<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Marketplace\CrossReference;

// no direct access.
defined('_JEXEC') or die;

use Exception;
use JLog;
use Joomla\CMS\Factory;
use stdClass;

/**
 * This class is used to migrate old related groups data
 *
 * @since   2.4.0
 */
class RelatedGroupMigration
{
	/**
	 * Check whether there is any old related product groups left to be migrated to new tables
	 *
	 * @return   bool  True if there is any old data left to migrate, otherwise False
	 *
	 * @since   2.4.0
	 */
	public static function isMigrationDue()
	{
		try
		{
			$db    = Factory::getDbo();
			$query = $db->getQuery(true)
				->select('COUNT(a.id)')
				->from($db->qn('#__sellacious_relatedproducts', 'a'));

			return (int) $db->setQuery($query)->loadResult() > 0;
		}
		catch (Exception $e)
		{
			// If the old table doesn't exist, there is nothing to migrate
			return false;
		}
	}

	/**
	 * Migrate old related groups and their products into new tables
	 *
	 * @return   int  Number of old related groups migrated
	 *
	 * @since   2.4.0
	 */
	public static function execute()
	{
		$records  = static::getMigrationData();
		$groupIds = array();
		$migrated = array();

		foreach ($records as $record)
		{
			if (!isset($groupIds[$record->group_alias]))
			{
				$groupIds[$record->group_alias] = static::addGroup($record);
			}

			$groupId = $groupIds[$record->group_alias];

			if ($groupId && static::assignProduct($record->product_id, $groupId))
			{
				$migrated[] = $record->id;
			}
		}

		static::remove($migrated);
		static::finalise();

		return count($migrated);
	}

	/**
	 * Get old related products data
	 *
	 * @return   stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected static function getMigrationData()
	{
		$db = Factory::getDbo();

		try
		{
			$query = $db->getQuery(true)->select('*')->from($db->qn('#__sellacious_relatedproducts'));
			$db->setQuery($query);

			return $db->loadObjectList();
		}
		catch (Exception $e)
		{
			return array();
		}
	}

	/**
	 * Migrate the old group to the new table
	 *
	 * @param   stdClass  $relatedGroup  Old group data
	 *
	 * @return  int  Id of the newly created group
	 *
	 * @since   2.4.0
	 */
	protected static function addGroup($relatedGroup)
	{
		$now = Factory::getDate();
		$db  = Factory::getDbo();

		try
		{
			// Older groups will be considered as collection by default, because that's how they used to work
			$data  = array($db->q($relatedGroup->group_title), $db->q($relatedGroup->group_alias), 1, 1, $db->q($now->toSql()), $relatedGroup->created_by);
			$query = $db->getQuery(true)
				->insert('#__sellacious_relatedproduct_groups')
				->columns(array('title', 'alias', 'is_collection', 'state', 'created', 'created_by'))
				->values(implode(',', $data));

			// Create group in new table
			$db->setQuery($query)->execute();

			return $db->insertid();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			return null;
		}
	}

	/**
	 * Assign product from old group to migrated one
	 *
	 * @param   int  $childProductId  Id of the product to assign
	 * @param   int  $groupId         Id of the new group
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	protected static function assignProduct($childProductId, $groupId)
	{
		$db = Factory::getDbo();

		try
		{
			// For a collection, there is no parent
			$query = $db->getQuery(true)
				->insert('#__sellacious_relatedproducts_xref')
				->columns(array('group_id', 'parent_product_id', 'child_product_id'))
				->values(sprintf('%d, 0, %d', $groupId, $childProductId));

			$db->setQuery($query)->execute();

			return true;
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			return false;
		}
	}

	/**
	 * Remove old related group product records
	 *
	 * @param   int[]  $ids  Old record ids to remove
	 *
	 * @since   2.4.0
	 */
	protected static function remove($ids)
	{
		try
		{
			$db    = Factory::getDbo();
			$query = $db->getQuery(true)->delete('#__sellacious_relatedproducts')
				->where('id IN (' . implode(',', array_map('intval', $ids)) . ')');

			$db->setQuery($query)->execute();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}
	}

	/**
	 * Delete the old table itself if all groups are migrated
	 *
	 * @since   2.4.0
	 */
	protected static function finalise()
	{
		if (!static::isMigrationDue())
		{
			$db = Factory::getDbo();
			$db->setQuery('DROP TABLE IF EXISTS `#__sellacious_relatedproducts`')->execute();
		}
	}
}
