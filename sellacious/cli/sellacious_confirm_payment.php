<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */

/**
 * Sellacious Confirm Order Payment CLI.
 *
 * This is a command-line script to confirm order payment if couldn't update order status to paid by any chance
 */
define('_JEXEC', 1);

define('JPATH_BASE', dirname(__DIR__));

require_once __DIR__ . '/cli.php';
require_once __DIR__ . '/application.php';

ini_set('memory_limit', '2G');

/**
 * A command line cron job to confirm order payment and update status
 *
 * @since   2.5.2
 */
class SellaciousConfirmPaymentCli extends SellaciousCliApplication
{
	/**
	 * Entry point for Smart Search CLI script
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	public function doExecute()
	{
		ob_start();
		@set_time_limit(0);

		try
		{
			$helper      = SellaciousHelper::getInstance();
			$sellerWise  = $helper->order->getStatusIds('approved', null, 'order', false);
			$productWise = $helper->order->getStatusIds('approved', null, 'product', false);

			$paidChecks = [];

			foreach (array_merge($sellerWise, $productWise) as $status)
			{
				$paidChecks[] = '(os.status = ' . $status . ')';
			}

			$db    = JFactory::getDbo();
			$query = $db->getQuery(true);

			$query->select('o.id, MAX(IF(' . implode(' OR ', $paidChecks) . ', 1, 0)) as paid, MAX(os.seller_uid) as sellerwise')
				->from('#__sellacious_orders as o')
				->innerJoin('#__sellacious_payments as p ON p.order_id = o.id AND p.state = 2')
				->leftJoin('#__sellacious_order_status as os ON os.order_id = o.id')
				->group('o.id');

			$orders = $db->setQuery($query)->loadObjectList();

			$autoCorrected = [];

			foreach ($orders as $order)
			{
				if (!$order->paid)
				{
					if ($order->sellerwise)
					{
						$helper->order->setStatusForSellers('order', 'approved', $order->id, true, 'Payment Approved (Auto corrected)');
					}
					else
					{
						$helper->order->setStatusByType('order', 'approved', $order->id, '', true, true, 'Payment Approved (Auto corrected)');
					}

					$autoCorrected[] = $order->id;
				}
			}

			if (count($autoCorrected))
			{
				$message = 'Orders status marked paid for failed orders whose payment was completed with ids: ' . implode(',', $autoCorrected);
			}
			else
			{
				$message = 'No failed orders marked as paid';
			}
		}
		catch (Exception $e)
		{
			$message = $e->getMessage();
		}

		$filename = $this->input->getString('out');

		if ($filename)
		{
			file_put_contents($filename, $message);
		}

		$this->out($message);
	}
}

$application = JApplicationCli::getInstance('SellaciousConfirmPaymentCli');

JFactory::$application = $application;

$application->execute();
