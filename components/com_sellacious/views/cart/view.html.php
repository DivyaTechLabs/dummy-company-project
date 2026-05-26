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
use Sellacious\Config\ConfigHelper;

class SellaciousViewCart extends SellaciousView
{
	/** @var  Registry */
	protected $state;

	/** @var  Sellacious\Cart */
	protected $cart;

	protected $item;

	/** @var  JForm */
	protected $form;

	/** @var  array */
	protected $lists;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl
	 *
	 * @return  void
	 *
	 * @since   1.2.0
	 */
	public function display($tpl = null)
	{
		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->get('disable_checkout'))
		{
			JLog::add(JText::_('COM_SELLACIOUS_CART_CHECKOUT_DISABLED_MESSAGE'), JLog::WARNING, 'jerror');

			$this->app->redirect('index.php');

			return;
		}

		$this->state = $this->get('State');
		$this->cart  = $this->get('Cart');

		if (count($errors = $this->get('Errors')))
		{
			JLog::add(implode("\n", $errors), JLog::WARNING, 'jerror');

			return;
		}

		$layout = $this->getLayout();

		if (!in_array($layout, array('cancelled', 'complete', 'default')))
		{
			$this->setLayout($this->cart->count() == 0 ? 'empty' : 'aio');
		}

		$checkoutType = $config->get('checkout_type', 1);

		if($checkoutType == 2 && JComponentHelper::isEnabled('com_sellaciousopc', true))
		{
			//Redirect to One-page checkout
			$app = JFactory::getApplication();
			$app->redirect(JRoute::_('index.php?option=com_sellaciousopc&view=opc'));
		}

		$this->lists = $this->getLists();

		$doc = JFactory::getDocument();
		$doc->setTitle(JText::_('COM_SELLACIOUS_CART_TITLE'));

		parent::display($tpl);
	}

	/**
	 * Load lists to be used in layout
	 *
	 * @return  array
	 *
	 * @since   1.2.0
	 */
	protected function getLists()
	{
		$lists = array();

		return $lists;
	}
}
