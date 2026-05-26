<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

/**
 * View to edit email template
 *
 * @since   1.5.0
 */
class SellaciousViewEmailTemplate extends SellaciousViewForm
{
	/**
	 * @var    string
	 *
	 * @since   1.5.0
	 */
	protected $action_prefix = 'emailtemplate';

	/**
	 * @var    string
	 *
	 * @since   1.5.0
	 */
	protected $view_item = 'emailtemplate';

	/**
	 * @var    string
	 *
	 * @since   1.5.0
	 */
	protected $view_list = 'emailtemplates';

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	public function display($tpl = null)
	{
		if ($this->_layout == 'emailoption')
		{
			$this->state = array();
			$this->item  = array();
			$this->form  = array();
		}

		return parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  2.4.0
	 */
	public function addToolbar()
	{
		if ($this->_layout == 'emailoption')
		{
			$this->app->input->set('tmpl', 'component');
		}
		else
		{
			parent::addToolbar();
		}
	}
}
