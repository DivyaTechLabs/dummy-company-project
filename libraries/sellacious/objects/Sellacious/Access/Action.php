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
 * The action object
 *
 * @property-read  string  $component
 * @property-read  string  $section
 *
 * @since  2.4.0
 */
class Action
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
	 * Action label
	 *
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	public $title;

	/**
	 * Action description
	 *
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	public $description;

	/**
	 * Action default roles
	 *
	 * @var  string[]
	 *
	 * @since  2.4.0
	 */
	public $roles = array();

	/**
	 * Component name
	 *
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $component;

	/**
	 * Rules section
	 *
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $section;

	/**
	 * Constructor
	 *
	 * @param   SimpleXMLElement  $action
	 * @param   string            $component
	 * @param   string            $section
	 *
	 * @since   2.4.0
	 */
	public function __construct(SimpleXMLElement $action, $component, $section)
	{
		$prefix = strtoupper(($component ?: 'SELLACIOUS') . '_ACTION_' . str_replace('.', '_', $action['name']));

		$this->component   = $component;
		$this->section     = $section;
		$this->name        = (string) $action['name'];
		$this->title       = (string) $action['title'] ?: $prefix . '_LABEL';
		$this->description = (string) $action['description'] ?: $prefix . '_DESC';
		$this->roles       = array_filter(explode(',', (string) $action['roles']), 'strlen');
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
