<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Access;

use SimpleXMLElement;

defined('_JEXEC') or die;

/**
 * The action group object
 *
 * @property-read  string  $component
 * @property-read  string  $section
 *
 * @since  2.4.0
 */
class ActionGroup
{
	/**
	 * Action name
	 *
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	public $name;

	/**
	 * Action title
	 *
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	public $title;

	/**
	 * Action label
	 *
	 * @var  Action[]
	 *
	 * @since  2.4.0
	 */
	public $actions = array();

	/**
	 * Component name
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $component;

	/**
	 * Rules section
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $section;

	/**
	 * Constructor
	 *
	 * @param   SimpleXMLElement  $xml
	 * @param   string            $component
	 * @param   string            $section
	 *
	 * @since   2.4.0
	 */
	public function __construct($xml, $component, $section)
	{
		$name = $xml->getName() === 'actions' ? (string) $xml['name'] : null;

		$this->component = $component;
		$this->section   = $section;
		$this->name      = $name ?: 'default';
		$this->title     = (string) $xml['title'] ?: strtoupper(($component ?: 'SELLACIOUS') . '_ACTIONS_' . $this->name);

		$elements = $xml->xpath('action[@name]');

		foreach ($elements as $el)
		{
			$action = new Action($el, $component, $section);

			$this->actions[$action->name] = $action;
		}
	}

	/**
	 * Magic method to read properties
	 *
	 * @param   string  $name
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	public function __get($name)
	{
		return isset($this->$name) ? $this->$name : null;
	}
}
