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

JFormHelper::loadFieldClass('List');

/**
 * Form Field class for the number list.
 *
 * @since   2.4.0
 */
class JFormFieldNumberList extends JFormFieldList
{
	/**
	 * The field type.
	 *
	 * @var     string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'numberlist';

	/**
	 * Method to get the field options.
	 *
	 * @return  array  The field option objects.
	 *
	 * @since   2.4.0
	 */
	protected function getOptions()
	{
		$options = array();
		$start   = (int) $this->element['start'] ?: 0;
		$limit   = (int) $this->element['limit'] ?: 10;
		$prefix  = (string) $this->element['prefix'] ?: '';

		for ($i = $start; $i <= $limit; $i++)
		{
			$options[] = JHtml::_('select.option', $i, $prefix . $i, 'value', 'text');
		}

		return array_merge(parent::getOptions(), $options);
	}

}
