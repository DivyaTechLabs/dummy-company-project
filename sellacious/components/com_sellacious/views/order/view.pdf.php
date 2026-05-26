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

use Joomla\Registry\Registry;
use Sellacious\Order\InvoiceHelper;

/**
 * View to edit
 *
 * @since   2.4.0
 */
class SellaciousViewOrder extends SellaciousView
{
	/**
	 * @var  JObject
	 *
	 * @since   2.4.0
	 */
	protected $state;

	/**
	 * @var  Registry
	 *
	 * @since   2.4.0
	 */
	protected $item;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl
	 *
	 * @return  mixed
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function display($tpl = null)
	{
		$this->state = $this->get('State');
		$this->item  = $this->get('Item');

		$userType = $this->app->input->get('user_type', 'client');

		try
		{
			InvoiceHelper::downloadAsFile($this->item, $userType);
		}
		catch (Exception $e)
		{
			$this->setError(JText::sprintf('COM_SELLACIOUS_INVOICE_RENDER_ERROR', $e->getMessage()));
		}

		// Check for errors.
		if (count($errors = $this->get('Errors')))
		{
			JLog::add(implode("\n", $errors), JLog::WARNING, 'jerror');

			return false;
		}

		return true;
	}
}
