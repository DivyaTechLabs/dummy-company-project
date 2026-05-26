<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Database\Table\Field;

use Joomla\Utilities\ArrayHelper;
use JsonSerializable;

defined('_JEXEC') or die;

/**
 * @package   Sellacious\Database
 *
 * @since     2.4.0
 */
class SelectField implements JsonSerializable
{
	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $col;

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $alias;

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $function;

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $partition;

	/**
	 * @var   string
	 *
	 * @since   2.4.1
	 */
	public $cast;

	/**
	 * Filter constructor
	 *
	 * @param   string  $col        The column name to select on database
	 * @param   string  $alias      Alias of this selected column
	 * @param   string  $function   Function to be applied on column
	 * @param   string  $partition  Partition over column
	 * @param   string  $cast       Type to be casted of selected column
	 *
	 * @since   2.4.0
	 */
	public function __construct($col, $alias = null, $function = null, $partition = null, $cast = null)
	{
		$this->col       = $col;
		$this->alias     = $alias;
		$this->function  = $function;
		$this->partition = $partition;
		$this->cast      = $cast;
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
	 * Get list of all similar select fields
	 *
	 * @param   string[]  $cols       Columns list, pass associative array [alias => col] to use aliases
	 * @param   string    $function   Function to be applied on each column
	 * @param   string    $partition  Partition over column
	 * @param   string    $cast       The cast in which column will be type casted
	 *
	 * @return  static[]
	 *
	 * @since   2.4.0
	 */
	public static function all(array $cols, $function = null, $partition = null, $cast = null)
	{
		$selects = array();
		$assoc   = ArrayHelper::isAssociative($cols);

		foreach ($cols as $alias => $col)
		{
			if ($assoc)
			{
				$selects[] = new static($col, $alias, $function, $partition, $cast);
			}
			else
			{
				$selects[] = new static($col, null, $function, $partition, $cast);
			}
		}

		return $selects;
	}
}
