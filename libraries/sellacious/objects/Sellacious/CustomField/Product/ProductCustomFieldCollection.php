<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\CustomField\Product;

// no direct access.
defined('_JEXEC') or die;

use Exception;
use Sellacious\CustomField\Category\CategoryCustomFieldCollection;

/**
 * Sellacious class to fetch list of custom fields for a particular product, based on different conditions
 *
 * @since   2.4.0
 */
class ProductCustomFieldCollection extends CategoryCustomFieldCollection
{
	/**
	 * @param   int  $productId
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($productId)
	{
		parent::__construct();

		if ($productId)
		{
			$categoryIds = $this->helper->product->getCategories($productId);

			$this->setCategories($categoryIds);
		}
	}
}
