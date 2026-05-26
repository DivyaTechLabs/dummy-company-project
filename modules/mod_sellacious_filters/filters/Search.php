<?php
/**
 * @version     2.6.2
 * @package     Sellacious Filters Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
*/
namespace Sellacious\ProductsFilter;

defined('_JEXEC') or die;

/**
 * Filter Class
 *
 * addFilter() is not being overridden here because search filter is already applied on products model
 * so that it works for both Filter and Finder modules.
 *
 * @package  Sellacious\ProductsFilter
 *
 * @since    2.4.0
 */
class Search extends AbstractFilter
{
}
