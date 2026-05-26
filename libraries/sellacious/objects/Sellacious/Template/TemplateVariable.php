<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Template;

defined('_JEXEC') or die;

/**
 * @package  Sellacious\Template
 *
 * @since     2.4.0
 */
class TemplateVariable
{
	/**
	 * The name of this template variable
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $name;

	/**
	 * The description of this template variable
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $description;

	/**
	 * The sample value for use when generating template preview
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $sample;

	/**
	 * The function to be used to process template variable
	 *
	 * @var   callable
	 *
	 * @since   2.4.0
	 */
	public $callback;

	/**
	 * TemplateVariable constructor
	 *
	 * @param   string    $name
	 * @param   string    $description
	 * @param   string    $sample
	 * @param   Callable  $callback
	 *
	 * @since   2.4.0
	 */
	public function __construct($name, $description, $sample, Callable $callback = null)
	{
		$this->name        = strtolower($name);
		$this->description = $description ?: ucfirst(implode(' ', explode('_', $name)));
		$this->sample      = $sample;
		$this->callback    = $callback;
	}

	/**
	 * Replace the relevant variable with respective value using given callback.
	 * Use the callback or extend this class and implement your own parse() method.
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
		if ($this->callback && is_callable($this->callback))
		{
			return call_user_func_array($this->callback, func_get_args());
		}

		$replacement = '';

		if (isset($data[$this->name]) && is_scalar($data[$this->name]))
		{
			$replacement = $data[$this->name];
		}

		$labelPattern = '@(%' . strtoupper($this->name) . '_LABEL_BEGIN%).*?<span>(.*?)</span>.*?(%' . strtoupper($this->name) . '_LABEL_END%)@s';
		$foundLabel   = preg_match($labelPattern, $text, $matchLabel);

		if ($foundLabel)
		{
			$search      = array($matchLabel[1], $matchLabel[2], $matchLabel[3]);
			$replace     = $replacement ? array('', $matchLabel[2], '') : array('', '', '');
			$labelOutput = str_ireplace($search, $replace, $matchLabel[0]);
			$text        = str_ireplace($matchLabel[0], $labelOutput, $text);
		}

		$text = str_ireplace('%' . $this->name . '%', $replacement, $text);

		return $text;
	}
}
