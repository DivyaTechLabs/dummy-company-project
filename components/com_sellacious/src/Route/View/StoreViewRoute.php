<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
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
 * StoreViewRoute
 *
 * @since  2.5.2
 */
class StoreViewRoute extends BaseViewRoute
{
	use PreprocessRouteTrait;
	use CategoryRouteTrait;

	/**
	 * The second key parameter name for this view
	 *
	 * @var  string
	 *
	 * @since   2.5.2
	 */
	protected $key2;

	/**
	 * Constructor
	 *
	 * @param   string  $name
	 *
	 * @since   2.5.2
	 */
	public function __construct($name = 'store')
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
	 * @since   2.5.2
	 */
	public function build(array &$query)
	{
		try
		{
			$segments = [];

			if (isset($query[$this->key]))
			{
				$segment = $this->getStoreSegment($query[$this->key]);

				if ($segment)
				{
					$segments[] = $segment;

					unset($query[$this->key]);
				}
			}
			elseif (!isset($this->item->query[$this->key]) || $this->item->query[$this->key] <= 0)
			{
				return [];
			}

			if (isset($query[$this->key2]))
			{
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
	 * @since   2.5.2
	 */
	public function parse(array &$segments, array $vars = [])
	{
		$variables = [];

		if (isset($vars[$this->key]) && $vars[$this->key] > 0)
		{
			$variables[$this->key] = (int) $vars[$this->key];
		}
		elseif (count($segments))
		{
			$sId = $this->getStoreId($segments[0]);

			if ($sId)
			{
				array_shift($segments);

				$variables[$this->key] = $sId;
			}
			else
			{
				throw new RouteNotFoundException('The selected store does not exist');
			}
		}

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
	 * Get the store slug
	 *
	 * @param   int  $id
	 *
	 * @return  string
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.5.2
	 */
	protected function getStoreSegment($id)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.alias')
			->from($db->qn('#__sellacious_sellers', 'a'))
			->where('a.user_id = ' . (int) $id);

		return (string) $db->setQuery($query)->loadResult();
	}

	/**
	 * Get the store id for the route segments,
	 * optionally under a parent if a parent id is already available
	 *
	 * @param   string  $segment
	 *
	 * @return  int
	 *
	 * @since   2.5.2
	 */
	protected function getStoreId($segment)
	{
		$db  = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.user_id')
			->from($db->qn('#__sellacious_sellers', 'a'))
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
	 * @since   2.5.2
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
