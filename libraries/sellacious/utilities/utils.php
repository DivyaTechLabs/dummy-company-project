<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

class SUtils
{
	/**
	 * Split a given CSV string value to an array
	 *
	 * @param   string    $csv     The input CSV string
	 * @param   callable  $filter  Method to validate each value for filtering
	 *
	 * @return  array
	 *
	 * @since  1.4.6
	 */
	public function splitCsv($csv, callable $filter = null)
	{
		$values = explode(',', $csv);

		if (is_callable($filter))
		{
			$values = array_filter($values, $filter);
		}

		return $values;
	}
}
