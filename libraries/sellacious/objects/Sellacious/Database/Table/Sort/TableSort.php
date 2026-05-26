<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Database\Table\Sort;

use JsonSerializable;

defined('_JEXEC') or die;

class TableSort implements JsonSerializable
{
	protected $col;

	protected $dir;

	protected $jsonCol;

	protected $cast;

	const SORT_ASC = 1;

	const SORT_DESC = -1;

	/**
	 * Filter constructor
	 *
	 * @param  string  $col
	 * @param  int     $dir
	 * @param  string  $jsonCol
	 * @param  string  $cast
	 *
	 * @since   2.4.0
	 */
	public function __construct($col, $dir = self::SORT_ASC, $jsonCol = false, $cast = false)
	{
		$this->col     = $col;
		$this->dir     = $dir;
		$this->jsonCol = $jsonCol;
		$this->cast    = $cast;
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
		return get_object_vars($this);
	}

	/**
	 * Get sort column name
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getCol()
	{
		return $this->col;
	}

	/**
	 * Get sort direction
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	public function getDir()
	{
		return $this->dir;
	}

	/**
	 * Get json column where this column resides
	 *
	 * @return  string|bool
	 *
	 * @since   2.4.1
	 */
	public function getJsonColumn()
	{
		return $this->jsonCol;
	}

	/**
	 * Get type in which this column will be casted before sorting
	 *
	 * @return  string|false
	 *
	 * @since   2.4.5
	 */
	public function getCast()
	{
		return $this->cast;
	}
}
