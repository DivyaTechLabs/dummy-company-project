<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Distyman\RSFirewall\Blocking;

// No direct access
defined('_JEXEC') or die;

use Distyman\RSFirewall\Traits\ConfigTrait;
use Distyman\RSFirewall\Traits\UserTrait;
use Exception;
use Joomla\CMS\Factory;
use JTable;

/**
 * Class for automatically banning the user if its serial offender
 *
 * @since   2.4.0
 */
class AutoBan
{
	use ConfigTrait, UserTrait;

	/**
	 * Execute the automatic ban on the user, if applicable
	 *
	 * @param   string  $reason  Reason for ban
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function execute($reason)
	{
		$obj = new self;

		$obj->addOffender();

		if ($obj->getTotalAttempts() >= $obj->getRSFConfigValue('autoban_attempts'))
		{
			$obj->clearAttempts();

			$obj->ban($reason);
		}
	}

	/**
	 * Add the user as an offender
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function addOffender()
	{
		$table = JTable::getInstance('Offenders', 'RsfirewallTable');

		$table->set('ip', $this->getIP());
		$table->store();
	}

	/**
	 * Get the number of attempts made by the offender
	 *
	 * @return  integer
	 *
	 * @since   2.4.0
	 */
	protected function getTotalAttempts()
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select($db->qn('id'))
			->from('#__rsfirewall_offenders')
			->where($db->qn('ip') . '=' . $db->q($this->getIP()));

		$db->setQuery($query)->execute();

		return $db->getNumRows();
	}

	/**
	 * Clear the attempts made by the offender
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function clearAttempts()
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->delete()
			->from('#__rsfirewall_offenders')
			->where($db->qn('ip') . '=' . $db->q($this->getIP()));

		$db->setQuery($query)->execute();
	}

	/**
	 * Ban the user for any further attempt to login
	 *
	 * @param   string  $reason  Reason for ban
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function ban($reason)
	{
		$table = JTable::getInstance('Lists', 'RsfirewallTable');
		$data  = array(
			'ip'        => $this->getIP(),
			'type'      => 0,
			'published' => 1,
			'reason'    => $reason
		);

		$table->bind($data);

		if ($table->check())
		{
			$table->store();
		}
		else
		{
			Factory::getApplication()->enqueueMessage($table->getError(), 'warning');
		}
	}
}
