<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Schedule;

use JDate;
use Exception;
use stdClass;

defined('_JEXEC') or die;

/**
 * The schedule class
 *
 * @since   2.4.0
 */
abstract class Schedule
{
	/**
	 * Frequency type of recurrence
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $frequency;

	/**
	 * Interval size of recurrence
	 *
	 * @var  int
	 *
	 * @since   2.4.0
	 */
	protected $interval;

	/**
	 * Repeat by
	 *
	 * @var  int
	 *
	 * @since   2.4.0
	 */
	protected $repeatBy;

	/**
	 * Repeat on
	 *
	 * @var  int
	 *
	 * @since   2.4.0
	 */
	protected $repeatOn;

	/**
	 * First run date
	 *
	 * @var  JDate
	 *
	 * @since   2.4.0
	 */
	protected $startDate;

	/**
	 * Last run on
	 *
	 * @var  JDate
	 *
	 * @since   2.4.0
	 */
	protected $lastRun;

	/**
	 * Schedule constructor
	 *
	 * @param   JDate  $start
	 * @param   int    $interval
	 * @param   int    $repeatBy
	 * @param   int    $repeatOn
	 *
	 * @since   2.4.0
	 */
	public function __construct(JDate $start, $interval = 1, $repeatBy = null, $repeatOn = null)
	{
		$this->startDate = $start;

		$this->setInterval($interval);
		$this->setRepeatBy($repeatBy);
		$this->setRepeatOn($repeatOn);
	}

	/**
	 * Get a schedule object instance from given values
	 *
	 * @param   stdClass  $obj
	 *
	 * @return  Schedule
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getInstance(stdClass $obj)
	{
		$type     = $obj->recurrence;
		$interval = $obj->repeat_every;
		$repeatBy = $obj->repeat_by;
		$repeatOn = $obj->repeat_on;
		$lastRun  = $obj->last_run;
		$start    = new JDate($obj->run_date);

		switch ($type)
		{
			case 'd':
				$schedule = new ScheduleDaily($start, $interval);
				break;
			case 'w':
				$schedule = new ScheduleWeekly($start, $interval);
				break;
			case 'm':
				$schedule = new ScheduleMonthly($start, $interval, $repeatBy, $repeatOn);
				break;
			default:
				$schedule = new ScheduleOnce($start);
				break;
		}

		$schedule->setLastRun($lastRun);

		return $schedule;
	}

	/**
	 * Set last run date
	 *
	 * @param   JDate|string  $dateTime
	 *
	 * @since   2.4.0
	 */
	public function setLastRun($dateTime)
	{
		if (is_string($dateTime))
		{
			if ($dateTime === 'now')
			{
				$dateTime = new JDate;
			}
			else
			{
				$dateTime = substr($dateTime, 0, 19);
				$dateTime = $dateTime === '0000-00-00 00:00:00' ? null : JDate::createFromFormat('Y-m-d H:i:s', $dateTime);
			}
		}

		if ($dateTime instanceof \DateTime)
		{
			// Convert to JDate instance
			$this->lastRun = new JDate($dateTime->format('Y-m-d H:i:s'));
		}
	}

	/**
	 * Set interval size
	 *
	 * @param  int  $interval
	 *
	 * @since   2.4.0
	 */
	public function setInterval($interval)
	{
		$this->interval = (int) $interval;
	}

	/**
	 * Set repeat by
	 *
	 * @param  int  $repeatBy
	 *
	 * @since   2.4.0
	 */
	public function setRepeatBy($repeatBy)
	{
		$this->repeatBy = (int) $repeatBy;
	}

	/**
	 * Set repeat on day / date
	 *
	 * @param  int  $repeatOn
	 *
	 * @since   2.4.0
	 */
	public function setRepeatOn($repeatOn)
	{
		$this->repeatOn = (int) $repeatOn;
	}

	/**
	 * Check whether the schedule is finished
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function isEnd()
	{
		$dueDate = $this->getDueDate();

		return $dueDate ? true : false;
	}

	/**
	 * Check whether the schedule is due now
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function isDue()
	{
		$dueDate = $this->getDueDate();

		return $dueDate ? $dueDate->format('U') <= time() : false;
	}

	/**
	 * Calculate and return the due date for this schedule
	 *
	 * @return  JDate|null
	 *
	 * @since   2.4.0
	 */
	public function getDueDate()
	{
		if ($this->startDate <= $this->lastRun)
		{
			return $this->nextDueAfter($this->lastRun);
		}
		else
		{
			return $this->firstDue();
		}
	}

	/**
	 * Get the first execution time for the schedule
	 *
	 * @return  JDate|null
	 *
	 * @since   2.4.0
	 */
	abstract protected function firstDue();

	/**
	 * Get the next execution time for the schedule after given date-time
	 *
	 * @param   JDate  $last
	 *
	 * @return  JDate|null
	 *
	 * @since   2.4.0
	 */
	abstract protected function nextDueAfter(JDate $last);
}
