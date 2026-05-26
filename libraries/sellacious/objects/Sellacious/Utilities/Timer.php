<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Utilities;

use DateTime;
use Exception;
use JDate;
use JFactory;
use JFile;
use JFolder;
use JHtml;
use JText;
use PDO;
use PDOException;
use PDOStatement;

defined('_JEXEC') or die;

/**
 * The timer utility to time a process with progress logging
 *
 * @since   1.4.7
 */
class Timer
{
	/**
	 * @var    static[]
	 *
	 * @since  1.4.7
	 */
	private static $timers = array();

	/**
	 * @var    string
	 *
	 * @since  1.4.7
	 */
	protected $name;

	/**
	 * @var    bool
	 *
	 * @since  1.4.7
	 */
	protected $active = false;

	/**
	 * @var    float
	 *
	 * @since  1.4.7
	 */
	protected $start = 0;

	/**
	 * @var    float
	 *
	 * @since  1.4.7
	 */
	protected $last = 0;

	/**
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $logfile;

	/**
	 * @var    PDO
	 *
	 * @since   2.4.0
	 */
	protected $dbo;

	/**
	 * @var    PDOStatement
	 *
	 * @since   2.4.0
	 */
	protected $statement;

	/**
	 * The execution times for each processor
	 *
	 * @var    array
	 *
	 * @since   2.4.0
	 */
	protected $laps = array();

	/**
	 * Private constructor to prevent externally instantiation
	 *
	 * @param   string  $name     The timer name/identifier
	 * @param   string  $logfile  The log file where the output shall be written,
	 *                            if omitted a new file is created in Joomla tmp_path
	 *
	 * @throws  PDOException
	 *
	 * @since   1.4.7
	 */
	private function __construct($name, $logfile = null)
	{
		if (!$logfile)
		{
			$date    = new JDate;
			$now     = $date->format('Y-m-d H-i-s-T');
			$dirname = JFactory::getConfig()->get('log_path');
			$logfile = $dirname . '/' . strtolower($name . '-' . $now . '.log.db');
		}

		$this->name    = $name;
		$this->logfile = $logfile;

		$this->setupStorage();
	}

	/**
	 * Public interface to get an instance of this object uniquely identified by the <var>$name</var>
	 *
	 * @param   string  $name     The timer name/identifier
	 * @param   string  $logfile  The log file where the output shall be written,
	 *                            if omitted a new file is created in Joomla tmp_path
	 *
	 * @return  Timer
	 *
	 * @throws  PDOException
	 *
	 * @since   1.4.7
	 */
	public static function getInstance($name, $logfile = null)
	{
		if (!isset(static::$timers[$name]))
		{
			static::$timers[$name] = new static($name, $logfile);
		}

		return static::$timers[$name];
	}

	/**
	 * Set the time taken by a process
	 *
	 * @param   string  $key
	 * @param   float   $sec
	 * @param   bool    $since
	 *
	 * @return  float
	 *
	 * @since   2.4.0
	 */
	public function addLapTime($key, $sec = 0, $since = true)
	{
		if ($since)
		{
			$sec = microtime(true) - $sec;
		}

		return $this->laps[$key] = isset($this->laps[$key]) ? $sec : $this->laps[$key] + $sec;
	}

	/**
	 * Get the time taken by one or all processes logged
	 *
	 * @param   string  $key
	 * @param   float   $sec
	 * @param   bool    $since
	 *
	 * @return  float|float[]
	 *
	 * @since   2.4.0
	 */
	public function getLapTime($key = null)
	{
		if ($key)
		{
			return isset($this->laps[$key]) ? $this->laps[$key] : 0.0;
		}

		return $this->laps;
	}

	/**
	 * Start the timer with capturing the current micro-timestamp
	 *
	 * @param   string  $note  The note for the process started which this timer is about tracking
	 *
	 * @return  void
	 *
	 * @since   1.4.7
	 */
	public function start($note)
	{
		$this->enqueueMessage(JText::sprintf('COM_SELLACIOUS_TIMER_START', $note));

		$now = microtime(true);

		$this->active = true;
		$this->start  = $now;
		$this->last   = $now;
	}

