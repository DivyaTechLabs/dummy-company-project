<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */
// no direct access.
namespace Sellacious\Media\Parser;

use JDatabaseIterator;
use JFactory;
use stdClass;

defined('_JEXEC') or die;

/**
 * Parse Sellacious category media from given path
 *
 * @since   2.5.2
 */
class CategoryPatternParser extends AbstractPatternParser
{
	/**
	 * Get list of all records for which we will attach new media if found
	 *
	 * @param   int  $offset
	 * @param   int  $limit
	 *
	 * @return  JDatabaseIterator
	 *
	 * @since   2.5.2
	 */
	public function getRecords(int $offset = 0, int $limit = 0): JDatabaseIterator
	{
		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$query->select('a.id, a.title, a.alias')
			->from('#__sellacious_categories as a');

		return $dbo->setQuery($query, $offset, $limit)->getIterator();
	}

	/**
	 * Get list of shortcodes' values for given record
	 *
	 * @param   stdClass  $record
	 *
	 * @return  array
	 *
	 * @since   2.5.2
	 */
	protected function getShortcodeValues(stdClass $record): array
	{
		return [
			'category_id'    => $record->id,
			'category_title' => $record->title,
			'category_alias' => $record->alias,
		];
	}
}
