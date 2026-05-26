<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Saurabh Sabbharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Template;

// no direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;

class Colors
{
	/**
	 * @var    array
	 *
	 * @since   2.4.0
	 */
	protected $colorFields;

	/**
	 * Constructor
	 *
	 * @param   array  $colorsConfig  Sellacious Configuration for colors
	 *
	 * @since   2.4.0
	 */
	public function __construct($colorsConfig)
	{
		$this->colorFields = $colorsConfig;
	}

	/**
	 * Get css code from colors configuration
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getCss()
	{
		$css = [];

		foreach ($this->colorFields as $name => $field)
		{
			$color = new Registry($field);
			$css[] = $color->get($name . '.' . 'css');
		}

		return implode('', $css);
	}
}
