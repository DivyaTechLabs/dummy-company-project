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
class ScheduleOnce extends Schedule
{
	/**
	 * Schedule constructor
	 *
	 * @param   JDate  $start
	 *
	 * @since   2.4.0
	 */
	public function __construct(JDate $start)
	{
		parent::__construct($start);
	}

	/**
	 * Get the first execution time for the schedule
	 *
	 * @return  JDate|null
	 *
	 * @since   2.4.0
	 */
	protected function firstDue()
	{
		return clone $this->startDate;
	}

	/**
	 * Get the next execution time of the schedule from given date-time
	 *
	 * @param   JDate  $last
	 *
	 * @return  JDate|null
	 *
	 * @since   2.4.0
	 */
	protected function nextDueAfter(JDate $last)
	{
		return null;
	}
}
