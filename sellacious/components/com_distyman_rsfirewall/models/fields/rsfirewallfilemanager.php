<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access.
defined('JPATH_PLATFORM') or die;

use Distyman\RSFirewall\Helper\RSFHelper;

/**
 * Form Field class to display RSFirewall File Manager which allows user to select files from a popup and add it to a textbox
 *
 * @ref     administrator/components/com_rsfirewall/models/fields/filemanager.php
 *
 * @since   2.4.0
 */
class JFormFieldRsFirewallFileManager extends JFormField
{
	/**
	 * The field type.
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $type = 'RsFirewallFileManager';

	/**
	 * Method to get the field input markup.
	 *
	 * @return  string  The field input markup.
	 *
	 * @throws  Exception
	 *
	 * @since    2.4.0
	 */
	protected function getInput()
	{
		if (!RSFHelper::isEnabled())
		{
			return '<div class="alert alert-error margin-top-5">' . JText::_('COM_DISTYMAN_RSFIREWALL_NOT_INSTALLED') . '</div>';
		}

		$html = '';

		// Textarea
		$columns  = $this->element['cols'] ? ' cols="' . (int) $this->element['cols'] . '"' : '';
		$rows     = $this->element['rows'] ? ' rows="' . (int) $this->element['rows'] . '"' : '';
		$class    = $this->element['class'] ? ' class="' . (string) $this->element['class'] . '"' : '';
		$disabled = ((string) $this->element['disabled'] == 'true') ? ' disabled="disabled"' : '';

		// File manager
		$allowFolders = !empty($this->element['allowfolders']) ? '&allowfolders=1' : '';
		$allowFiles   = !empty($this->element['allowfiles']) ? '&allowfiles=1' : '';

		// Do we have an array?
		$value = is_array($this->value) ? implode("\n", $this->value) : $this->value;

		$url  = 'index.php?option=com_distyman_rsfirewall&view=folders&tmpl=component&name=';
		$href = JRoute::_($url . $this->name . $allowFolders . $allowFiles);
		$open = "window.open('" . addslashes($href) . "', 'com_rsfirewall_fileman', 'width=520, height=480,scrollbars=1');";

		$html .= '<div class="com-rsfirewall-file-manager-box">' . "\n";
		$html .= '<button type="button" onclick="' . $open . '" class="btn btn-secondary">' . JText::_($this->element['button']) . '</button>' . "\n";
		$html .= '<span class="com-rsfirewall-clear"></span>';
		$html .= '<textarea name="' . $this->name . '" id="' . $this->id . '"' . $columns . $rows . $class . $disabled . '>';
		$html .= $this->escape($value) . '</textarea>' . "\n";
		$html .= '</div>' . "\n";

		return $html;
	}

	/**
	 * Escapes a string
	 *
	 * @param   string  $str  The string to process
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function escape($str)
	{
		return htmlentities($str, ENT_COMPAT, 'utf-8');
	}
}
