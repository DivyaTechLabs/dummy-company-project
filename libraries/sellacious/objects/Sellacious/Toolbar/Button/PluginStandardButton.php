<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access

namespace Sellacious\Toolbar\Button;

defined('JPATH_PLATFORM') or die;

use Joomla\CMS\Layout\FileLayout;
use Joomla\Registry\Registry;
use Sellacious\Toolbar\ToolbarButton;

/**
 * Renders a button that can be injected through other packages
 *
 * @since  2.4.1
 */
class PluginStandardButton extends StandardButton
{
	/**
	 * Button type
	 *
	 * @var   string
	 *
	 * @since   2.4.1
	 */
	protected $name = 'PluginStandardButton';

	/**
	 * Constructor
	 *
	 * @param   string   $name      The name of the button icon class.
	 * @param   string   $text      Button text.
	 * @param   string   $option    The component name to use in url
	 * @param   string   $task      Task associated with the button.
	 * @param   boolean  $list      True to allow lists
	 * @param   boolean  $hideMenu  True to hide the menu on click
	 *
	 * @since   2.4.1
	 */
	public function __construct($name = '', $text = '', $option = '', $task = '', $list = true, $hideMenu = false)
	{
		parent::__construct($name, $text, $task, $list, $hideMenu);

		$this->params->set('option', $option);
	}

	/**
	 * Get the JavaScript command for the button
	 *
	 * @return  string  JavaScript command string
	 *
	 * @since   2.4.1
	 */
	protected function getCommand()
	{
		\JText::script('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST');

		$cmd = "Joomla.submitbutton('" . $this->params->get('task') . "');";

		if ($this->params->get('option'))
		{
			$cmd = "let searchParams = new URLSearchParams(window.location.href); searchParams.set('option', '"  . $this->params->get('option') . "');  searchParams.set('task', '" . $this->params->get('task') . "'); document.adminForm.action = location.pathname + '?' + searchParams.toString(); " . $cmd;
		}

		if ($this->params->get('list'))
		{
			$alert = "alert(Joomla.JText._('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'));";
			$cmd   = "if (document.adminForm.boxchecked.value == 0) { " . $alert . " } else { " . $cmd . " }";
		}

		return $cmd;
	}
}
