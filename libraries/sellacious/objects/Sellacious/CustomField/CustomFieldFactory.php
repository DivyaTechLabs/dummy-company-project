<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\CustomField;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;

/**
 * Custom fields factory based on different options
 *
 * @since   2.4.0
 */
class CustomFieldFactory
{
	/**
	 * Get custom fields which are globally available and published
	 *
	 * @param   string   $context     Context of the field
	 * @param   boolean  $activeOnly  Whether to retrieve only published fields or not
	 *
	 * @return  CustomField[]
	 *
	 * @since   2.4.0
	 */
	public static function getGlobalFields($context, $activeOnly = true)
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.*, a.id as field_id, p.title as group_title')
			->from($db->qn('#__sellacious_fields', 'a'))
			->join('left', $db->qn('#__sellacious_fields', 'p') . ' ON p.id = a.parent_id')
			->where('a.context = ' . $db->q($context))
			->where('a.type != ' . $db->q('fieldgroup'))
			->where('a.global = 1');

		if ($activeOnly)
		{
			$query->where('a.state = 1');
		}

		// Order by ungrouped fields first then by hierarchy
		$query->order('a.parent_id = 1 DESC, a.lft ASC');

		$db->setQuery($query);

		return $db->loadObjectList('field_id', CustomField::class);
	}
}
