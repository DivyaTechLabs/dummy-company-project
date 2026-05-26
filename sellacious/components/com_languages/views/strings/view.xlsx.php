<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access.
defined('_JEXEC') or die;

/**
 * View for language overrides list export.
 *
 * @since  1.6.0
 */
class LanguagesViewStrings extends SellaciousViewList
{
	/**
	 * Prepare display
	 *
	 * @param   string  $tpl  The sub-layout to render
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.6.0
	 */
	public function display($tpl = null)
	{
		$this->state = $this->get('State');

		$this->state->set('list.start', 0);
		$this->state->set('list.limit', 0);

		$this->setLayout('excel2007');

		parent::display($tpl);
	}
}
