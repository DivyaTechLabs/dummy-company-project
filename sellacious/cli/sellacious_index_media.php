<?php
/**
 * @version     __DEPLOY_VERSION__
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2024 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */

/**
 * Sellacious Index Media CLI.
 *
 * This is a command-line script to index and move if enabled media files from sellacious defined pattern directory
 */

use Sellacious\Media\MediaIndexHelper;

define('_JEXEC', 1);

define('JPATH_BASE', dirname(__DIR__));

require_once __DIR__ . '/cli.php';
require_once __DIR__ . '/application.php';

/**
 * A command line cron job to index the Sellacious media from pattern defined directories.
 *
 * @since   __DEPLOY_VERSION__
 */
class SellaciousIndexMediaCli extends SellaciousCliApplication
{
	/**
	 * Entry point for Smart Search CLI script
	 *
	 * @return  void
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function doExecute()
	{
		ob_start();

		$this->out();
		$this->out(JText::_('Sellacious Index Media'));
		$this->out('============================');

		$force   = $this->input->get('force');
		$logfile = $this->input->get('log', '', 'raw');

		if (!$logfile)
		{
			$config  = JFactory::getConfig();
			$now     = JFactory::getDate();
			$logfile = $config->get('tmp_path') . '/index-media-logs/' . $now->format('Y-m-d') . '/s-index-media-' . $now->format('His') . '.log';
		}

		// Setting HTTP_HOST as empty because it won't be available for CLI
		if (!isset($_SERVER['HTTP_HOST']))
		{
			$_SERVER['HTTP_HOST'] = '';
		}

		// Set root url for CLI
		JUri::root(false, $this->input->get('siteurl', '', 'raw'));

		$this->indexMedia($force, $logfile);

		$extra = ob_get_contents();
		$this->out($extra);
		$this->out('Media index process finished.');
		$this->out('EOF');

		$this->out();
	}

	/**
	 * Index media files from defined path on global config media
	 *
	 * @param   bool    $force
	 * @param   string  $logfile
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function indexMedia($force, $logfile)
	{
		// Remove the script time limit.
		@set_time_limit(0);
		ini_set('memory_limit', '5G');
		jimport('joomla.filesystem.folder');

		$tmp  = JFactory::getConfig()->get('tmp_path');
		$lock = $tmp . '/.s-index-media-lock';

		try
		{
			if ($force && is_dir($lock))
			{
				JFolder::delete($lock);
			}

			if (!@mkdir($lock))
			{
				$this->out('Could not acquire system lock for index media. Another same process is already running.');
			}
			else
			{
				file_put_contents($lock . '/pid', getmypid());
				file_put_contents($lock . '/log', $logfile);

				$s = microtime(true);

				MediaIndexHelper::startIndexers($logfile);

				$d = microtime(true) - $s;

				$this->out('Media indexing finished in ' . $d . ' seconds.');
			}
		}
		catch (Exception $e)
		{
			$this->out('========= ERROR ===================');

			$this->out($e->getMessage());
			$this->out(PHP_EOL);
			$this->out($e->getFile() . ' : ' . $e->getLine());
			$this->out(PHP_EOL);
			$this->out($e->getTraceAsString());

			$this->out('========= ERROR ==================');
		}

		// Only release lock if locked by me, allow other forced job to keep running
		if (trim(@file_get_contents($lock . '/pid')) == getmypid())
		{
			JFolder::delete($lock);
		}
	}
}

$application = JApplicationCli::getInstance('SellaciousIndexMediaCli');

JFactory::$application = $application;

$application->execute();
