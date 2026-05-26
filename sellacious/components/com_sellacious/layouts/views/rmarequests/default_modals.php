<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var  SellaciousViewOrders  $this */
/** @var  stdClass[]  $tplData */
$items   = $tplData;
$me      = JFactory::getUser();
$isAdmin = $this->helper->access->check('core.admin');

foreach ($items as $request):
	$options = array(
		'backdrop' => 'static',
	);

	if (($isAdmin || $request->allow_edit) && ($request->return_in_process || ($request->message->id && $request->in_return)))
	{
		$args             = new stdClass;
		$args->sender     = $request->seller_uid;
		$args->recipient  = $request->customer_uid;
		$args->context    = 'order.item.return';
		$args->ref_id     = $request->id;
		$args->allow_send = $request->return_in_process;

		$body = JLayoutHelper::render('com_sellacious.messages.thread_modal', $args);
		echo JHtml::_('ctechBootstrap.modal', 'return-messages-' . $request->id, JText::sprintf('COM_SELLACIOUS_ORDER_RETURN_MESSAGES_MODAL_TITLE', $request->product_title), $body, '', $options);
	}

	if (($isAdmin || $request->allow_edit) && ($request->exchange_in_process || ($request->message->id && $request->in_exchange)))
	{
		$args             = new stdClass;
		$args->sender     = $request->seller_uid;
		$args->recipient  = $request->customer_uid;
		$args->context    = 'order.item.exchange';
		$args->ref_id     = $request->id;
		$args->allow_send = $request->exchange_in_process;

		$body = JLayoutHelper::render('com_sellacious.messages.thread_modal', $args);
		echo JHtml::_('ctechBootstrap.modal', 'exchange-messages-' . $request->id, JText::sprintf('COM_SELLACIOUS_ORDER_EXCHANGE_MESSAGES_MODAL_TITLE', $request->product_title), $body, '', $options);
	}

	if (($isAdmin || $request->allow_edit) && ($request->cancellation_in_process || ($request->message->id && $request->in_cancellation)))
	{
		$args             = new stdClass;
		$args->sender     = $request->seller_uid;
		$args->recipient  = $request->customer_uid;
		$args->context    = 'order.item.cancellation';
		$args->ref_id     = $request->id;
		$args->allow_send = $request->cancellation_in_process;

		$body = JLayoutHelper::render('com_sellacious.messages.thread_modal', $args);
		echo JHtml::_('ctechBootstrap.modal', 'cancellation-messages-' . $request->id, JText::sprintf('COM_SELLACIOUS_ORDER_CANCELLATION_MESSAGES_MODAL_TITLE', $request->product_title), $body, '', $options);
	}
endforeach;
