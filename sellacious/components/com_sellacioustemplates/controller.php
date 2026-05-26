<?php
/**
 * @version     2.6.2
 * @package     com_sellacioustemplates
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;

/**
 * Templates Controller
 *
 * @since  1.7.0
 */
class SellaciousTemplatesController extends SellaciousControllerBase
{
	/**
	 * Display a view.
	 *
	 * @param   boolean  $cachable   If true, the view output will be cached
	 * @param   array    $urlparams  An array of safe url parameters and their variable types, for valid values see {@link JFilterInput::clean()}.
	 *
	 * @return  JControllerLegacy  This object to support chaining.
	 *
	 * @since   1.7.0
	 */
	public function display($cachable = false, $urlparams = false)
	{
		$view = $this->input->get('view', 'templates');
		$this->input->set('view', $view);

		$allowed = AccessHelper::getAllowed('com_sellacioustemplates');

		switch ($view)
		{
			default:
			case 'templates':
				$canView = $allowed->get('template.list');
				break;

			case 'template':
				$canView = $allowed->get('template.edit');
				break;
		}

		if (!$canView)
		{
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious'));

			JLog::add(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'), JLog::WARNING, 'jerror');

			return $this;
		}

		return parent::display($cachable, $urlparams);
	}
}
