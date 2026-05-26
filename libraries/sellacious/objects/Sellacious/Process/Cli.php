<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Process;

use Exception;
use JFactory;
use JFolder;
use JPath;
use JUri;

/**
 * Class to handle execution of cli applications
 *
 * @package     Sellacious
 *
 * @since       2.4.1
 */
class Cli
{
	/**
	 * The php executable path
	 *
	 * @var    string
	 *
	 * @since  2.4.1
	 */
	protected $php;

	/**
	 * The cli app path
	 *
	 * @var    string
	 *
	 * @since  2.4.1
	 */
	protected $script;

	/**
	 * The log file path
	 *
	 * @var    string
	 *
	 * @since  2.4.1
	 */
	protected $logfile;

	/**
	 * Constructor
	 *
	 * @param   string  $script  The cli app path
	 * @param   string  $php     The php executable path
	 *
	 * @since   2.4.1
	 */
	public function __construct($script, $php = 'php')
	{
		$this->php    = $php;
		$this->script = $script;
	}

	/**
	 * Method to set the output log file
	 *
	 * @param   string  $outputFilename  The file name
	 * @param   string  $folder          The folder name
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function setOutputLog($outputFilename, $folder = null)
	{
		$logDir = $folder ?: JFactory::getConfig()->get('log_path') . '/cli/';

		$this->logfile = JPath::clean($logDir . '/' . $outputFilename);

		if (!JFolder::exists(dirname($this->logfile)))
		{
			JFolder::create(dirname($this->logfile));
		}
	}

	/**
	 * Execute the Cli script
	 *
	 * @param   int    $userId      The masked joomla/sellacious user as which the process will be run
	 * @param   array  $arguments   The list of arguments to be added to the command
	 * @param   bool   $background  Whether to run in background (default: true)
	 *
	 * @return  false|string|null  The output from the executed command or process ID if background
	 *                             or NULL if an error occurred or false when the command produces no output.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.1
	 */
	public function execute($userId, array $arguments = [], bool $background = true)
	{
		// Don't check is_executable() for php path due to open_basedir() restrictions
		if (strlen($this->php) === 0 || !file_exists($this->script))
		{
			throw new Exception('PHP executable and script path must be provided.');
		}

		$script  = escapeshellarg($this->script);
		$logfile = $this->logfile ? escapeshellarg($this->logfile) : '';
		$rootUri = escapeshellarg(rtrim(JUri::root(), '/'));
		$isWin   = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';

		$command = "$this->php $script --siteurl=$rootUri --user=$userId";

		foreach ($arguments as $key => $val)
		{
			$command .= " --$key=" . escapeshellarg($val);
		}

		if ($logfile)
		{
			$command .= " --log=$logfile > $logfile";
		}
		else
		{
			$command .= $isWin ? ' > nul' : ' > /dev/null';
		}

		$command .= $isWin ? '' : ' 2>&1';

		if ($background)
		{
			$command = $isWin ? "start /B $command" : "$command & echo \$!";
		}

		return $isWin ? shell_exec($command) : exec($command);
	}
}
