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

JFormHelper::loadFieldClass('list');

/**
 * Field to provide a list to select a different title for Product Quantity
 *
 * @since   2.4.0
 */
class JFormFieldQuantityTitle extends JFormFieldList
{
	/**
	 * The field type.
	 *
	 * @var     string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'QuantityTitle';

	/**
	 * Method to get a list of options for a list input.
	 *
	 * @return	array  An array of JHtml options.
	 *
	 * @since   2.4.0
	 */
	protected function getOptions()
	{
		$options   = parent::getOptions();
		$options[] = JHtml::_('select.option', 'Quantity', JText::_('COM_SELLACIOUS_CONFIG_FIELD_PRODUCT_QTY_TITLE_OPTION_QUANTITY'));
		$options[] = JHtml::_('select.option', 'Hours', JText::_('COM_SELLACIOUS_CONFIG_FIELD_PRODUCT_QTY_TITLE_OPTION_HOURS'));

		$allowOther = (string) $this->element['allow_other'] == 'false' ? false : true;

		if ($allowOther)
		{
			$options[] = JHtml::_('select.option', 'Other', JText::_('COM_SELLACIOUS_CONFIG_FIELD_PRODUCT_QTY_TITLE_OPTION_OTHER'));
		}

		return $options;
	}
}
