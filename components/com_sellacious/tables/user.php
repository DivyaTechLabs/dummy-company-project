<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Event\Event;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Communication\CommunicationHelper;
use Sellacious\Template\UserVerifiedNotificationTemplate;

/**
 * Sellacious User Table class
 *
 * @since   1.2.0
 */
class SellaciousTableUser extends JTableUser
{
	/**
	 * @var   SellaciousHelper
	 *
	 * @since   1.2.0
	 */
	protected $helper;

	/**
	 * Constructor
	 *
	 * @param   JDatabaseDriver  $db  A database connector object
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function __construct(&$db)
	{
		parent::__construct($db);

		$this->setColumnAlias('published', 'state');

		$this->helper = SellaciousHelper::getInstance();
	}

	public function get($property, $default = null)
	{
		if ($property == 'published' || $property == 'state')
		{
			return !$this->get('block');
		}

		return parent::get($property, $default);
	}

	/**
	 * Method to set the user block state
	 *
	 * @param   mixed    $pks     An optional array of primary key values to update. If not set the instance property
	 *                            value is used.
	 * @param   integer  $state   The publishing state. eg. [0 = unblock, 1 = block]
	 * @param   integer  $userId  The user id of the user performing the operation.
	 *
	 * @return  bool  True on success.
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function publish($pks = null, $state = 1, $userId = 0)
	{
		// Initialise variables.
		$k = $this->_tbl_key;

		// Sanitize input.
		$pks = ArrayHelper::toInteger($pks);

		// Publish is analogous to unblock, not to block
		$block = !$state;

		// If there are no primary keys set check to see if the instance key is set.
		if (empty($pks))
		{
			if ($this->$k)
			{
				$pks = array($this->$k);
			}
			// Nothing to set publishing state on, return false.
			else
			{
				throw new Exception(JText::_('JLIB_DATABASE_ERROR_NO_ROWS_SELECTED'));
			}
		}

		// Update the publishing state for rows with the given primary keys.
		$query = $this->_db->getQuery(true);
		$query->update($this->_tbl);
		$query->set('block = ' . (int) $block);

		if ($block == 0)
		{
			// Also activate on unblock
			$query->set('activation = \'\'');
		}

		// Build the WHERE clause for the primary keys.
		$query->where($k . ' = ' . implode(' OR ' . $k . ' = ', $pks));

		$this->_db->setQuery($query);

		// Check for a database error.
		try
		{
			$this->_db->execute();

			if (!$block)
			{
				foreach ($pks as $pk)
				{
					$event = new Event('onAfterUserUnblock');
					$event->setArgument('user', JFactory::getUser($pk));

					CommunicationHelper::eventNotification($event, UserVerifiedNotificationTemplate::class, array('admin', 'self'));
				}
			}
		}
		catch (Exception $e)
		{
			throw new Exception(JText::sprintf('JLIB_DATABASE_ERROR_PUBLISH_FAILED', get_class($this), $e->getMessage()));
		}

		// If the JTable instance value is in the list of primary keys that were set, set the instance.
		if (in_array($this->$k, $pks))
		{
			$this->set('block', $block);
		}

		return true;
	}
}
