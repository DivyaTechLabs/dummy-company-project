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

JFormHelper::loadFieldClass('GroupedList');

class JFormFieldPaymentMethod extends JFormFieldGroupedList
{
	/**
	 * The field type.
	 *
	 * @var  string
	 */
	protected $type = 'PaymentMethod';

	/**
	 * Get payment method options divided into active/inactive groups
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getGroups()
	{
		$helper     = SellaciousHelper::getInstance();
		$context    = (string) $this->element['context'] ?: 'cart';
		$activeOnly = !((string) $this->element['active_only'] == 'false');
		$grouped    = (string) $this->element['grouped'] == 'true';

		$groups      = parent::getGroups();
		$lblActive   = JText::_('COM_SELLACIOUS_PAYMENTMETHOD_ACTIVE_LABEL');
		$lblInactive = JText::_('COM_SELLACIOUS_PAYMENTMETHOD_INACTIVE_LABEL');

		if (!isset($groups[$lblActive]))
		{
			$groups[$lblActive] = [];
		}

		if (!isset($groups[$lblInactive]))
		{
			$groups[$lblInactive] = [];
		}

		$items = $helper->paymentMethod->getMethods($context, 0, false, null, 0, $activeOnly);

		foreach ($items as $item)
		{
			if ($grouped)
			{
				if ($item->state == 1)
				{
					$option = JHtml::_('select.option', $item->id, $item->title);
					array_unshift($groups[$lblActive], $option);
				}
				elseif ($item->state == 0)
				{
					$option = JHtml::_('select.option', $item->id, $item->title);
					array_unshift($groups[$lblInactive], $option);
				}
			}
			else
			{
				$groups[][] = JHtml::_('select.option', $item->id, $item->title);
			}
		}

		return $groups;
	}
}
