<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

/**
 * Mail Queue Table class
 *
 * @since  2.0
 */
class SellaciousTableMailQueue extends SellaciousTable
{
	const STATE_IGNORED = 0;

	const STATE_QUEUED = 1;

	const STATE_SENT = 2;

	const STATE_READ = 3;

	const STATE_TRASHED = -2;

	const STATE_FORCE_RETRY = 4;

	/**
	 * Constructor
	 *
	 * @param   JDatabaseDriver &$db A database connector object
	 */
	public function __construct(&$db)
	{
		$this->_array_fields = array('params', 'sender', 'recipients', 'cc', 'bcc', 'replyto');

		parent::__construct('#__sellacious_mailqueue', 'id', $db);
	}
}
