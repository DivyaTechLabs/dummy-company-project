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
use Sellacious\Config\ConfigHelper;

/**
 * Dashboard view class
 *
 * @since   1.0.0
 */
class SellaciousViewDashboard extends SellaciousView
{
	/**
	 * @var  stdClass[]
	 *
	 * @since   1.0.0
	 */
	protected $balances;

	/**
	 * @var  stdClass[]
	 *
	 * @since   1.0.0
	 */
	protected $orderStats;

	/**
	 * @var    Registry
	 *
	 * @since  2.4.0
	 */
	protected $dashboard_widgets;

	/**
	 * Execute and display a template script.
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  mixed  A string if successful, otherwise an Error object.
	 *
	 * @see     JViewLegacy::loadTemplate()
	 *
	 * @since   1.0.0
	 */
	public function display($tpl = null)
	{
		$config = ConfigHelper::getInstance('com_sellacious');
		$data   = $config->get('dashboard_widget_settings');

		$this->dashboard_widgets = new Registry($data);

		return parent::display($tpl);
	}
}
