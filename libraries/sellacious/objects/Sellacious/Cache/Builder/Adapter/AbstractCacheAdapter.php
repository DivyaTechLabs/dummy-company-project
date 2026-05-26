<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Cache\Builder\Adapter;

use Exception;
use JDatabaseDriver;
use JFactory;
use Sellacious\Config\Config;
use Sellacious\Config\ConfigHelper;
use SellaciousHelper;

abstract class AbstractCacheAdapter
{
	/**
	 * Sellacious application helper
	 *
	 * @var    SellaciousHelper
	 *
	 * @since   2.4.0
	 */
	public $helper;

	/**
	 * Sellacious configuration object
	 *
	 * @var  Config
	 *
	 * @since   2.4.0
	 */
	public $config;

	/**
	 * The database driver object
	 *
	 * @var    JDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	public $db;

	/**
	 * AbstractCacheAdapter constructor
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct()
	{
		$this->db     = JFactory::getDbo();
		$this->helper = SellaciousHelper::getInstance();
		$this->config = ConfigHelper::getInstance('com_sellacious');
	}
}
