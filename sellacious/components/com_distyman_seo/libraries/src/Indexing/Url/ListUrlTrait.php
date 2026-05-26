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

/**
 * Trait for an url entity that can have page query parameters
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
trait ListUrlTrait
{
	/**
	 * Method to get the total number of items in all pages
	 *
	 * @return  integer
	 *
	 * @since   2.4.4
	 */
	abstract public function getTotal();
}
