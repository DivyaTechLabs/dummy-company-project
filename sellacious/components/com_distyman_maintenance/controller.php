<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

/**
 * Base controller
 *
 * @since   2.6.0
 */
class DistymanMaintenanceController extends SellaciousControllerBase
{
	public function display($cachable = false, $urlparams = array())
	{
		$this->input->set('view', $this->app->input->get('view', 'database'));

		return parent::display($cachable, $urlparams);
	}
}
