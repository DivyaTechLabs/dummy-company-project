<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Pagination;

defined('JPATH_PLATFORM') or die;

/**
 * Pagination object representing a particular item in the pagination lists.
 *
 * @since  2.4.1
 */
class PaginationObject
{
	/**
	 * @var    string  The link text.
	 *
	 * @since  2.4.1
	 */
	public $text;

	/**
	 * @var    integer  The number of rows as a base offset.
	 *
	 * @since  2.4.1
	 */
	public $base;

	/**
	 * @var    string  The link URL.
	 *
	 * @since  2.4.1
	 */
	public $link;

	/**
	 * @var    integer  The prefix used for request variables.
	 *
	 * @since  2.4.1
	 */
	public $prefix;

	/**
	 * @var    boolean  Flag whether the object is the 'active' page
	 *
	 * @since  2.4.1
	 */
	public $active;

	/**
	 * Class constructor.
	 *
	 * @param   string   $text    The link text.
	 * @param   string   $prefix  The prefix used for request variables.
	 * @param   integer  $base    The number of rows as a base offset.
	 * @param   string   $link    The link URL.
	 * @param   boolean  $active  Flag whether the object is the 'active' page
	 *
	 * @since   2.4.1
	 */
	public function __construct($text, $prefix = '', $base = null, $link = null, $active = false)
	{
		$this->text   = $text;
		$this->prefix = $prefix;
		$this->base   = $base;
		$this->link   = $link;
		$this->active = $active;
	}
}
