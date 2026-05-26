<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Indexing\Url;

use stdClass;

/**
 * Trait for an url entity that belongs to a record
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
trait ItemUrlTrait
{
	/**
	 * The record object that this url points to
	 *
	 * @var   stdClass
	 *
	 * @since   2.4.4
	 */
	protected $record;

	/**
	 * Bind the record
	 *
	 * @param   stdClass  $record  The record object
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function bind(stdClass $record)
	{
		$this->record = $record;
	}

	/**
	 * Get the record state
	 *
	 * @return  bool
	 *
	 * @since   2.4.4
	 */
	abstract public function isActive();
}
