<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty<hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Component\ComSellacious\Route\View;

use Joomla\CMS\Router\Exception\RouteNotFoundException;
use Sellacious\Component\ComSellacious\Route\BaseViewRoute;
use Sellacious\Component\ComSellacious\Route\Traits\PreprocessRouteTrait;

defined('_JEXEC') or die;

/**
 * ResetViewRoute
 *
 * @since  2.6.2
 */
class ResetViewRoute extends BaseViewRoute
{
	use PreprocessRouteTrait;

	/**
	 * Constructor
	 *
	 * @param   string  $name
	 *
	 * @since   2.6.2
	 */
	public function __construct($name = 'reset')
	{
		parent::__construct('com_sellacious', $name);
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array  The generated segments
	 *
	 * @since   2.6.2
	 */
	public function build(array &$query): array
	{
		return [];
	}

	/**
	 * Parse the sef route segments for the given query URL
	 *
	 * @param   array  $segments  The SEF route segments
	 * @param   array  $vars      The already evaluated variables
	 *
	 * @return  array
	 *
	 * @since   2.6.2
	 */
	public function parse(array &$segments, array $vars = []): array
	{
		if (count($segments) > 0)
		{
			// We must disallow any excess slugs
			throw new RouteNotFoundException('Page not found');
		}

		return [];
	}
}
