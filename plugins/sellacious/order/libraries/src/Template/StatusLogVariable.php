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

// no access
defined('_JEXEC') or die;

/**
 * Template Variable for Looping Status Log in Order
 *
 * @package   Sellacious\Template
 *
 * @since     2.4.0
 */
class StatusLogVariable extends LoopItemsGridVariable
{
	/**
	 * Replace the relevant variable with respective value using given callback.
	 * Use the callback or extend this class and implement your own parse() method.
	 *
	 * @param   AbstractTemplate  $template
	 * @param   string            $text
	 * @param   mixed             $data
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function parse(AbstractTemplate $template, $text, $data)
	{
		$value = isset($data[$this->name]) ? $data[$this->name] : array();

		if (is_array($value))
		{
			$isHtml  = preg_match("/<[^<]+>/", $text, $matches) != 0;
			$pattern = $isHtml ? '@(%STATUS_LOG_BEGIN%).*?<tbody>(.*?)</tbody>.*?(%STATUS_LOG_END%)@s' : '@(%STATUS_LOG_BEGIN%)(.*?)(%STATUS_LOG_END%)@s';

			$this->parseLoop($pattern, $text, $value);
		}

		return $text;
	}
}
