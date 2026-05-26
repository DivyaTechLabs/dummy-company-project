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
use Sellacious\Order\InvoiceHelper;

/**
 * View to edit
 *
 * @property int counter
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
	 * @param  string $tpl
	 *
	 * @return mixed
	 * @throws Exception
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

		$defaultFilename = InvoiceHelper::getFilename($this->item->get('id'));

		$filename = $this->app->input->get('fname', $defaultFilename);
		$options  = array(
			'path' => JPATH_SITE . '/images/com_sellacious/orders/invoices/' . $filename . '.pdf',
		);

		$order = new Registry($this->item);

		$this->helper->order->renderInvoicePdf($order, '', $options);

		return true;
	}
}
