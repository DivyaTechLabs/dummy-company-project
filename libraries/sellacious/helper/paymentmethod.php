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

use Joomla\Registry\Registry;
use Sellacious\TestMode\TestModeHelper;
use Sellacious\Transaction\TransactionHelper;

/**
 * Sellacious helper.
 *
 * @since  1.3.0
 */
class SellaciousHelperPaymentMethod extends SellaciousHelperBase
{
	/**
	 * Discover new payment method plugins and load them into our payment method table
	 *
	 * @return  int
	 *
	 * @since   1.3.0
	 */
	public function discover()
	{
		$filter    = array('list.select' => 'a.handler', 'list.group' => 'a.handler');
		$installed = $this->loadColumn($filter);
		$handlers  = $this->getHandlers();
		$count     = 0;

		foreach ($handlers as $handler => $title)
		{
			if (!in_array($handler, $installed))
			{
				$table = $this->getTable();
				$table->set('title', $title);
				$table->set('description', '');
				$table->set('handler', $handler);
				$table->set('success_status', '');
				$table->set('percent_fee', '0');
				$table->set('flat_fee', '0');
				$table->set('state', '0');

				$table->check();
				$table->store();

				$count++;
			}
		}

		return $count;
	}

	/**
	 * Get all active handlers from sellacious payment plugins
	 *
	 * @param   string  $context
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   1.3.0
	 */
	public function getHandlers($context = null)
	{
		$handlers   = array();
		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onCollectHandlers', array('com_sellacious.payment', &$handlers, $context));

		return $handlers;
	}

	/**
	 * Check if payment method supports automatic refund
	 *
	 * @param   string  $handlerName  Name of the payment method
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function isAutoRefundSupported($handlerName)
	{
		$dispatcher = $this->helper->core->loadPlugins();
		$handlers   = $this->getHandlers();

		foreach ($handlers as $handler => $title)
		{
			if ($handler == $handlerName)
			{
				$responses = $dispatcher->trigger('onCheckSupportedValue', array('com_sellacious.payment', 'refund', $handlerName));

				if (in_array(true, $responses, true))
				{
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Check if payment method supports refund more than the amount paid
	 * By default, no payment gateway supports this unless told otherwise (explicitly)
	 *
	 * @param   string  $handlerName  Name of the payment method
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function isExtraRefundSupported($handlerName)
	{
		$dispatcher = $this->helper->core->loadPlugins();
		$handlers   = $this->getHandlers();

		if (isset($handlers[$handlerName]))
		{
			$responses = $dispatcher->trigger('onCheckSupportedValue', array('com_sellacious.payment', 'extra_refund', $handlerName));

			if (in_array(true, $responses, true))
			{
				return true;
			}
		}

		return false;
	}

	/**
	 * Get a payment method form from sellacious payment plugins
	 *
	 * @param   object|int  $method  Method object or the method_id for which to load the form
	 *
	 * @return  JForm
	 */
	public function getForm($method)
	{
		if (is_numeric($method))
		{
			$method = $this->getItem($method);
		}

		$dispatcher = $this->helper->core->loadPlugins();
		$result     = $dispatcher->trigger('onLoadPaymentForm', array('com_sellacious.payment.cart', &$method));

		// Skip if something went wrong or no plugin handler could match.
		if (in_array(false, $result, true) || !isset($method->xml))
		{
			return null;
		}

		$form = null;
		$xml  = $method->xml;

		unset($method->xml);

		if ($xml instanceof SimpleXMLElement)
		{
			$fieldsets = $xml->xpath('/form/fieldset[@name="payment"]');
			$fGroups   = $xml->xpath('/form/fieldset[@name="payment"]/fields[@name="params"]');

			// Create empty form if xml is not valid or incomplete.
			if (count($fieldsets) == 0 || count($fGroups) == 0)
			{
				$xml = new SimpleXMLElement('<form><fieldset name="payment"></fieldset></form>');
			}

			$fieldsets = $xml->xpath('/form/fieldset[@name="payment"]');

			$fld = $fieldsets[0]->addChild('field');
			$fld->addAttribute('name', 'method_id');
			$fld->addAttribute('id', 'method_' . $method->id);
			$fld->addAttribute('type', 'hidden');
			$fld->addAttribute('default', $method->id);

			$formName = 'com_sellacious.payment.' . $method->handler . '.method' . $method->id;
			$form     = JForm::getInstance($formName, $xml->asXML(), array('control' => 'jform'));

			// Skip if JForm could not be built.
			if ($form instanceof JForm)
			{
				$results = $dispatcher->trigger('onContentPrepareForm', array($form, array()));

				if (count($results) && in_array(false, $results, true))
				{
					$form = null;

					JLog::add(JText::sprintf('COM_SELLACIOUS_PAYMENTMETHOD_PREPROCESS_FAILED', $method->title), JLog::WARNING);
				}
			}
		}

		return $form;
	}

