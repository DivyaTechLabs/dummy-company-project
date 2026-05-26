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

/**
 * Form Field class for order statuses
 *
 */
class JFormFieldOrderStatus extends JFormFieldList
{
	/**
	 * The field type.
	 *
	 * @var  string
	 */
	protected $type = 'OrderStatus';

	/**
	 * Method to get the field options.
	 *
	 * @return  array  The field option objects.
	 *
	 * @throws  Exception
	 *
	 * @since   1.6
	 */
	protected function getOptions()
	{
		$this->value = is_object($this->value) ? get_object_vars($this->value) : $this->value;

		$context    = (string) $this->element['context'];
		$statusType = (string) $this->element['status_type'];

		$show_context = $this->element['show_context'] == 'true';

		$options = array();
		$helper  = SellaciousHelper::getInstance();
		$filters = array('list.from'  => '#__sellacious_statuses', 'state' => 1);

		if ($context)
		{
			$filters['context'] = explode(',', $context);
		}

		if ($statusType)
		{
			$filters['type'] = explode(',', $statusType);
		}

		$items = $helper->order->loadObjectList($filters);

		foreach ($items as $item)
		{
			$helper->translation->translateRecord($item, 'sellacious_status');

			if ($show_context)
			{
				if ($item->context == 'order.physical')
				{
					$item->title = $item->title . ' (P)';
				}
				elseif ($item->context == 'order.electronic')
				{
					$item->title = $item->title . ' (E)';
				}
				elseif ($item->context == 'order.package')
				{
					$item->title = $item->title . ' (Pkg)';
				}
			}

			$options[] = JHtml::_('select.option', $item->id, $item->title, array('option.attr' => 'optionattr', 'attr' => array('data-group' => $item->context)));
		}

		return array_merge(parent::getOptions(), $options);
	}
}
