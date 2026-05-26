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
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/**
 * View class for a list of licenses.
 *
 * @since  1.5.0
 */
class SellaciousViewEmailTemplates extends SellaciousViewList
{
	/**
	 * @var    string
	 *
	 * @since  1.5.0
	 */
	protected $action_prefix = 'emailtemplate';

	/**
	 * @var    string
	 *
	 * @since  1.5.0
	 */
	protected $view_item = 'emailtemplate';

	/**
	 * @var    string
	 *
	 * @since  1.5.0
	 */
	protected $view_list = 'emailtemplates';

	/**
	 * @var    array
	 *
	 * @since  1.5.0
	 */
	protected $lists = array();

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  1.6
	 */
	public function addToolbar()
	{
		parent::addToolbar();

		if (AccessHelper::allow('emailtemplate.edit.options', 'com_sellacious'))
		{
			JToolbarHelper::drawer('index.php?option=com_sellacious&view=emailtemplate&layout=emailoption', 'email', 'COM_SELLACIOUS_TOOLBAR_EMAILOPTIONS', '1000px');
		}
	}
}
