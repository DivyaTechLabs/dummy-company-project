<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

/**
 * View to Reset password form
 *
 * @since   2.6.2
 */
class SellaciousViewReset extends SellaciousViewForm
{
	/**
	 * @var  string
	 *
	 * @since   2.6.2
	 */
	protected $action_prefix = 'reset';

	/**
	 * @var  string
	 *
	 * @since  2.6.2
	 */
	protected $view_item = 'reset';

	/**
	 * @var  string
	 *
	 * @since   2.6.2
	 */
	protected $view_list = null;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl
	 *
	 * @return  mixed
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function display($tpl = null)
	{
		$me = JFactory::getUser();

		if (!$me->guest)
		{
			$this->app->redirect(JRoute::_('index.php?option=com_sellacious&view=profile', false));

			return true;
		}

		// This name will be used to get the model
		$name = $this->getLayout();

		// Check that the name is valid - has an associated model.
		if (!in_array($name, ['confirm', 'complete']))
		{
			$name = 'default';
		}

		if ('default' === $name)
		{
			$formName = 'Form';
		}
		else
		{
			$formName = ucfirst($this->_name) . ucfirst($name) . 'Form';
		}

		// Get the view data.
		$this->form  = $this->get($formName);
		$this->state = $this->get('State');

		// Check for errors.
		if (count($errors = $this->get('Errors')))
		{
			JError::raiseError(500, implode('<br />', $errors));

			return false;
		}

		return parent::display($tpl);
	}
}
