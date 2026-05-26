<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Listing\ListingType;

use Exception;
use JDatabaseQuery;
use JFactory;
use Sellacious\User\User;
use SellaciousHelper;
use stdClass;

defined('_JEXEC') or die;

class ListingTypeHelper
{
	const LISTING_TYPE = 'listing';

	const ITEM_CONDITION = 'item_condition';

	/**
	 * Get all listing type and/or item conditions
	 *
	 * @param   string  $type
	 * @param   int     $parentId
	 * @param   bool    $published
	 * @param   string  $lang
	 *
	 * @return  AbstractListingType[]
	 *
	 * @since   2.4.0
	 */
	public static function getAll($type = null, $parentId = null, $published = true, $lang = null)
	{
		$db    = JFactory::getDbo();
		$query = static::getQuery($parentId);

		$query->order('a.lft');

		if ($type === static::LISTING_TYPE || $type === static::ITEM_CONDITION)
		{
			$query->where('a.type = ' . $db->q($type));
		}

		if ($published)
		{
			$query->where('a.state = 1')->where('(b.state = 1 OR b.id IS NULL)');
		}

		$records = $db->setQuery($query)->loadObjectList();
		$items   = array();

		foreach ($records as $record)
		{
			$item = static::processRecord($record, $lang);

			if ($item)
			{
				$items[$item->id] = $item;
			}
		}

		return $items;
	}

	/**
	 * Get all Listing types and item conditions
	 * With flag checking whether each is authorised for the given seller or not
	 *
	 * @param   integer  $userId     User Id
	 * @param   boolean  $published  Whether to fetch published results or all
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	public static function getList($userId, $published = true)
	{
		$user    = User::getInstance($userId);
		$records = static::getAll(null, null, $published);
		$items   = [];

		foreach ($records as $record)
		{
			$item = new stdClass;

			if ($record->parent_id > 1)
			{
				$item->id          = $record->parent_id;
				$item->title       = $record->parent_title;
				$item->child_id    = $record->id;
				$item->child_title = $record->title;
			}
			else
			{
				$item->id          = $record->id;
				$item->title       = $record->title;
				$item->child_id    = null;
				$item->child_title = null;
			}

			$allowedGroups = $record->getAuthorisedGroups();
			$userGroups    = $user->getAuthorisedGroups();

			$item->authorised = ($user->authorise('app.admin') || count($allowedGroups) === 0)
			 || count(array_intersect($allowedGroups, $userGroups)) > 0;

			$items[] = $item;
		}

		return $items;
	}

	/**
	 * Get all listing type and item conditions authorised for the given seller
	 *
	 * @param   int     $userId
	 * @param   string  $type
	 * @param   int     $parentId
	 * @param   bool    $published
	 * @param   string  $lang
	 *
	 * @return  AbstractListingType[]
	 *
	 * @since   2.4.0
	 */
	public static function getAuthorised($userId, $type = null, $parentId = null, $published = true, $lang = null)
	{
		$items = static::getAll($type, $parentId, $published, $lang);

		return array_filter($items, function (AbstractListingType $item) use ($userId) {

			$user = User::getInstance($userId);

			if ($user->authorise('app.admin') || count($item->getAuthorisedGroups()) === 0)
			{
				return true;
			}

			return count(array_intersect($item->getAuthorisedGroups(), $user->getAuthorisedGroups())) > 0;
		});
	}

	/**
	 * Get a record of listing type and/or item condition by id
	 *
	 * @param   int     $id
	 * @param   string  $lang
	 *
	 * @return  AbstractListingType
	 *
	 * @since   2.4.0
	 */
	public static function getById($id, $lang = null)
	{
		$db    = JFactory::getDbo();
		$query = static::getQuery();

		$query->where('a.id = ' . (int) $id);

		$record = $db->setQuery($query)->loadObject();

		return static::processRecord($record, $lang);
	}

	/**
	 * Get a record of listing type and/or item condition by title
	 *
	 * @param   string  $title
	 * @param   int     $parentId
	 * @param   string  $lang
	 *
	 * @return  AbstractListingType
	 *
	 * @since   2.4.0
	 */
	public static function getByTitle($title, $parentId = 1, $lang = null)
	{
		$db    = JFactory::getDbo();
		$query = static::getQuery($parentId);

		$query->where('a.title = ' . $db->q($title));

		$record = $db->setQuery($query)->loadObject();

		return static::processRecord($record, $lang);
	}

	/**
	 * Get a record of listing type and/or item condition by translated title
	 *
	 * @param   string  $title
	 * @param   int     $parentId
	 * @param   string  $langCode
	 *
	 * @return  AbstractListingType
	 *
	 * @since   2.4.0
	 */
	public static function getByTranslatedTitle($title, $parentId = 1, $langCode = 'en-GB')
	{
		$db    = JFactory::getDbo();
		$query = static::getQuery($parentId);

		$query->join('inner', $db->qn('#__sellacious_translations', 't') . ' ON t.reference_id = a.id AND t.reference_table = ' . $db->q('sellacious_listing_types'))
			->where('t.reference_field = ' . $db->q('title'))
			->where('t.value = ' . $db->q($title))
			->where('t.language_code = ' . $db->q($langCode));

		$record = $db->setQuery($query)->loadObject();

		return static::processRecord($record);
	}

	/**
	 * Fetch query to get record of listing type
	 *
	 * @param   int  $parentId
	 *
	 * @return  JDatabaseQuery|string
	 *
	 * @since   2.4.0
	 */
	protected static function getQuery($parentId = null)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id, a.title, a.parent_id, a.type, a.usergroups, a.lft, a.rgt')
			->from($db->qn('#__sellacious_listing_types', 'a'))
			->where('a.level > 0');

		$query->select('b.title AS parent_title, b.type AS parent_type, b.usergroups AS parent_usergroups')
			->join('left', $db->qn('#__sellacious_listing_types', 'b') . ' ON b.id = a.parent_id AND b.id > 1');

		if ($parentId > 0)
		{
			$query->where('a.parent_id = ' . (int) $parentId);
		}

		return $query;
	}

	/**
	 * Process the record loaded from the database and create suitable instance
	 *
	 * @param   stdClass  $record
	 * @param   string    $lang
	 *
	 * @return  AbstractListingType
	 *
	 * @since   2.4.0
	 */
	protected static function processRecord($record, $lang = null)
	{
		if ($record)
		{
			if ($lang)
			{
				try
				{
					$helper = SellaciousHelper::getInstance();

					$helper->translation->translateRecord($record, 'sellacious_listing_types', $lang);
				}
				catch (Exception $e)
				{
					// Ignore translation errors
				}
			}

			if ($record->type === static::LISTING_TYPE)
			{
				return new ListingType($record);
			}

			if ($record->type === static::ITEM_CONDITION)
			{
				return new ItemCondition($record);
			}
		}

		return null;
	}
}
