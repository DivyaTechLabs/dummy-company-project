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
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

JFormHelper::loadFieldClass('list');

class JFormFieldPaymentHandler extends JFormFieldList
{
	/**
	 * The field type.
	 *
	 * @var	 string
	 */
	protected $type = 'PaymentHandler';

	/**
	 * Method to get a list of options for a list input.
	 *
	 * @return  array  An array of JHtml options.
	 */
	protected function getOptions()
	{
		$options  = array();
		$helper   = SellaciousHelper::getInstance();
		$handlers = $helper->paymentMethod->getHandlers();

		$config          = ConfigHelper::getInstance('com_sellacious');
		$allowedHandlers = $config->get('seller_payment_methods');

		asort($handlers);

		foreach ($handlers as $handler => $handler_name)
		{
			if ($helper->access->check('paymentmethod.create') && $helper->access->check('paymentmethod.edit'))
			{
				$options[] = JHtml::_('select.option', $handler, $handler_name);
			}
			else
			{
				if (empty($allowedHandlers) || in_array($handler, $allowedHandlers))
				{
					$options[] = JHtml::_('select.option', $handler, $handler_name);
				}
			}
		}

		return array_merge(parent::getOptions(), $options);
	}
}
