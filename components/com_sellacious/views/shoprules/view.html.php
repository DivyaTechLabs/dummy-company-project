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
defined('_JEXEC') or die;

/**
 * View class for a list of shoprules.
 *
 * @since  2.4.0
 */
class SellaciousViewShoprules extends SellaciousView
{
	/**
	 * @var  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected $items;

	/**
	 * @var  JPagination
	 *
	 * @since   2.4.0
	 */
	protected $pagination;

	/**
	 * @var  JObject
	 *
	 * @since   2.4.0
	 */
	protected $state;

	/**
	 * @var  JForm
	 *
	 * @since   2.4.0
	 */
	public $filterForm;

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
		$this->state      = $this->get('State');
		$this->items      = $this->get('Items');
		$this->pagination = $this->get('Pagination');
		$this->filterForm = $this->get('FilterForm');

		// Check for errors.
		if (count($errors = $this->get('Errors')))
		{
			JLog::add(implode("\n", $errors), JLog::ERROR, 'jerror');

			return false;
		}

		return parent::display($tpl);
	}
}
