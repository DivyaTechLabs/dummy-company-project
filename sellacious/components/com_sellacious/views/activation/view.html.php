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
use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/**
 * Sellacious Activation View
 *
 * @since   1.5.0
 */
class SellaciousViewActivation extends SellaciousView
{
	/**
	 * @var    Registry
	 *
	 * @since   1.5.0
	 */
	protected $item;

	/**
	 * Execute and display a template script.
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  mixed   A string if successful, otherwise a Error object.
	 *
	 * @see     JViewLegacy::loadTemplate()
	 *
	 * @since   12.2
	 */
	public function display($tpl = null)
	{
		$this->app->input->set('tmpl', 'component');

		if (!AccessHelper::allow('app.manage'))
		{
			$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'), 'error');

			return false;
		}

		$this->item = $this->get('item');

		if ($this->_layout == 'default')
		{
			if ($this->item->get('license.active'))
			{
				$this->setLayout('registered');
			}
			else
			{
				$this->setLayout('register');
			}
		}

		return parent::display($tpl);
	}
}
