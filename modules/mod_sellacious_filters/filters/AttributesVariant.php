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
 * @package  Sellacious\ProductsFilter
 *
 * @since    2.4.0
 */
class AttributesVariant extends Attributes
{
	/**
	 * Name for this filter class
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $name = 'variant_attributes';

	/**
	 * Scope of specification form fields
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $scope = 'variant';

	/**
	 * Method to render the frontend filter vue template
	 *
	 * @param   string  $prefix
	 * @param   string  $name
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function renderTemplates($prefix, $name = null)
	{
		parent::renderTemplates($prefix, $name ?: 'attributes');
	}
}
