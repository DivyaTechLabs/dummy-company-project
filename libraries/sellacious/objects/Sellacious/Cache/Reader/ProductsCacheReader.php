<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Cache\Reader;

defined('_JEXEC') or die;

/**
 * Class ProductsCacheReader
 *
 * @package  Sellacious\Cache
 *
 * @since   2.4.0
 */
class ProductsCacheReader extends AbstractCacheReader
{
	/**
	 * AbstractCacheReader constructor
	 *
	 * @throws  \Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct()
	{
		parent::__construct('products');
	}
}
