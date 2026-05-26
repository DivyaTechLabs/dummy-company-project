<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sellacious\Template;

// No direct access.
defined('_JEXEC') or die;

/**
 * Template variable class for pattern like {SHORTCODE}
 *
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class PatternTemplateVariable extends TemplateVariable
{
	/**
	 * Replace the relevant variable with respective value using given callback.
	 * Use the callback or extend this class and implement your own parse() method.
	 *
	 * @param   AbstractTemplate  $template  Template object
	 * @param   string            $text      Content on which the variables will be replaced
	 * @param   array             $data      Data used to replace variables
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function parse(AbstractTemplate $template, $text, $data)
	{
		$replacement = '';

		if (isset($data[$this->name]) && is_scalar($data[$this->name]))
		{
			$replacement = $data[$this->name];
		}

		return str_ireplace('{' . $this->name . '}', $replacement, $text);
	}
}
