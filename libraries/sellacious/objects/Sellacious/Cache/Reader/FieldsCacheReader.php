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

use Exception;

defined('_JEXEC') or die;

/**
 * Class FieldsCacheReader
 *
 * @package  Sellacious\Cache
 *
 * @since   2.5.4
 */
class FieldsCacheReader extends AbstractCacheReader
{
	/**
	 * Constructor
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.4
	 */
	public function __construct()
	{
		parent::__construct('fields');
	}
}
