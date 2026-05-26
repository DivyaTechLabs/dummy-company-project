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

JLoader::register('SellaciousModelProducts', __DIR__ . '/products.php');

/**
 * Methods supporting a list of products from one seller store
 *
 * @since   1.0.0
 */
class SellaciousModelStore extends SellaciousModelProducts
{
	/**
	 * Method to auto-populate the model state
	 *
	 * This method should only be called once per instantiation and is designed
	 * to be called on the first call to the getState() method unless the model
	 * configuration flag to ignore the request is set
	 *
	 * Note: Calling getState in this method will result in recursion
	 *
	 * @param   string  $ordering   An optional ordering field
	 * @param   string  $direction  An optional direction (asc|desc)
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		parent::populateState($ordering, $direction);

		$this->state->set('store.id', $this->app->input->getInt('id'));
	}

	/**
	 * Return a store item
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function getItem()
	{
		$userId = $this->state->get('store.id');
		$db     = $this->getDbo();
		$query  = $db->getQuery(true);

		$query->select('*')
			->from('#__sellacious_sellers')
			->where('user_id = ' . (int) $userId);

		return $db->setQuery($query)->loadObject();
	}
}
