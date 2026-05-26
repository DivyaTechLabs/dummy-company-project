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
 * HTML View class for the Languages component.
 *
 * @since  1.6.0
 */
class LanguagesViewLanguage extends SellaciousViewForm
{
	/**
	 * @var   string
	 *
	 * @since   1.6.0
	 */
	protected $action_prefix = 'language';

	/**
	 * @var   string
	 *
	 * @since   1.6.0
	 */
	protected $view_item = 'language';

	/**
	 * @var   string
	 *
	 * @since   1.6.0
	 */
	protected $view_list = 'languages';
}
