<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sellacious\Order;

// No direct access
defined('_JEXEC') or die;

use Exception;
use JFile;
use Joomla\CMS\Factory;
use Joomla\Event\Event;
use Joomla\Registry\Registry;
use Joomla\String\StringHelper;
use JText;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Template\InvoiceFileNamePatternTemplate;
use SellaciousHelper;

/**
 * Class to get or create order invoice PDFs. For now this class uses existing helper methods.
 * TODO: Later on, classes on the current namespace should itself handle invoice creating/rendering as well
 *
 * @since   2.4.0
 */
class InvoiceHelper
{
	const INVOICE_PATH_RELATIVE = 'images/com_sellacious/orders/invoices';
	const INVOICE_PATH = JPATH_SITE . '/' . self::INVOICE_PATH_RELATIVE;
	const DESTINATION_BROWSER = 'I';
	const DESTINATION_FORCE_DOWNLOAD = 'D';
	const DESTINATION_SAVE_ONLY = 'F';

	/**
	 * Download Order Invoice(s) as PDF or zip
	 *
	 * @param   Registry  $order     Object containing information about the order
	 * @param   string    $userType  Type of user (admin, seller, client) for whom the invoice is being downloaded
	 *                               Invoice template used will be according to this user type
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function downloadAsFile($order, $userType = 'client')
	{
		$me       = Factory::getUser();
		$allowed  = AccessHelper::getAllowed('com_sellacious', $me->id);
		$helper   = SellaciousHelper::getInstance();
		$orderId  = $order->get('id');
		$invoices = [];
		$files    = [];

		if ($userType == 'seller')
		{
			$listOwnOnly   = !$allowed->get('order.list') && $allowed->get('order.list.own');
			$sellerUserIds = $listOwnOnly ? [$me->id] : array_keys($helper->order->getSellers($orderId, null, 'seller_uid'));

			foreach ($sellerUserIds as $sellerUserId)
			{
				$files[] = static::getFiles($order, $sellerUserId, null, $userType);
			}

			$files = array_reduce($files, 'array_merge', []);
		}
		else
		{
			$files = static::getFiles($order, null, null, $userType);
		}

		foreach ($files as $file)
		{
			if ($file && JFile::exists(self::INVOICE_PATH . '/' . $file))
			{
				$invoices[] = $file;
			}
		}

		if (count($invoices) > 1)
		{
			// If there are more than 1 invoice, download them as zip
			$zipName = JFile::stripExt($invoices[0]);
			$helper->core->downloadAsZip($invoices, $zipName . '.zip', self::INVOICE_PATH);
		}
		else
		{
			if (!$invoices)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_INVOICE_NOT_EXIST'));
			}

			// Download as single invoice PDF file
			$invoice     = $invoices[0];
			$invoiceName = str_replace('.pdf', '', $invoice);
			$options     = [
				'filename'  => $invoiceName,
				'path'      => self::INVOICE_PATH . '/' . $invoice,
				'user_type' => $userType,
				'type'      => self::DESTINATION_FORCE_DOWNLOAD,
			];

			$helper->order->renderInvoicePdf($order, '', $options);
		}
	}

	/**
	 * Get the filename (without extension) for order invoice based on a pattern
	 *
	 * @param   int  $orderId    Id of the order
	 * @param   int  $sellerUid  User id of the seller, if its a seller-specific invoice
	 * @param   int  $invoiceId  Id of the invoice (optional)
	 *
	 * @return  string  Filename (without extension and without path)
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getFilename($orderId, $sellerUid = null, $invoiceId = null)
	{
		$helper  = SellaciousHelper::getInstance();
		$config  = ConfigHelper::getInstance('com_sellacious');
		$pattern = strtoupper($config->get('invoice_filename_pattern', 'Invoice_{ONUM}'));
		$order   = $helper->order->getItem($orderId);
		$order   = new Registry($order);

		$event = new Event('');
		$event->setArgument('order', $order);
		$event->setArgument('invoice_id', $invoiceId);

		$template = new InvoiceFileNamePatternTemplate($event);
		$value    = $template->parse($pattern);

		if ($sellerUid)
		{
			$value .= '_' . $sellerUid;
		}

		return $value;
	}

	/**
	 * Get Order Invoice PDF files, by creating them
	 *
	 * @param   Registry         $order      Object containing information about the order
	 * @param   int              $sellerUid  User of the seller, if invoice is seller specific
	 * @param   string|string[]  $itemUid    Order item codes, if specific items only need to be fetched
	 * @param   string           $userType   Type of user (admin, seller, client) for whom the invoice is being fetched
	 *
	 * @return  string[]  Invoice filenames, with extension and without the full path
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getFiles($order, $sellerUid = null, $itemUid = null, $userType = 'client')
	{
		$orderId = $order->get('id');
		$invoice = new Invoice($orderId, $sellerUid, $itemUid);
		$records = $invoice->getAll();
		$files   = [];

		foreach ($records as $record)
		{
			$invItem  = $record->getItem();
			$filename = static::getFilename($orderId, $sellerUid, $invItem->get('id'));

			if (in_array($userType, ['admin', 'seller']))
			{
				$filename = strtoupper($userType) . '_' . $filename;
			}

			// No duplicate files
			$filename = self::getUniqueFilename($filename, $files);

			// Create only if data exists
			if ($content = $record->getHtml($userType))
			{
				self::createFile($filename, $order, $content);

				$files[] = $filename . '.pdf';
			}
		}

		return $files;
	}

	/**
	 * Recursive method for getting make filename unique for a list of filenames
	 *
	 * @param   string  $filename   Name of the file, without extension
	 * @param   array   $filenames  List of filenames. If the filename exists in the list, then we increment it
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected static function getUniqueFilename($filename, $filenames)
	{
		// Keep incrementing filename until we have a unique one
		$filePath = self::INVOICE_PATH . '/' . $filename . '.pdf';

		if (in_array($filename . '.pdf', $filenames) || JFile::exists($filePath))
		{
			$filename = StringHelper::increment($filename, 'dash');

			return self::getUniqueFilename($filename, $filenames);
		}

		return $filename;
	}

	/**
	 * Create Order invoice file from content
	 *
	 * @param   string    $filename  Name of the file to be created, without the extension and path
	 * @param   Registry  $order     Object containing information about the order
	 * @param   string    $content   Invoice content / HTML
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function createFile($filename, $order, $content)
	{
		// Avoid empty PDF
		if (!$content)
		{
			return;
		}

		$helper  = SellaciousHelper::getInstance();
		$options = [
			'type'     => self::DESTINATION_SAVE_ONLY,
			'filename' => $filename,
			'path'     => self::INVOICE_PATH . '/' . $filename . '.pdf'
		];

		$helper->order->createInvoicePdf($order, $content, $options);
	}

	/**
	 * Save Invoice data for an order
	 *
	 * @param   int       $orderId    Order id
	 * @param   string[]  $itemUids   Codes for order items whose invoice will be saved
	 * @param   int       $sellerUid  User id of the seller for whom the invoice will be saved
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function save($orderId, $itemUids = null, $sellerUid = null)
	{
		$invoice = new Invoice($orderId, $sellerUid, $itemUids);

		return $invoice->save();
	}
}
