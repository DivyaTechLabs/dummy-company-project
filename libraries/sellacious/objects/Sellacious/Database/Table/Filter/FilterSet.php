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

defined('_JEXEC') or die;

class FilterSet extends AbstractFilter
{
	protected $type;

	/**
	 * List of filter elements
	 *
	 * @param  AbstractFilter[]
	 *
	 * @since   2.4.0
	 */
	protected $elements = array();

	/**
	 * Add a filter element to set
	 *
	 * @param  AbstractFilter  $element
	 *
	 * @since   2.4.0
	 */
	public function addElement(AbstractFilter $element)
	{
		$this->elements[] = $element;
	}

	/**
	 * Get count of elements
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	public function count()
	{
		return count($this->elements);
	}

	/**
	 * Get list of elements
	 *
	 * @return  AbstractFilter[]
	 *
	 * @since   2.4.0
	 */
	public function getElements()
	{
		return $this->elements;
	}
}
