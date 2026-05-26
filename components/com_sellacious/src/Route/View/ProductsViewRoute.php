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
use Joomla\CMS\Router\Exception\RouteNotFoundException;
use Sellacious\Component\ComSellacious\Route\BaseViewRoute;
use Sellacious\Component\ComSellacious\Route\Traits\CategoryRouteTrait;
use Sellacious\Component\ComSellacious\Route\Traits\PreprocessRouteTrait;
use SellaciousHelper;

defined('_JEXEC') or die;

/**
 * ProductsViewRoute
 *
 * @since  2.4.1
 */
class ProductsViewRoute extends BaseViewRoute
{
	use PreprocessRouteTrait;
	use CategoryRouteTrait;

	/**
	 * The helper instance
	 *
	 * @var    SellaciousHelper
	 *
	 * @since  2.4.4
	 */
	protected $helper;

	/**
	 * Constructor
	 *
	 * @param   string  $name
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.1
	 */
	public function __construct($name = 'products')
	{
		parent::__construct('com_sellacious', $name, ['default', 'search'], 'category_id');

		$this->helper = SellaciousHelper::getInstance();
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
		// It's important to quit here because Joomla may already
		// have found a matching menu item, and we do NOT have the record id value to use
		if (!isset($query[$this->key]))
		{
			return [];
		}

		try
		{
			// Compute the category path segments
			$segments = $this->getCategorySegments($query[$this->key]);

			if ($segments)
			{
				unset($query[$this->key]);
			}
		}
		catch (Exception $e)
		{
			// Ignore, the query parameter remains and no segments are added
			$segments = [];
		}

		if (isset($query['manufacturer_id']))
		{
			$mfrAlias = (string) $this->helper->manufacturer->loadResult(['list.select' => 'a.alias', 'user_id' => $query['manufacturer_id']]);

			if ($mfrAlias !== '')
			{
				$query['mfr'] = $mfrAlias;

				unset($query['manufacturer_id']);
			}
		}

		if (isset($query['shop_uid']))
		{
			$sellerAlias = (string) $this->helper->seller->loadResult(['list.select' => 'a.title', 'user_id' => $query['shop_uid']]);

			if ($sellerAlias !== '')
			{
				$query['distributor'] = $sellerAlias;

				unset($query['shop_uid']);
			}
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

		// If we have a category id already evaluated,
		// then we need to find child categories with given segments
		$parentId = isset($vars[$this->key]) && $vars[$this->key] > 1 ? (int) $vars[$this->key] : 0;

		$catid = count($segments) ? $this->getCategoryId($segments, $parentId) : $parentId;

		if ($catid)
		{
			array_splice($segments, 0);

			$variables[$this->key] = $catid;
		}
		else
		{
			throw new RouteNotFoundException('Selected category does not exist');
		}

		if (isset($vars['mfr']))
		{
			$mfrId = (int) $this->helper->manufacturer->loadResult(['list.select' => 'a.user_id', 'alias' => $vars['mfr']]);

			if ($mfrId)
			{
				$variables['manufacturer_id'] = $mfrId;
			}
			else
			{
				throw new RouteNotFoundException('Selected manufacturer does not exist');
			}
		}

		if (isset($vars['distributor']))
		{
			$shopUid = (int) $this->helper->seller->loadResult(['list.select' => 'a.user_id', 'title' => $vars['distributor']]);

			if ($shopUid)
			{
				$variables['shop_uid'] = $shopUid;
			}
			else
			{
				throw new RouteNotFoundException('Selected store does not exist');
			}
		}

		return $variables;
	}
}
