<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\LongTexts;

// No direct access
defined('_JEXEC') or die;

use JFactory;
use JTable;

/**
 * Sellacious helper.
 *
 * @since  2.4.0
 */
class LongTextHelper
{
	/**
	 * Store long inputs.
	 *
	 * @param   string  $tableName  The table name to which the field belongs to
	 * @param   int     $recordId   The record id in the original table
	 * @param   string  $fieldName  The field name whose content is to be stored
	 * @param   string  $contents   The text contents of the field
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function save($tableName, $recordId, $fieldName, $contents)
	{
		$table = JTable::getInstance('LongText', 'SellaciousTable');

		$table->load(['table_name' => $tableName, 'record_id' => $recordId, 'field_name' => $fieldName]);

		$data = [
			'table_name' => $tableName,
			'record_id'  => (int) $recordId,
			'field_name' => $fieldName,
			'contents'   => $contents
		];

		$table->bind($data);
		$table->check();
		$table->store();
	}

	/**
	 * Get contents of a long input field record.
	 *
	 * @param   string  $tableName  The table name to which the field belongs to
	 * @param   int     $recordId   The record id in the original table
	 * @param   string  $fieldName  The field name whose content is to be retrieved
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public static function getContents($tableName, $recordId, $fieldName)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.contents')
			->from($db->qn('#__sellacious_longtexts', 'a'))
			->where([
				'table_name = ' . $db->q($tableName),
				'record_id = ' . (int) $recordId,
				'field_name = ' . $db->q($fieldName)
			]);

		$db->setQuery($query);

		$text = $db->loadResult();

		return $text;
	}

	/**
	 * Remove a long input field record
	 *
	 * @param   string  $tableName  The table name to which the field belongs to
	 * @param   int     $recordId   The record id in the original table
	 * @param   string  $fieldName  The field name whose content is to be removed
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function delete($tableName, $recordId, $fieldName)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->delete('#__sellacious_longtexts')
			->where([
				'table_name = ' . $db->q($tableName),
				'record_id = ' . (int) $recordId,
				'field_name = ' . $db->q($fieldName)
			]);

		$db->setQuery($query);
		$db->execute();
	}

	/**
	 * Method to remove all fields of the specified table records
	 *
	 * @param   string  $tableName  The table name whose fields are to be deleted
	 * @param   array   $recordIds  The array of record ids
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function removeTableRecords($tableName, $recordIds)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->delete('#__sellacious_longtexts')
			->where([
				'table_name = ' . $db->q($tableName),
				'record_id IN (' . implode(', ', $recordIds) . ')'
				]);

		$db->setQuery($query);
		$db->execute();
	}
}
