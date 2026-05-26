<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Component\ComSellacious\Route\Traits;

use JFactory;
use RuntimeException;

defined('_JEXEC') or die;

/**
 * CategoryRouteTrait
 *
 * @since   2.4.1
 */
trait CategoryRouteTrait
{
	/**
	 * Get the category slug segments for the active category in the URL
	 *
	 * @param   int  $categoryId
	 *
	 * @return  string[]
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.1
	 */
	protected function getCategorySegments($categoryId)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('b.alias')
			->from($db->qn('#__sellacious_categories', 'a'))
			->join('LEFT', $db->qn('#__sellacious_categories', 'b') . ' ON b.lft <= a.lft AND b.rgt >= a.rgt')
			->where('a.id = ' . ((int) $categoryId))
			->where('b.id > 1')
			->order('b.lft ' . 'ASC');

		return $db->setQuery($query)->loadColumn();
	}

	/**
	 * Get category id for the route segments,
	 * optionally under a parent if a parent id is already available
	 *
	 * @param   array  $segments
	 * @param   int    $parentId
	 *
	 * @return  int
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.1
	 */
	protected function getCategoryId(array $segments, $parentId = 0)
	{
		$parts = $parentId ? $this->getCategorySegments($parentId) : [];
		$path  = implode('/', array_merge($parts, $segments));

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id')
			->from($db->qn('#__sellacious_categories', 'a'))
			->where('a.path = ' . $db->q($path));

		return (int) $db->setQuery($query)->loadResult();
	}
}
