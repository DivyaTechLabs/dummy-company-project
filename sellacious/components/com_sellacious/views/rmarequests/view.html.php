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

use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;

/**
 * View class for a list of order items.
 *
 * @since  2.4.0
 */
class SellaciousViewRmarequests extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $action_prefix = 'rmarequest';

	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $view_item = 'rmarequest';

	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $view_list = 'rmarequests';

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  mixed
	 *
	 * @since    2.4.0
	 */
	public function display($tpl = null)
	{
		$this->state = $this->get('State');

		// Show warning if any of the RMA contexts are disabled
		$config = ConfigHelper::getInstance('com_sellacious');

		$allow_return       = $config->get('purchase_return', 0);
		$allow_exchange     = $config->get('purchase_exchange', 0);
		$allow_cancellation = $config->get('purchase_cancellation', 1);
		$context_filter     = $this->state->get('filter.context');

		$disabled = array();

		if (!$allow_return && (empty($context_filter) || $context_filter == 'order.item.return'))
		{
			$disabled[] = JText::_('COM_SELLACIOUS_RMAREQUESTS_CONTEXT_RETURN');
		}

		if (!$allow_exchange && (empty($context_filter) || $context_filter == 'order.item.exchange'))
		{
			$disabled[] = JText::_('COM_SELLACIOUS_RMAREQUESTS_CONTEXT_EXCHANGE');
		}

		if (!$allow_cancellation && (empty($context_filter) || $context_filter == 'order.item.cancellation'))
		{
			$disabled[] = JText::_('COM_SELLACIOUS_RMAREQUESTS_CONTEXT_CANCELLATION');
		}

		if ($disabled)
		{
			$this->app->enqueueMessage(JText::sprintf('COM_SELLACIOUS_RMAREQUESTS_WARNING_RMA_DISABLED', implode('/', $disabled)), 'warning');
		}

		return parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @since   2.4.0
	 */
	protected function addToolbar()
	{
		$this->setPageTitle();

		// nothing for now
	}

	/**
	 * Get navigation tabs
	 *
	 * @return  array[]
	 *
	 * @since   2.4.0
	 */
	public function getTabs()
	{
		$tabs = array(
			array(
				'name'  => JText::_('COM_SELLACIOUS_RMAREQUESTS_FILTER_REQUEST_STATUS_OPTION_PENDING_APPROVALS'),
				'value' => SellaciousHelperRmarequest::REQUEST_STATUS_PENDING_PROCESS
			),
			array(
				'name'  => JText::_('COM_SELLACIOUS_RMAREQUESTS_FILTER_REQUEST_STATUS_OPTION_PENDING_PAYMENTS'),
				'value' => SellaciousHelperRmarequest::REQUEST_STATUS_IN_PROCESS
			),
			array(
				'name'  => JText::_('COM_SELLACIOUS_RMAREQUESTS_FILTER_REQUEST_STATUS_OPTION_PROCESSED'),
				'value' => SellaciousHelperRmarequest::REQUEST_STATUS_PROCESSED
			)
		);

		return $tabs;
	}

	/**
	 * Whether a property is empty or not for all items
	 *
	 * @param   $property
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function isPropEmpty($property)
	{
		$value = array_filter(ArrayHelper::getColumn($this->items, $property));

		return empty($value);
	}
}
