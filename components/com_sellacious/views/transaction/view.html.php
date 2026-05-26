<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/**
 * View to edit
 *
 * @since   2.4.0
 */
class SellaciousViewTransaction extends SellaciousViewForm
{
	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $action_prefix = 'transaction';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_item = 'transaction';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_list = 'transactions';

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  Sub-layout to load
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	public function display($tpl = null)
	{
		$this->helper->core->checkGuest();

		$config       = ConfigHelper::getInstance('com_sellacious');
		$showAddFund  = $config->get('show_transaction_add_fund', 1);
		$showWithdraw = $config->get('show_transaction_place_withdrawal', 1);

		$type         = $this->app->getUserState('com_sellacious.edit.transaction.type');

		if (($type == 'addfund' && !$showAddFund) || ($type == 'withdraw' && !$showWithdraw))
		{
			JLog::add(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'), JLog::WARNING, 'jerror');

			$this->app->redirect(JRoute::_('index.php?option=com_sellacious&view=transactions'));
		}

		return parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function addToolbar()
	{
		JToolbarHelper::title(JText::_('COM_SELLACIOUS_TRANSACTION_ADD_FUND'), 'file');
	}
}
