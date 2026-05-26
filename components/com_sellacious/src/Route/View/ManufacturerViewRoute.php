<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Component\ComSellacious\Route\View;

use Exception;
use JFactory;
use Joomla\CMS\Router\Exception\RouteNotFoundException;
use RuntimeException;
use Sellacious\Component\ComSellacious\Route\BaseViewRoute;
use Sellacious\Component\ComSellacious\Route\Traits\CategoryRouteTrait;
use Sellacious\Component\ComSellacious\Route\Traits\PreprocessRouteTrait;

defined('_JEXEC') or die;

/**
 * ManufacturerViewRoute
 *
 * @since  2.4.1
 */
class ManufacturerViewRoute extends BaseViewRoute
{
	use PreprocessRouteTrait;
	use CategoryRouteTrait;

	/**
	 * The second key parameter name for this view
	 *
	 * @var  string
	 *
	 * @since   2.4.1
	 */
	protected $key2;

	/**
	 * Constructor
	 *
	 * @param   string  $name
	 *
	 * @since   2.4.1
	 */
	public function __construct($name = 'manufacturer')
	{
		parent::__construct('com_sellacious', $name, ['default'], 'id');

		$this->key2 = 'category_id';
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array  The generated segments
	 *
	 * @since   2.4.1
	 */
	public function build(array &$query)
	{
		try
		{
			$segments = [];

			if (isset($query[$this->key]))
			{
				// Compute the manufacturer slug segment
				$segment = $this->getManufacturerSegment($query[$this->key]);

				if ($segment)
				{
					$segments[] = $segment;

					unset($query[$this->key]);
				}
			}
			elseif (!isset($this->item->query[$this->key]) || $this->item->query[$this->key] <= 0)
			{
				// We cannot proceed as we do not have the primary key anywhere
				return [];
			}

			if (isset($query[$this->key2]))
			{
				// Compute the categories slug segments
				$parts = $this->getCategorySegments($query[$this->key2]);

				if ($parts)
				{
					$segments = array_merge($segments, $parts);

					unset($query[$this->key2]);
				}
			}
		}
		catch (Exception $e)
		{
			// Ignore, the query parameter remains and no segments are added
			$segments = [];
		}

		return $segments;
	}

	/**
	 * Parse the sef route segments for the given query URL
	 *
	 * @param   array  $segments  The SEF route segments
	 * @param   array  $vars      The already evaluated variables
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	public function parse(array &$segments, array $vars = [])
	{
		$variables = [];

		// If we have a manufacturer id already evaluated, then we need to spare the segment
		$mid = isset($vars[$this->key]) ? (int) $vars[$this->key] : 0;

		if ($mid)
		{
			$variables[$this->key] = $mid;
		}
		elseif (count($segments))
		{
			$mid = $this->getManufacturerId($segments[0]);

			if ($mid)
			{
				array_shift($segments);

				$variables[$this->key] = $mid;
			}
			else
			{
				throw new RouteNotFoundException('The selected manufacturer does not exist');
			}
		}

		// If we have a category id already evaluated,
		// then we need to find child categories with given segments
		$parentId = isset($vars[$this->key2]) && $vars[$this->key2] > 1 ? (int) $vars[$this->key2] : 0;

		if (count($segments))
		{
			$catid = $this->getCategoryId($segments, $parentId);

			if ($catid)
			{
				array_splice($segments, 0);

				$variables[$this->key2] = $catid;
			}
			else
			{
				throw new RouteNotFoundException('Selected category does not exist');
			}
		}
		elseif ($parentId)
		{
			$variables[$this->key2] = $parentId;
		}

		return $variables;
	}

	/**
	 * Get the manufacturer slug
	 *
	 * @param   int  $id
	 *
	 * @return  string
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.1
	 */
	protected function getManufacturerSegment($id)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.alias')
			->from($db->qn('#__sellacious_manufacturers', 'a'))
			->where('a.user_id = ' . (int) $id);

		return (string) $db->setQuery($query)->loadResult();
	}

	/**
	 * Get the manufacturer id for the route segments,
	 * optionally under a parent if a parent id is already available
	 *
	 * @param   string  $segment
	 *
	 * @return  int
	 *
	 * @since   2.4.1
	 */
	protected function getManufacturerId($segment)
	{
		$db  = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.user_id')
			->from($db->qn('#__sellacious_manufacturers', 'a'))
			->where('a.alias = ' . $db->q($segment));

		return (int) $db->setQuery($query)->loadResult();
	}

	/**
	 * Remove parameters that are already in the menu item
	 *
	 * @param   array  $query
	 *
	 * @return  static
	 *
	 * @since   2.4.2
	 */
	protected function cleanup(array &$query)
	{
		parent::cleanup($query);

		if ($this->key2 && isset($this->item->query[$this->key2], $query[$this->key2]))
		{
			if ($this->item->query[$this->key2] === $query[$this->key2])
			{
				unset($query[$this->key2]);
			}
		}

		return $this;
	}
}
