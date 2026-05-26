<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */

/**
 * Sellacious Cache CLI.
 *
 * This is a command-line script to help with sellacious products jcache building.
 */
define('_JEXEC', 1);

define('JPATH_BASE', dirname(__DIR__));

require_once __DIR__ . '/cli.php';
require_once __DIR__ . '/application.php';

error_reporting(0);

/**
 * A command line cron job to run the Sellacious products jcache for list and totals.
 *
 * @since   2.6.2
 */
class SellaciousJCacheCli extends SellaciousCliApplication
{
	/**
	 * Entry point for CLI script
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	public function doExecute()
	{
		$this->out();
		$this->out('Refreshing products totals and list jcache');

		$helper = SellaciousHelper::getInstance();

		$helper->product->getCachedCounts(true);

		JModelLegacy::addIncludePath(JPATH_SELLACIOUS . '/components/com_sellacious/models');
		JModelLegacy::getInstance('Products', 'SellaciousModel')->getItems(true);

		$this->out('Products and totals jcache updated');
		$this->out('EOF');
	}

	/**
	 * Gets the value of a user state variable.
	 *
	 * @param   string  $key      The key of the user state variable.
	 * @param   string  $request  The name of the variable passed in a request.
	 * @param   string  $default  The default value for the variable if not found. Optional.
	 * @param   string  $type     Filter for the variable, for valid values see {@link \JFilterInput::clean()}. Optional.
	 *
	 * @return  mixed  The request user state.
	 *
	 * @since   2.6.2
	 */
	public function getUserStateFromRequest($key, $request, $default = null, $type = 'none')
	{
		// As model needs data of user state! May need to remove this dependency in future
		return null;
	}

	/**
	 * Set the value of a user state variable.
	 *
	 * @param   string  $key      The key of the user state variable.
	 * @param   string  $request  The name of the variable passed in a request.
	 * @param   string  $default  The default value for the variable if not found. Optional.
	 * @param   string  $type     Filter for the variable, for valid values see {@link \JFilterInput::clean()}. Optional.
	 *
	 * @since   2.6.2
	 */
	public function setUserState($key, $request, $default = null, $type = 'none')
	{
		// As model sets data of user state! May need to remove this dependency in future
	}
}

$application = JApplicationCli::getInstance('SellaciousJCacheCli');

$application->execute();