	/**
	 * Get a list of payment methods applicable for the selected context. This also skips methods with missing handlers.
	 * Optionally we can also get the form for each payment methods along the method object.
	 *
	 * @param   string  $context     Selected context for which to load the methods. such as: cart, addfund
	 * @param   int     $sellerUid   Seller_uid if single seller otherwise 0
	 * @param   bool    $withForm    Whether to load the method form as well, a 'form' property will be appended to each method object.
	 * @param   int     $userId      The user id for which to retrieve the payment methods/ false = guest_checkout
	 * @param   int     $orderId     The order id/transaction id etc, whatever is relevant for the said context
	 * @param   bool    $activeOnly  Get only active records or not
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 */
	public function getMethods($context, $sellerUid = 0, $withForm = false, $userId = null, $orderId = 0, $activeOnly = true)
	{
		$methods      = array();
		$handlers     = $this->getHandlers($context);
		$isSubscribed = $this->helper->access->isSubscribed();
		$user         = JFactory::getUser($userId ?: null);
		$hasCredit    = false;
		$gCurrency    = null;
		$uLimit       = 0;
		$filters      = array('list.order' => 'a.ordering ASC');

		if ($activeOnly)
		{
			$filters['state'] = 1;
		}

		// If Test mode switch is inaccessible, then by default live methods will be shown
		$filters['is_live'] = (int) !TestModeHelper::isActive();

		if ($sellerUid)
		{
			$filters['list.where'] = '(seller_uid = 0 OR seller_uid = ' . (int) $sellerUid . ')';
		}
		else
		{
			$filters['seller_uid'] = '0';
		}

		$items = $this->loadObjectList($filters);

		// Find defined credit limit
		if ($isSubscribed)
		{
			$filters   = array('list.select' => 'a.credit_limit', 'user_id' => $user->id);
			$uLimit    = $this->helper->client->loadResult($filters);
			$gCurrency = $this->helper->currency->getGlobal('code_3');
			$hasCredit = abs($uLimit) >= CURRENCY_PRECISION;
		}

		foreach ($items as $method)
		{
			$this->helper->translation->translateRecord($method, 'sellacious_paymentmethod');

			$contexts = (array) json_decode($method->contexts, true);
			$mContext = in_array($context, $contexts);
			$mHandler = array_key_exists($method->handler, $handlers);

			// Handler available and context matched
			if (!$mContext || !$mHandler)
			{
				continue;
			}

			$method->params = json_decode($method->params) ?: array();
			$registry       = new Registry($method);

			// Let the plugins modify the object if needed
			$dispatcher  = $this->helper->core->loadPlugins();
			$plugin_args = array('com_sellacious.paymentmethod.' . $context, $registry, $orderId);
			$responses   = $dispatcher->trigger('onBeforeLoadPaymentMethod', $plugin_args);

			// Validate plugin responses for payment methods
			if (in_array(false, $responses, true))
			{
				continue;
			}

			$method = $registry->toObject();
			$params = $registry->extract('params');

			$useCredit = $isSubscribed && $params->get('use_credit');

			// Check guest checkout allowed or not + no credit for guest checkout
			if ($userId === false && (!$method->allow_guest || $useCredit))
			{
				continue;
			}

			// Check for credit limit
			$crLimit = null;

			if ($useCredit)
			{
				if (!$hasCredit && !$params->get('credit_everyone'))
				{
					continue;
				}

				list($balAmt) = TransactionHelper::getUserBalance($user->id, $gCurrency);

				$cDef    = $params->get('credit_default');
				$crLimit = $balAmt + ($hasCredit ? $uLimit : $cDef);
			}

			$method->credit_limit = $crLimit;

			// Form required for each method object
			if ($withForm)
			{
				$method->form = $this->getForm($method);

				if (!isset($method->form))
				{
					continue;
				}
			}

			$plugin_args = array('com_sellacious.paymentmethod.' . $context, $registry);
			$responses   = $dispatcher->trigger('onAfterLoadPaymentMethod', $plugin_args);

			// Collect for output
			$methods[] = $method;
		}

		return $methods;
	}

