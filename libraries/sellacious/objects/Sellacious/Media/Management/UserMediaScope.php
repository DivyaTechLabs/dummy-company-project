<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Media\Management;

use Joomla\String\Inflector;

/**
 * User Media scope class
 *
 * @since  2.4.1
 */
class UserMediaScope extends MediaScope
{
	/**
	 * Method to get the url of a controller task for the record id
	 *
	 * @param   int     $id    The record id
	 * @param   string  $type  The task type
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	public function getRoute($id, $type = 'edit')
	{
		$inflector  = Inflector::getInstance();
		$primaryKey = $inflector->toSingular($this->context) . '_id';

		return 'index.php?option=' . $this->component . '&task=user.' . $type . '&' . $primaryKey . '=' . $id;
	}
}
