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
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/**
 * View class for a list of messages.
 *
 * @since  2.4.0
 */
class SellaciousViewMessages extends SellaciousView
{
	/**
	 * @var  stdClass[]
	 */
	protected $items;

	/** @var  JPagination */
	protected $pagination;

	/** @var  JObject */
	protected $state;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  Sub-layout to load
	 *
	 * @return  mixed
	 */
	public function display($tpl = null)
	{
		$this->helper->core->checkGuest();
		$this->messagingAllowed();

		// Preserve state info
		$this->state      = $this->get('State');
		$this->items      = $this->get('Items');
		$this->pagination = $this->get('Pagination');

		// Check for errors.
		if (count($errors = $this->get('Errors')))
		{
			JLog::add(implode("\n", $errors), JLog::ERROR, 'jerror');

			return false;
		}

		return parent::display($tpl);
	}

	protected function messagingAllowed()
	{
		$config  = ConfigHelper::getInstance('com_sellacious');
		$enabled = $config->get('enable_fe_messages', 0);

		if (!$enabled)
		{
			JLog::add(JText::_('COM_SELLACIOUS_ERROR_MESSAGING_NOT_ALLOWED'), JLog::WARNING, 'jerror');

			$url = JRoute::_('index.php?option=com_sellacious&view=sellacious', false);

			$this->app->redirect($url);
		}
	}
}
