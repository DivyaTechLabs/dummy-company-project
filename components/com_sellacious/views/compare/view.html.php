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
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/**
 * View class for a Comparison.
 */
class SellaciousViewCompare extends SellaciousView
{
	/** @var  stdClass[] */
	protected $items;

	/** @var  JObject */
	protected $state;

	/** @var  stdClass[] */
	protected $groups;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl
	 *
	 * @return  mixed
	 *
	 * @since   1.2.0
	 */
	public function display($tpl = null)
	{
		$config = ConfigHelper::getInstance('com_sellacious');
		$allow  = AccessHelper::allow('app.manage');

		if (!$config->get('product_compare') && !$allow)
		{
			JLog::add(JText::_('COM_SELLACIOUS_PAGE_NOT_FOUND'), JLog::WARNING);

			$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_COMPARE_FEATURE_DISABLED'), 'info');
			$this->app->redirect(JRoute::_('index.php', false));
		}

		$this->state  = $this->get('State');
		$this->items  = $this->get('Items');
		$this->groups = $this->get('Attributes');

		// Check for errors
		if (count($errors = $this->get('Errors')))
		{
			JLog::add(implode("\n", $errors), JLog::WARNING, 'jerror');

			return false;
		}

		return parent::display($tpl);
	}
}
