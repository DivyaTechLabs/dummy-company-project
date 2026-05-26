<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

JFormHelper::loadFieldClass('list');

class JFormFieldExchangeDays extends JFormFieldList
{
	/**
	 * The field type
	 *
	 * @var	 string
	 */
	protected $type = 'ExchangeDays';

	/**
	 * Method to get a list of options for a list input.
	 *
	 * @return	array  An array of JHtml options.
	 */
	protected function getOptions()
	{
		$helper = SellaciousHelper::getInstance();
		$filter = array(
			'list.select' => 'a.id, a.path, a.state, a.original_name, a.doc_reference',
			'table_name'  => 'config',
			'context'     => 'purchase_exchange_icon',
			'record_id'   => '2',
			'state'       => '1',
		);

		$options = array();
		$values  = $helper->media->loadObjectList($filter);

		foreach ($values as $value)
		{
			$text      = JText::plural('COM_SELLACIOUS_CONFIG_EXCHANGE_POLICY_DAYS_N', $value->doc_reference);
			$options[] = JHtml::_('select.option', $value->doc_reference, $text);
		}

		$options = array_merge(parent::getOptions(), $options);

		return $options;
	}
}