	/**
	 * Hit the timer with capturing the current micro-timestamp to indicate progress of current tracked process
	 *
	 * @param   int     $count     The progress level reached
	 * @param   int     $interval  After each <var>$interval</var> number of progress the log will be written and not on every hit
	 * @param   string  $note      The note for the tracked running process
	 *
	 * @return  void
	 *
	 * @since   1.4.7
	 */
	public function hit($count, $interval, $note)
	{
		if ($interval == 0 || ($count > 0 && $count % $interval == 0))
		{
			$this->enqueueMessage(JText::sprintf('COM_SELLACIOUS_TIMER_HIT', $count, $note));

			if ($this->active)
			{
				$this->last = microtime(true);
			}
		}
	}

	/**
	 * End the timer with capturing the current micro-timestamp when the job is finished
	 *
	 * @param   string  $note  The note for the process which this timer is tracking
	 *
	 * @return  void
	 *
	 * @since   1.4.7
	 */
	public function stop($note)
	{
		$this->enqueueMessage(JText::sprintf('COM_SELLACIOUS_TIMER_END', $note), 'success');

		$this->enqueueMessage(JText::sprintf('COM_SELLACIOUS_MEMORY_USAGE', JHtml::_('number.bytes', memory_get_peak_usage(true))));

		$this->active = false;
		$this->start  = 0;
		$this->last   = 0;
	}

	/**
	 * Stop the timer with capturing the current micro-timestamp when the job is interrupted due to some error
	 *
	 * @param   string  $note  The note for the process which this timer is tracking
	 *
	 * @return  void
	 *
	 * @since   1.4.7
	 */
	public function interrupt($note)
	{
		$this->enqueueMessage(JText::sprintf('COM_SELLACIOUS_TIMER_INTERRUPT', $note), 'error');

		$this->enqueueMessage(JText::sprintf('COM_SELLACIOUS_MEMORY_USAGE', JHtml::_('number.bytes', memory_get_peak_usage(true))));

		$this->active = false;
		$this->start  = 0;
		$this->last   = 0;
	}

	/**
	 * Log an exception
	 *
	 * @param   Exception  $exception
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function exception(Exception $exception)
	{
		$message  = JText::sprintf('Error: %s', $exception->getMessage());
		$message .= PHP_EOL;
		$message .= JText::sprintf('Error in %s:%s', $exception->getFile(), $exception->getLine());
		$message .= PHP_EOL;
		$message .= $exception->getTraceAsString();

		$this->enqueueMessage($message, 'error');
	}

	/**
	 * Whether the process is running
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function isActive()
	{
		return $this->active;
	}

	/**
	 * Add a message to the logs
	 *
	 * @param   string  $message
	 * @param   string  $type
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function enqueueMessage($message, $type = 'info')
	{
		$now  = microtime(true);
		$date = DateTime::createFromFormat('U.u', number_format($now, 6, '.', ''));
		$ts   = $date->format('Y-m-d\TH:i:s.u\Z');
		$lap  = '–';

		if ($this->active)
		{
			list($d, $u) = explode('.', sprintf('%.5f', $now - $this->start));

			$lap = sprintf(($d > 3600 ? '%1$02d:' : '') . '%2$02d:%3$02d.%4$s', $d / 3600, $d / 60 % 60, ($d % 60) % 60, $u);
		}

		$parameters = array('ts' => $ts, 'typ' => $type, 'msg' => $message, 'lap' => $lap, 'pid' => getmypid());

		if ($this->statement)
		{
			$this->statement->execute($parameters);
		}
	}

	/**
	 * Create the storage file
	 *
	 * @return  void
	 *
	 * @throws  PDOException
	 *
	 * @since   2.4.0
	 */
	protected function setupStorage()
	{
		if (file_exists($this->logfile))
		{
			JFile::delete($this->logfile);
		}

		JFolder::create(dirname($this->logfile));

		$dbo = new PDO('sqlite:' . $this->logfile);

		$dbo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		$dbo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);

		$dbo->query('CREATE TABLE IF NOT EXISTS logs (id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT, ts VARCHAR, typ VARCHAR, msg VARCHAR, lap VARCHAR, pid INT)');

		$this->dbo       = $dbo;
		$this->statement = $dbo->prepare('INSERT INTO logs (ts, typ, msg, lap, pid) VALUES (:ts, :typ, :msg, :lap, :pid)');
	}

	/**
	 * Close any open resources for cleanup
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function __destruct()
	{
		if ($this->statement)
		{
			$this->statement->closeCursor();

			$this->statement = null;
		}
	}
}
