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
 * Template Variable for Looping Items in Order
 *
 * @package  Sellacious\Template
 *
 * @since     2.4.0
 */
class SellerwiseShippingGridVariable extends LoopItemsGridVariable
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
		$value = isset($data[$this->name]) ? $data[$this->name] : null;

		if (is_array($value) && count($value) > 0)
		{
			$isHtml  = preg_match("/<[^<]+>/", $text, $matches) != 0;
			$pattern = $isHtml ? '@(%SELLERWISE_SHIPPING_GRID_BEGIN%).*?<tbody>(.*?)</tbody>.*?(%SELLERWISE_SHIPPING_GRID_END%)@s' : '@(%SELLERWISE_SHIPPING_GRID_BEGIN%)(.*?)(%SELLERWISE_SHIPPING_GRID_END%)@s';

			$this->parseLoop($pattern, $text, $value);
		}

		return $text;
	}
}
