<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Joomla\CMS\Input\Cli;
use Joomla\Registry\Registry;

/**
 * A command line base class for the Sellacious cli applications
 *
 * @since   1.6.1
 */
class SellaciousCliApplication extends JApplicationCli
{
	/**
	 * SellaciousCliApplication constructor.
	 *
	 * @param   Cli               $input
	 * @param   Registry          $config
	 * @param   JEventDispatcher  $dispatcher
	 *
	 * @since   1.6.1
	 */
	public function __construct(Cli $input = null, Registry $config = null, JEventDispatcher $dispatcher = null)
	{
		parent::__construct($input, $config, $dispatcher);

		JFactory::$application = $this;

		JLoader::import('sellacious.loader');

		JPluginHelper::importPlugin('system');

		if (class_exists('SellaciousHelper'))
		{
			$obj = new stdClass;

			$obj->id   = 2;
			$obj->name = 'sellacious';
			$obj->path = JPATH_SELLACIOUS;

			JApplicationHelper::addClientInfo($obj);
		}
	}

	public function getTemplate()
	{
		return 'protostar';
	}

	public function isClient($name)
	{
		return $name == 'cli';
	}

	public function isAdmin()
	{
		return false;
	}

	public function isSite()
	{
		return false;
	}

	public function enqueueMessage($message, $type = 'message')
	{
		$this->out($message, true);
	}
}
