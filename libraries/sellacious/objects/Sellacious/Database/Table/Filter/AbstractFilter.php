<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Database\Table\Filter;

use JsonSerializable;

defined('_JEXEC') or die;

abstract class AbstractFilter implements JsonSerializable
{
	protected $type;

	/**
	 * Filter constructor
	 *
	 * @param  string  $type
	 *
	 * @since   2.4.0
	 */
	public function __construct($type)
	{
		$this->type = $type;
	}

	/**
	 * Return data which should be serialized by json_encode()
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function jsonSerialize()
	{
		return $this->toArray();
	}

	/**
	 * Return data as array
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function toArray()
	{
		return get_object_vars($this);
	}

	/**
	 * Get the filter element type
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getType()
	{
		return $this->type;
	}
}
