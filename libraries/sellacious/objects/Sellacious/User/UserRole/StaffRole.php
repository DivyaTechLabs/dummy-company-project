<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Rajesh Lohar <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access.

namespace Sellacious\User\UserRole;

defined('_JEXEC') or die;

/**
 * Staff Role class, provides information to perform task for autocomplete field
 *
 * @since  2.4.0
 */
class StaffRole extends AbstractUserRole
{
	/**
	 * Type of Users role
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	const ROLE_NAME = 'staff';

	/**
	 * Table name to fetch users list
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	const TABLE_NAME = '#__sellacious_staffs';
}
