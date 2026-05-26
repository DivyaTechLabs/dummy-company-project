<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sellacious\Template;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use JLog;
use JText;
use Sellacious\Order\Invoice;
use stdClass;

/**
 * Template class for invoice filename pattern shortcodes
 *
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class InvoiceFileNamePatternTemplate extends InvoiceNumberPatternTemplate
{
	/**
	 * Method to get the name of this template object. Must be unique for each context
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		return 'invoice_filename_pattern';
	}

	/**
	 * Load the replacement data for shortcodes
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function loadObject()
	{
		$obj = parent::loadObject();

		try
		{
			$orderId = $this->order->get('id');

			if ($this->invoiceId > 0)
			{
				$invoice = new Invoice($orderId, null, null, $this->invoiceId);
				$invItem = $invoice->getItem();

				$obj->invnum = $invItem->get('invoice_number', '');
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), \JLog::WARNING);
		}

		return $obj;
	}

	/**
	 * Set default variables and sample
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		parent::loadVariables();

		$this->addVariable(new PatternTemplateVariable('invnum', JText::_('COM_SELLACIOUS_CONFIG_INVOICE_SHORTCODE_INVNUM'), ''));
	}
}