	/**
	 * Get a payment method by id
	 * Optionally we can also get the form for each payment methods along the method object.
	 *
	 * @param   int   $id        The method id
	 * @param   bool  $withForm  Whether to load the method form as well, a 'form' property will be appended to each method object.
	 *
	 * @return  stdClass
	 */
	public function getMethod($id, $withForm = false)
	{
		$handlers = $this->getHandlers();
		$method   = $this->loadObject(array('id' => $id));
		$mHandler = $method ? array_key_exists($method->handler, $handlers) : false;

		if (!$mHandler)
		{
			return null;
		}

		// Using current active user instead of the cart user. Need to fix this when fully implementing utilisation of other cart user.
		$user      = JFactory::getUser();
		$filters   = array('list.select' => 'a.credit_limit', 'user_id' => $user->id);
		$gCurrency = $this->helper->currency->getGlobal('code_3');
		$uLimit    = $this->helper->client->loadResult($filters);
		$hasCredit = abs($uLimit) >= CURRENCY_PRECISION;

		$params = new Registry($method->params);
		$cUse   = $params->get('use_credit');
		$cAll   = $params->get('credit_everyone');
		$cDef   = $params->get('credit_default');

		if (!$cUse)
		{
			$method->credit_limit = null;
		}
		elseif ($hasCredit || $cAll)
		{
			list($balAmt) = TransactionHelper::getUserBalance($user->id, $gCurrency);

			$method->credit_limit = $balAmt + ($hasCredit ? $uLimit : $cDef);
		}
		else
		{
			// Skip this payment method as this is not available for current user
			return null;
		}

		// If no form requested then we are ready. Payment may later fail when form is loaded, coz we didn't verify form yet.
		if (!$withForm)
		{
			return $method;
		}

		$method->form = $this->getForm($method);

		return (isset($method->form) && $method->form instanceof JForm) ? $method : null;
	}

	/**
	 * Method to restore mode for a method (live or sandbox)
	 *
	 * @param   int  $id  Payment method id
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function restoreMode($id)
	{
		$table = SellaciousTable::getInstance('PaymentMethod');
		$table->load($id);

		if (!$table->get('id'))
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_PAYMENTMETHOD_INVALID_RECORD', $id));
		}

		$params = new Registry($table->get('params'));
		$mode   = $params->get('api_mode');

		// Default live if param not available
		$table->set('is_live', ($mode !== null && $mode == 'sandbox') ? 0 : 1);
		$table->check();
		$table->store();

		// Trigger the onAfterSave event.
		$dispatcher = JEventDispatcher::getInstance();
		$dispatcher->trigger('OnContentAfterSave', array('com_sellacious.paymentmethod', &$table, false));

		return true;
	}
}
