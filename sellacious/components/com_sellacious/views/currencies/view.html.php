<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/**
 * View class for a list of Sellacious.
 */
class SellaciousViewCurrencies extends SellaciousViewList
{
	/** @var  string */
	protected $action_prefix = 'currency';

	/** @var  string */
	protected $view_item = 'currency';

	/** @var  string */
	protected $view_list = 'currencies';

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  1.6
	 */
	protected function addToolbar()
	{
		if ($this->helper->access->check('currency.edit.forex'))
		{
			JToolBarHelper::apply('currencies.save', 'JTOOLBAR_APPLY');
			JToolBarHelper::custom('currencies.updateForex', 'refresh.png', 'refresh_f2.png', 'COM_SELLACIOUS_CURRENCY_FOREX_REFRESH', false);
		}

		parent::addToolbar();
	}
}
