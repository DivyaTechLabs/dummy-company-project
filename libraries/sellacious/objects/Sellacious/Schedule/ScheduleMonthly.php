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

defined('_JEXEC') or die;

/**
 * The schedule class
 *
 * @since   2.4.0
 */
class ScheduleMonthly extends Schedule
{
	const BY_DATE = 0;
	const BY_FIRST = 1;
	const BY_SECOND = 2;
	const BY_THIRD = 3;
	const BY_FOURTH = 4;
	const BY_LAST = 5;

	const ON_SUNDAY = 0;
	const ON_MONDAY = 1;
	const ON_TUESDAY = 2;
	const ON_WEDNESDAY = 3;
	const ON_THURSDAY = 4;
	const ON_FRIDAY = 5;
	const ON_SATURDAY = 6;
	const ON_THE_DAY = 7;

	/**
	 * Get the first execution time for the schedule
	 *
	 * @return  JDate|null
	 *
	 * @since   2.4.0
	 */
	protected function firstDue()
	{
		// Probably this should match the criteria (BY/ON) or probably not!

		return clone $this->startDate;
	}

	/**
	 * Get the next execution time of the schedule from given date-time
	 *
	 * @param   JDate  $last
	 *
	 * @return  JDate
	 *
	 * @since   2.4.0
	 */
	protected function nextDueAfter(JDate $last)
	{
		$m      = $this->interval;
		$due    = clone $this->startDate;
		$diff   = $last->diff($this->startDate);
		$months = 12 * $diff->y + $diff->m;
		$terms  = floor($months / $m) + 1;

		$due->modify(sprintf('+%d month', $terms * $m));

		$this->pickDate($due);

		return $due;
	}

	/**
	 * Get the next execution time of the schedule from given date-time
	 *
	 * @param   JDate  $dueDate
	 *
	 * @return  JDate
	 *
	 * @since   2.4.0
	 */
	protected function pickDate(JDate $dueDate)
	{
		if ($this->repeatBy == self::BY_DATE)
		{
			return $dueDate->setDate($dueDate->format('Y'), $dueDate->format('m'), $this->repeatOn);
		}

		if ($this->repeatOn == self::ON_THE_DAY)
		{
			$day = $this->repeatBy == self::BY_LAST ? $dueDate->format('t') : $this->repeatBy;

			return $dueDate->setDate($dueDate->format('Y'), $dueDate->format('m'), $day);
		}

		$by = array('DATE', 'first', 'second', 'third', 'fourth', 'last');
		$on = array('sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'DAY');

		return $dueDate->modify(sprintf('%s %s of %s', $by[$this->repeatBy], $on[$this->repeatOn], $dueDate->format('Y-m')));
	}
}
