<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Subhas Chandra Show <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/**
 * View class for a list of manufacturers.
 *
 * @since  2.4.0
 */
class SellaciousViewManufacturers extends SellaciousView
{
	/**
	 * @var  JPagination
	 *
	 * @since  2.4.0
	 */
	protected $pagination;

	/**
	 * @var  JObject
	 *
	 * @since  2.4.0
	 */
	protected $state;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  Sub-layout to load
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	public function display($tpl = null)
	{
		// Preserve state info
		$this->state = $this->get('State');

		// Check for errors.
		if (count($errors = $this->get('Errors')))
		{
			JLog::add(implode("\n", $errors), JLog::ERROR, 'jerror');

			return false;
		}

		$this->setPathway();

		return parent::display($tpl);
	}

	/**
	 * Method to add pathway for the breadcrumbs to the view
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function setPathway()
	{
		$crumb = new stdClass;

		$crumb->name = JText::_('COM_SELLACIOUS_MANUFACTURER_BREADCRUMB_LINK_TITLE');
		$crumb->link = null;

		$crumbs[] = $crumb;

		$this->app->getPathway()->setPathway($crumbs);
	}
}
