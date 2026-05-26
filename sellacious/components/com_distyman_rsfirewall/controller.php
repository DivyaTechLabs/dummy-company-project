<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access
defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;

/**
 * Distyman RSFirewall Controller
 *
 * @since  2.4.0
 */
class Distyman_RsFirewallController extends SellaciousControllerBase
{
	/**
	 * Display a view.
	 *
	 * @param   boolean  $cachable   If true, the view output will be cached
	 * @param   array    $urlparams  An array of safe url parameters and their variable types, for valid values see {@link JFilterInput::clean()}.
	 *
	 * @return  JControllerLegacy  This object to support chaining.
	 *
	 * @since   2.4.0
	 */
	public function display($cachable = false, $urlparams = false)
	{
		$view = $this->input->get('view', 'folders');

		$this->input->set('view', $view);

		if (!$this->canView())
		{
			$tmpl   = $this->input->get('tmpl');
			$suffix = !empty($tmpl) ? '&tmpl=' . $tmpl : '';
			$return = JRoute::_('index.php?option=com_distyman_rsfirewall' . $suffix, false);

			if ($tmpl != 'raw')
			{
				$this->setRedirect($return);

				JLog::add(JText::_('COM_DISTYMAN_RSFIREWALL_ACCESS_NOT_ALLOWED'), JLog::WARNING, 'jerror');
			}

			return $this;
		}

		return parent::display($cachable, $urlparams);
	}

	/**
	 * Checks whether a user can see this view.
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function canView()
	{
		$view = $this->input->get('view', 'folders');

		switch ($view)
		{
			case 'folders':
				$allow = AccessHelper::allow('config.edit');
				break;
			default:
				$allow = false;
		}

		return $allow;
	}
}
