<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Cache\Reader\FieldsCacheReader;
use Sellacious\CustomField\CustomField;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\FilterElement;

class SellaciousFieldsHelper
{
	public static function loadFieldChoices($field, array $tables, $catId)
	{
		if (!$tables)
		{
			return [];
		}

		$cache    = JFactory::getCache('plg_system_fieldtypeforms', 'output');
		$cacheKey = md5(serialize([$field->field_id ?? $field->id, $tables, $catId]));

		$cache->setCaching(true);

		if ($cache->contains($cacheKey))
		{
			return $cache->get($cacheKey);
		}

		$fieldId = $field instanceof CustomField ? $field->field_id : $field->id;

		if (ArrayHelper::isAssociative($tables))
		{
			$options = static::fetchByAssociativeList($fieldId, $tables);
		}
		elseif (array_intersect($tables, ['products', 'variants']))
		{
			// Fixme: What if there are other tables too
			$options = static::fetchForProductAndVariant($fieldId, $catId);
		}
		else
		{
			$options = static::fetchForAll($fieldId);
		}

		$options = array_filter(array_unique($options), fn($value) => $value !== null && trim($value) !== '');

		if (!$options)
		{
			return [];
		}

		$params = new Registry($field->params);

		if ($params->get('sortable'))
		{
			if ($field->type === 'text')
			{
				// Sort alphanumerically (case-insensitive)
				natcasesort($options);
			}
			else
			{
				sort($options);
			}
		}

		$cache->store($options, $cacheKey);

		return $options;
	}

	protected static function fetchByAssociativeList(int $fieldId, array $tables): array
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.field_value')
			->from($db->qn('#__sellacious_field_values', 'a'))
			->where('a.field_id = ' . $db->q($fieldId))
			->where('a.is_json = 0');

		$where = [];

		foreach ($tables as $table => $pks)
		{
			$pks = (array) $pks;

			// An empty list would mean skip this table's records
			if (count($pks))
			{
				$where[] = sprintf('(a.table_name = %s AND a.record_id IN (%s))', $db->q($table), implode(', ', $db->quote($pks)));
			}
		}

		if (!empty($where))
		{
			$query->where('(' . implode(' OR ', $where) . ')');
		}

		return (array) $db->setQuery($query)->loadColumn();
	}

	protected static function fetchForProductAndVariant(int $fieldId, $catId): array
	{
		$categoryIds = [];

		if ($catId > 1)
		{
			/** @noinspection PhpUnhandledExceptionInspection */
			$helper      = SellaciousHelper::getInstance();
			$categoryIds = $helper->category->getChildren($catId, true);

			if (!$categoryIds)
			{
				return [];
			}
		}

		return static::fetchSpecificationChoices($fieldId, $categoryIds);
	}

	protected static function fetchSpecificationChoices($fieldId, array $categoryIds): array
	{
		$loader = new FieldsCacheReader;

		$loader->addSelect(new SelectField('choices'));

		if (count($categoryIds))
		{
			$loader->addFilter(new FilterElement('in', 'category_id', $categoryIds));
		}

		try
		{
			$rows = $loader->getItems();
		}
		catch (Exception $e)
		{
			return [];
		}

		$options = [];

		foreach ($rows as $row)
		{
			$fid     = (string) $fieldId;
			$choices = json_decode($row->choices, true);

			if (isset($choices[$fid]))
			{
				$options = array_merge($options, $choices[$fid]);
			}
		}

		return $options;
	}

	protected static function fetchForAll($fieldId): array
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.field_value')
			->from($db->qn('#__sellacious_field_values', 'a'))
			->where('a.field_id = ' . (int) $fieldId)
			->where('a.is_json = 0');

		return (array) $db->setQuery($query)->loadColumn();
	}
}
