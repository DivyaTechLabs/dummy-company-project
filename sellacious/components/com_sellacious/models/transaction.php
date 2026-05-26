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

use Joomla\Utilities\ArrayHelper;
use Sellacious\Transaction\TransactionHelper;

/**
 * Sellacious model.
 *
 * @since   1.1.0
 */
class SellaciousModelTransaction extends SellaciousModelAdmin
{
	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object $record A record object.
	 *
	 * @return  boolean  True if allowed to delete the record. Defaults to the permission for the component.
	 *
	 * @since   12.2
	 */
	protected function canDelete($record)
	{
		return $this->helper->access->check('transaction.delete') ||
			($this->helper->access->check('transaction.delete.own') && $record->context_id == JFactory::getUser()->id);

	}

	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object $record A record object.
	 *
	 * @return  boolean  True if allowed to change the state of the record. Defaults to the permission for the component.
	 *
	 * @since   12.2
	 */
	protected function canEditState($record)
	{
		// fixme: check this
		return $this->helper->access->check('transaction.edit.state');
	}

	/**
	 * Method to validate the form data.
	 *
	 * @param   JForm   $form   The form to validate against.
	 * @param   array   $data   The data to validate.
	 * @param   string  $group  The name of the field group to validate.
	 *
	 * @return  mixed  Array of filtered data if valid, false otherwise.
	 *
	 * @see     JFormRule
	 * @see     JFilterInput
	 * @since   12.2
	 */
	public function validate($form, $data, $group = null)
	{
		$type = $this->app->getUserState('com_sellacious.edit.transaction.type');

		$vData = parent::validate($form, $data, $group);

		if ($type === 'addfund')
		{
			if (!isset($vData['mode']) || ($vData['mode'] !== 'direct' && $vData['mode'] !== 'gateway'))
			{
				$this->setError(JText::_('COM_SELLACIOUS_TRANSACTION_ERROR_ADDFUND_MODE_INVALID'));

				return false;
			}

			$vData['currency'] = $this->helper->currency->getGlobal('code_3');
		}
		elseif ($type === 'withdraw')
		{
			$withdrawal = $vData['amount'];

			if (!is_array($withdrawal) || !isset($withdrawal['amount'], $withdrawal['currency']))
			{
				$this->setError(JText::sprintf('COM_SELLACIOUS_TRANSACTION_INVALID_AMOUNT'));
			}

			$currency = $this->helper->currency->getFieldValue($withdrawal['currency'], 'code_3');

			try
			{
				list($balAmt) = TransactionHelper::getUserBalance($vData['user_id'], $currency);

				if ($vData['amount']['amount'] <= CURRENCY_PRECISION_STD)
				{
					throw new Exception(JText::_('COM_SELLACIOUS_TRANSACTION_AMOUNT_GREATER_THEN_ZERO'));
				}

				if (round($balAmt - $withdrawal['amount'], 2) < 0.00)
				{
					$bal_d = $this->helper->currency->display($balAmt, $currency, null);
					$amt_d = $this->helper->currency->display($withdrawal['amount'], $currency, null);

					throw new Exception(JText::sprintf('COM_SELLACIOUS_TRANSACTION_INSUFFICIENT_WALLET_BALANCE', $amt_d, $bal_d));
				}
				$vData['amount']   = $withdrawal['amount'];
				$vData['currency'] = $currency;
			}
			catch (Exception $e)
			{
				$this->setError($e->getMessage());

				return false;
			}
		}

		return $vData;
	}

	/**
	 * Method to allow derived classes to preprocess the data.
	 *
	 * @param   string  $context  The context identifier.
	 * @param   mixed   &$data    The data to be processed. It gets altered directly.
	 * @param   string  $group    The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @since   3.1
	 */
	protected function preprocessData($context, &$data, $group = 'content')
	{
		$me   = JFactory::getUser();
		$type = $this->app->getUserState('com_sellacious.edit.transaction.type');
		$data = is_array($data) ? ArrayHelper::toObject($data) : $data;

		if ($type === 'withdraw')
		{
			$gatewayA = $this->helper->access->check('transaction.withdraw.gateway');
			$gatewayO = $this->helper->access->check('transaction.withdraw.gateway.own');
			$directA  = $this->helper->access->check('transaction.withdraw.direct');
			$directO  = $this->helper->access->check('transaction.withdraw.direct.own');
		}
		else
		{
			$gatewayA = $this->helper->access->check('transaction.addfund.gateway');
			$gatewayO = $this->helper->access->check('transaction.addfund.gateway.own');
			$directA  = $this->helper->access->check('transaction.addfund.direct');
			$directO  = $this->helper->access->check('transaction.addfund.direct.own');
		}

		$modes = array();

		if ($gatewayA || $gatewayO)
		{
			$modes[] = 'gateway';
		}

		if ($directA || $directO)
		{
			$modes[] = 'direct';
		}

		$data->mode = empty($data->mode) || !in_array($data->mode, $modes) ? reset($modes) : $data->mode;

		if ($data->mode === 'gateway')
		{
			if (!$gatewayA)
			{
				$data->user_id = $gatewayO ? $me->id : null;
			}
		}
		elseif ($data->mode === 'direct')
		{
			if (!$directA)
			{
				$data->user_id = $directO ? $me->id : null;
			}
		}
		else
		{
			$data->user_id = null;
		}

		parent::preprocessData($context, $data, $group);
	}

