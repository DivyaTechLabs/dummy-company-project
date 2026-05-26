<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/**
 * Sellacious helper.
 *
 * @since   1.0.0
 */
class SellaciousHelperProfile extends SellaciousHelperBase
{
	/**
	 * Create an empty profile for the given user
	 *
	 * @param   int  $user_id
	 *
	 * @since   1.2.0
	 */
	public function create($user_id)
	{
		$table = $this->getTable();

		$table->load(array('user_id' => $user_id));
		$table->set('user_id', $user_id);
		$table->set('state', 1);

		$table->check();
		$table->store();
	}
}
