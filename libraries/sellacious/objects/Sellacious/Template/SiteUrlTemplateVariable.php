<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Template;

// no direct access
defined('_JEXEC') or die;

use JUri;

/**
 * @package  Sellacious\Template
 *
 * @since     2.4.0
 */
class SiteUrlTemplateVariable extends TemplateVariable
{
	/**
	 * Replace the relevant variable with respective value
	 *
	 * @param   AbstractTemplate  $template
	 * @param   string            $text
	 * @param   array             $data
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function parse(AbstractTemplate $template, $text, $data)
	{
		$replacement = rtrim(JUri::root(), '/');
		$text        = str_ireplace('%' . $this->name . '%', $replacement, $text);

		return $text;
	}
}