	/**
	 * Method to preprocess the form
	 *
	 * @param   JForm   $form   A form object.
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @throws  Exception  if there is an error loading the form.
	 *
	 * @since   1.6
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		$type = $this->app->getUserState('com_sellacious.edit.transaction.type');
		$data = is_array($data) ? ArrayHelper::toObject($data) : $data;

		if ($type === 'withdraw')
		{
			$form->loadFile('transaction_withdraw');

			$gatewayA = $this->helper->access->check('transaction.withdraw.gateway');
			$gatewayO = $this->helper->access->check('transaction.withdraw.gateway.own');
			$directA  = $this->helper->access->check('transaction.withdraw.direct');
			$directO  = $this->helper->access->check('transaction.withdraw.direct.own');
		}
		else
		{
			$form->loadFile('transaction_addfund');

			$gatewayA = $this->helper->access->check('transaction.addfund.gateway');
			$gatewayO = $this->helper->access->check('transaction.addfund.gateway.own');
			$directA  = $this->helper->access->check('transaction.addfund.direct');
			$directO  = $this->helper->access->check('transaction.addfund.direct.own');
		}

		$modes = array();

		if ($gatewayA || $gatewayO)
		{
			$modes[] = 'gateway';
		}

		if ($directA || $directO)
		{
			$modes[] = 'direct';
		}

		if (count($modes) <= 1)
		{
			$form->setFieldAttribute('mode', 'readonly', 'true');
		}

		$mode = empty($data->mode) || !in_array($data->mode, $modes) ? reset($modes) : $data->mode;

		if (!($mode === 'gateway' && $gatewayA) && !($mode === 'direct' && $directA) && !($gatewayA && $directA))
		{
			$form->setFieldAttribute('user_id', 'type', 'hidden');
			$form->setFieldAttribute('user_id', 'readonly', 'true');
		}

		if ($mode === 'gateway')
		{
			if (!empty($data->payment_method_id))
			{
				$methodForm = $this->helper->paymentMethod->getForm($data->payment_method_id);

				if (isset($methodForm))
				{
					$form->load($methodForm->getXml());
				}
			}
		}
		else
		{
			$form->removeField('payment_method_id');
		}

		parent::preprocessForm($form, $data, $group);
	}

	/**
	 * Method to save the form data.
	 *
	 * @param   array  $record  The form data.
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function save($record)
	{
		$now = JFactory::getDate()->toSql();

		$currency = $record['currency'];

		list($balance) = TransactionHelper::getUserBalance($record['user_id'], $currency);

		$type = $this->app->getUserState('com_sellacious.edit.transaction.type');

		// approved=1 / disapproved=-1 / pending=0 / locked=2 / cancelled=-2
		$data = array(
			'order_id'   => 0,
			'user_id'    => $record['user_id'],
			'context'    => 'user.id',
			'context_id' => $record['user_id'],
			'amount'     => $record['amount'],
			'currency'   => $currency,
			'txn_date'   => $now,
			'user_notes' => $record['user_notes'],
		);

		if ($type === 'withdraw')
		{
			$data['crdr']    = 'dr';
			$data['reason']  = 'withdraw.' . $record['mode'];
			$data['state']   = '2';
			$data['balance'] = round($balance - $record['amount'], 2);
			$data['notes']   = "Fund withdrawal request for ({$record['amount']} {$currency}) from wallet for user {$record['user_id']}.";

			// We need to call a plugin to handle 'gateway' mode transaction. Currently handled by the controller after save.
			$data['payment_method_id'] = isset($record['payment_method_id']) ? $record['payment_method_id'] : null;
			$data['payment_params']    = isset($record['params']) ? $record['params'] : null;
		}
		elseif ($type === 'addfund')
		{
			$data['crdr']    = 'cr';
			$data['reason']  = 'addfund.' . $record['mode'];
			$data['state']   = $record['mode'] === 'direct' ? '1' : '0';
			$data['balance'] = $balance + $record['amount'];
			$data['notes']   = "Add fund " . $this->helper->currency->display($record['amount'], $currency, null, false) . " into wallet for user {$record['user_id']}.";

			// We need to call a plugin to handle 'gateway' mode transaction. Currently handled by the controller after save.
			$data['payment_method_id'] = isset($record['payment_method_id']) ? $record['payment_method_id'] : null;
			$data['payment_params']    = isset($record['params']) ? $record['params'] : null;
		}

		return parent::save($data);
	}

	/**
	 * Update transaction status
	 *
	 * @param   int     $pk
	 * @param   int     $state
	 * @param   string  $message
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function setApprove($pk, $state, $message)
	{
		$me    = JFactory::getUser();
		$now   = JFactory::getDate();
		$table = $this->getTable();

		$table->load($pk);

		$dispatcher = $this->helper->core->loadPlugins();

		if ($state == 1 && $table->get('reason') === 'withdraw.gateway')
		{
			/**
			 * We need to handover this job to the plugin instead of doing it here
			 *
			 * The relevant plugin should throw an exception in case any specific error.
			 * The plugin must update the status of the transaction itself accordingly after processing.
			 * The plugin must also set the $table->state to value 1 so that we know here that its processed successfully.
			 */
			$dispatcher->trigger('onRequestPayout', array('com_sellacious.transaction', $table));

			if ($table->get('state') != 1)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_TRANSACTION_WITHDRAWAL_FAILED_NO_HANDLER'));
			}
		}
		else
		{
			// Update balance for the row if declined/disapproved,
			// Todo: Also match previous state *correctly* !!IMP!!
			if ($state == -1 && $table->get('state') != -1)
			{
				$table->set('balance', $table->get('balance') + $table->get('amount'));
			}

			$table->set('state', $state);
			$table->set('admin_notes', $message);
			$table->set('approved_by', $me->id);
			$table->set('approval_date', $now->toSql());

			if ($table->check() && $table->store())
			{
				$dispatcher->trigger('onContentChangeState', array('com_sellacious.transaction', array($table->get('id')), $state));
			}
		}
	}
}
