<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Management\BulkAction\CustomField;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;

/**
 * Enable/disable alphanumeric sorting on custom fields of text type
 *
 * @since   2.5.2
 */
class CustomFieldBulkActionAlphaNumSort
{
	/**
	 * Execute bulk action
	 *
	 * @param   array|null  $recordIds  (Optional) Specific record ids to process
	 * @param   integer     $value      Enable (1) or Disable (0) alphanumeric sorting
	 *
	 * @return  integer  Number of records processed
	 *
	 * @since   2.5.2
	 */
	public function execute(array $recordIds = null, int $value = 1): int
	{
		$dbo = Factory::getDbo();

		// Prepare the update query
		$query = $dbo->getQuery(true);
		$query->update($dbo->quoteName('#__sellacious_fields'))
			->set($dbo->quoteName('params') . ' = JSON_SET(COALESCE(' . $dbo->quoteName('params') . ', "{}"), "$.sortable", ' . $value . ')')
			->where($dbo->quoteName('id') . ' IN (' . implode(',', $recordIds) . ')')
			->where('type = ' . $dbo->q('text'));

		// Execute the update query
		$dbo->setQuery($query)->execute();

		return $dbo->getAffectedRows();
	}
}
