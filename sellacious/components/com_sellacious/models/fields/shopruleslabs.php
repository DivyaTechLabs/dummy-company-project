<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

JFormHelper::loadFieldClass('ShippingSlabs');

/**
 * Form Field class for the Joomla Framework.
 *
 * @since   1.7.0
 */
class JFormFieldShopruleSlabs extends JFormFieldShippingSlabs
{
	/**
	 * The field type.
	 *
	 * @var   string
	 *
	 * @since   1.7.0
	 */
	protected $type = 'ShopruleSlabs';

	/**
	 * The rule type.
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $ruleType = 'shoprule';
}
