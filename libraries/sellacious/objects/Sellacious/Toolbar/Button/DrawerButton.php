<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access

namespace Sellacious\Toolbar\Button;

defined('JPATH_PLATFORM') or die;

use JHtml;
use Joomla\Registry\Registry;
use JText;
use Sellacious\Toolbar\ToolbarButton;

/**
 * Renders a drawer button
 *
 * @since  2.4.0
 */
class DrawerButton extends ToolbarButton
{
	/**
	 * Button type
	 *
	 * @var    string
	 *
	 * @since   2.4.0
	 */
	protected $name = 'Drawer';

	/**
	 * Constructor
	 *
	 * @param   string  $url       URL of the target drawer
	 * @param   string  $icon      Icon class to show on modal button
	 * @param   string  $alt       Title for the modal button
	 * @param   string  $maxWidth  Maximum width of the drawer
	 *
	 * @since   2.4.0
	 */
	public function __construct($url, $icon, $alt, $maxWidth = null)
	{
		$this->params = new Registry(get_defined_vars());

		parent::__construct();
	}

	/**
	 * Get the button CSS Id
	 *
	 * @return  string  Button CSS Id
	 *
	 * @since   1.6.0
	 */
	public function getId()
	{
		return $this->toolbar->getName() . '-' . ($this->group ? $this->group . '-' : '') . $this->params->get('id', 'custom');
	}

	/**
	 * Fetch the HTML for the button
	 *
	 * @return  string  HTML string for the button
	 *
	 * @since   1.6.0
	 */
	public function getButton()
	{
		JHtml::_('jquery.framework');
		JHtml::_('script', 'com_sellacious/plugin/jquery.iframe-drawer.js', array('version' => S_VERSION_CORE, 'relative' => true));

		$url      = $this->params->get('url');
		$maxWidth = $this->params->get('maxWidth');
		$alt      = $this->params->get('alt');
		$icon     = $this->params->get('icon');
		$title    = JText::_($alt);

		$html  = "<button data-drawer-url='" . $url . "' class='btn btn-default btn-small' " .
					($maxWidth ? "data-max-width='"  . $maxWidth . "'" : "") . " title='" . $title . "'>" .
						"<i class='icon-" . $icon . "'></i> " . $title . "</button>";

		return $html;
	}
}
