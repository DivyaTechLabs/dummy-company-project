<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;
use Sellacious\TestMode\TestModeHelper;

/**
 * View to edit
 */
class SellaciousViewOrder extends SellaciousView
{
	/** @var  JObject */
	protected $state;

	/** @var  Registry */
	protected $item;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl
	 *
	 * @return  mixed
	 *
	 * @since   1.2.0
	 */
	public function display($tpl = null)
	{
		$this->state = $this->get('State');
		$this->item  = $this->get('Item');

		// Check for errors.
		if (count($errors = $this->get('Errors')))
		{
			JLog::add(implode("\n", $errors), JLog::WARNING, 'jerror');

			return false;
		}

		// If Test Mode usage is allowed, and order doesn't match the selected mode, then go back to orders page
		$orderInTestMode  = $this->item->get('test_mode') == 1;
		$isTestModeActive = TestModeHelper::isActive();

		if ($isTestModeActive xor $orderInTestMode)
		{
			$this->app->redirect(JRoute::_('index.php?option=com_sellacious&view=orders', false));
			return false;
		}

		$allowed = true;
		$me      = JFactory::getUser();
		$orderId = $this->item->get('id');
		$secret  = $this->app->input->getString('secret');
		$pks     = $this->app->getUserState('com_sellacious.order.view.authorised', array());

		if (strlen($secret))
		{
			// Password must be at least 6 characters long
			$password = substr($this->item->get('cart_hash'), 0, max(6, strlen($secret)));

			if ($secret != $password)
			{
				// New password entered incorrectly, un-authorise this order now
				$pks = array_diff($pks, array($orderId));
			}
			else
			{
				// New password entered correctly, authorise this order now
				$pks[] = (int) $orderId;
			}

			$this->app->setUserState('com_sellacious.order.view.authorised', array_unique($pks));
		}

		if (!in_array($orderId, $pks) && ($me->guest || $me->id != $this->item->get('customer_uid')))
		{
			$allowed = false;
		}

		$isPaid = $this->helper->order->isPaid($orderId);

		if (!$allowed)
		{
			$this->setLayout('password');
		}
		elseif (!$isPaid)
		{
			$this->setLayout('payment');
		}
		elseif ($this->_layout == 'payment')
		{
			$this->setLayout('default');
		}

		/** @var  JDocumentHtml  $doc */
		$doc    = JFactory::getDocument();

		$callScript   = $this->app->getUserState('com_sellacious.call_script_flag');
		$paymentState = $this->app->getUserState('com_sellacious.call_script_payment_state');

		if ($callScript)
		{
			$config = ConfigHelper::getInstance('com_distyman_seo');

			if ($paymentState == 'success')
			{
				$orderSuccessScript = $config->get('analytics.order_success_script');

				if ($orderSuccessScript)
				{
					$doc->addCustomTag($orderSuccessScript);
				}
			}
			elseif ($paymentState == 'failure')
			{
				$orderFailureScript = $config->get('analytics.order_failure_script');

				if ($orderFailureScript)
				{
					$doc->addCustomTag($orderFailureScript);
				}
			}

			$this->app->setUserState('com_sellacious.call_script_flag', null);
			$this->app->setUserState('com_sellacious.call_script_payment_state', null);
		}

		$doc->setTitle('Order - ' . $this->item->get('order_number'));

		return parent::display($tpl);
	}

	/**
	 * Method to get RMA form modal layout html
	 *
	 * @param   string    $context    RMA Context
	 * @param   stdClass  $orderItem  Order Item object
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getRmaFormLayout($context, $orderItem = null)
	{
		if (!$context)
		{
			return '';
		}

		$order   = $this->item;
		$orderId = $order->get('id');
		$url     = 'index.php?option=com_sellacious&view=order&layout=rmarequest&context=' . $context . '&id=' . $orderId . '&tmpl=component';

		if ($orderItem)
		{
			$url .= '&item_uid=' . $orderItem->item_uid;
		}

		$name    = $orderItem ? $context . '-form-' . $orderItem->id : 'order-' . $context . '-form-' . $orderId;
		$title   = $orderItem ? trim(sprintf('%s - %s', $orderItem->product_title, $orderItem->variant_title), '- ') : '#' . $order->get('order_number');
		$options = array('backdrop' => 'static', 'scrollable' => true, 'url' => $url);

		return JHtml::_('ctechBootstrap.modal', $name, $title, '', '', $options);
	}
}
