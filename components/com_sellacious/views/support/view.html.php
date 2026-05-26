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
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/**
 * View class for a list of categories.
 *
 * @since   1.7.0
 */
class SellaciousViewSupport extends SellaciousView
{
	/**
	 * Display the view
	 *
	 * @param   string $tpl
	 *
	 * @return  mixed
	 *
	 * @since   1.7.0
	 */
	public function display($tpl = null)
	{
		$config  = ConfigHelper::getInstance('com_sellacious');
		$enabled = $config->get('support_mode.enable');

		$this->setLayout($enabled ? 'support' : 'default');

		return parent::display($tpl);
	}
}
