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
use Sellacious\Document\UserAgreement;

defined('_JEXEC') or die;

/**
 * Methods supporting a list of Sellacious user records.
 */
class SellaciousModelUsers extends SellaciousModelList
{
	/**
	 * Constructor.
	 *
	 * @param  array  $config  An optional associative array of configuration settings.
	 *
	 * @see    JController
	 * @since  1.6
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'id', 'u.id',
				'name', 'u.name',
				'username', 'u.username',
				'state', 'a.state',
				'ordering', 'a.ordering',
				'sc.title', 'vc.title', 'cc.title', 'mc.title',
				'total_orders', 'total_test_orders'
			);

			$filter      = JFactory::getApplication()->input->get('filter', array(), 'Array');
			$profileType = $filter['profile_type'] ?? '';

			if ($profileType == 'mfr')
			{
				$config['filter_fields'][] = 'mfr_products_count';
			}

			if ($profileType == 'seller')
			{
				$config['filter_fields'][] = 'seller_products_count';
			}

			if (in_array($profileType, ['mfr', 'seller']))
			{
				$config['filter_fields'][] = 'u.registerDate';
			}
		}

		parent::__construct($config);
	}

	/**
	 * Method to allow derived classes to preprocess the form.
	 *
	 * @param   \JForm  $form   A \JForm object.
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @throws  \Exception if there is an error in the form event.
	 *
	 * @since   1.6.0
	 */
	protected function preprocessForm(\JForm $form, $data, $group = 'content')
	{
		if ($form->getName() == 'com_sellacious.users.filter')
		{
			// Show specific categories in Category filter on User Profile Type pages
			$profile_type = $this->getState('filter.profile_type');

			if ($profile_type == 'mfr')
			{
				$profile_type = 'manufacturer';
				$form->removeField('seller_state', 'filter');
			}
			elseif ($profile_type == 'seller')
			{
				$form->removeField('manufacturer_state', 'filter');
			}
			else
			{
				$form->removeField('seller_state', 'filter');
				$form->removeField('manufacturer_state', 'filter');
			}

			if ($profile_type)
			{
				$form->setFieldAttribute('category', 'types', $profile_type, 'filter');

				if ($profile_type != 'manufacturer')
				{
					$actions = $form->getField('action', 'batch');

					$actions->removeOption('value', '2');

					$form->removeField('target_manufacturer', 'batch');
				}
			}
		}

		parent::preprocessForm($form, $data, $group);
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   1.0.0
	 */
	protected function getListQuery()
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$categoryClient   = $this->helper->category->getDefault('client', 'a.id');
		$categoryClientId = $categoryClient ? (int) $categoryClient->id : 0;

		$query->select('u.id, u.name, u.username, u.email, u.block as state, u.activation')
			  ->from('#__users u')
			  ->group('u.id');

		$query->select('a.id as profile_id, a.mobile, a.website, a.currency, a.ordering')
			  ->select('a.state as profile_state, a.ordering')
			  ->join('LEFT', '#__sellacious_profiles a ON a.user_id = u.id');

		$ccid = 'CASE COALESCE(client.category_id, 0) WHEN 0 THEN ' . $categoryClientId . ' ELSE client.category_id END';

		$query->select($ccid . ' AS client_category_id')
			  ->select('cc.title client_category_name')
			  ->join('LEFT', '#__sellacious_clients client ON client.user_id = u.id')
			  ->join('LEFT', '#__sellacious_categories cc ON cc.id = ' . $ccid);

		$query ->select('mfr.category_id AS mfr_category_id, mfr.title AS mfr_company, mfr.id AS mfr_id, mfr.state AS mfr_state, mfr.alias as mfr_alias')
			  ->select('mc.title mfr_category_name')
			  ->join('LEFT', '#__sellacious_manufacturers mfr ON mfr.user_id = u.id')
			  ->join('LEFT', '#__sellacious_categories mc ON mc.id = mfr.category_id');

		$query->select('staff.category_id AS staff_category_id')
			  ->select('sc.title staff_category_name')
			  ->join('LEFT', '#__sellacious_staffs staff ON staff.user_id = u.id')
			  ->join('LEFT', '#__sellacious_categories sc ON sc.id = staff.category_id');

		$query->select('seller.category_id AS seller_category_id, seller.title AS seller_company, seller.id AS seller_id, seller.state AS seller_state, seller.alias as seller_alias')
			  ->select('vc.title seller_category_name')
			  ->join('LEFT', '#__sellacious_sellers seller ON seller.user_id = u.id')
			  ->join('LEFT', '#__sellacious_categories vc ON vc.id = seller.category_id')
			  ->join('LEFT', '#__sellacious_order_items os ON os.seller_uid = u.id')
			  ->join('LEFT', '#__sellacious_orders as o ON o.id = os.order_id');

		// Filter over the search string if set.
		$search = $this->getState('filter.search');

		if (!empty($search))
		{
			if (stripos($search, 'id:') === 0)
			{
				$query->where('u.id = ' . (int) substr($search, 3));
			}
			else
			{
				$search = $db->q('%' . $db->escape($search, true) . '%');
				$query->where('(u.name LIKE ' . $search . ' OR u.username LIKE ' . $search . ')');
			}
		}

		// Filter by published state
		$state = $this->getState('filter.state');

		if (is_numeric($state))
		{
			$query->where('u.block = ' . (int) ($state == 0));
		}

		// Filter by Activation State
		$active = $this->getState('filter.active');

		if (is_numeric($active))
		{
			if ($active == '0')
			{
				$query->where('u.activation IN (' . $db->quote('') . ', ' . $db->quote('0') . ')');
			}
			elseif ($active == '1')
			{
				$query->where($query->length('u.activation') . ' > 1');
			}
		}

		// Filter by profile_type
		$profile_type = $this->getState('filter.profile_type');

		// We won't filter for client type as everyone is a client and hence no filtering out
		if (!empty($profile_type) && in_array($profile_type, explode(',', 'seller,staff,mfr')))
		{
			$query->where($db->qn($profile_type . '.category_id') . ' != ' . $db->q(''));

			$profile_state = $this->getState('filter.' . ($profile_type == 'mfr' ? 'manufacturer' : $profile_type) . '_state');

			if ($profile_state != null)
			{
				$query->where($profile_type . '.state = ' . (int) $profile_state);
			}

			// Total products under the manufacturer
			if ($profile_type == 'mfr')
			{
				$query->select('mfr.product_count_active as mfr_products_count_active, mfr.product_count_total as mfr_products_count');
			}

			if ($profile_type == 'seller')
			{
				$query->select('SUM(o.test_mode = 0) as total_orders, SUM(o.test_mode = 1) as total_test_orders');
				$query->select('seller.product_count_active as seller_products_count_active, seller.product_count_total as seller_products_count');
			}

			if (in_array($profile_type, ['mfr','seller']))
			{
				$query->select('u.registerDate');
			}
		}

		// Filter by category(ies)
		if ($category = (int) $this->getState('filter.category'))
		{
			$catType = $this->helper->category->loadResult(array('list.select' => 'a.type', 'id' => $category));

			switch ($catType)
			{
				case 'client':
					$whereC = array('client.category_id = ' . $category);

					if ($categoryClientId == $category)
					{
						$whereC[] = 'client.category_id = 0';
						$whereC[] = 'client.category_id IS NULL';
					}

					$query->where('(' . implode(' OR ', $whereC) . ')');
					break;
				case 'seller':
					$query->where('seller.category_id = ' . $category);
					break;
				case 'staff':
					$query->where('staff.category_id = ' . $category);
					break;
				case 'manufacturer':
					$query->where('mfr.category_id = ' . $category);
					break;
				default:
					$query->where('0');
			}
		}

		// Filter by joomla user groups (explicit only)
		if ($usergroup = (int) $this->getState('filter.usergroup'))
		{
			$query->join('inner', '#__user_usergroup_map m ON m.user_id = u.id')
				->where('m.group_id = ' . $usergroup);
		}

		// Add the list ordering clause.
		$ordering = $this->state->get('list.fullordering', 'a.ordering ASC');

		if (trim($ordering))
		{
			$query->order($db->escape($ordering));
		}
		else if ($profile_type === 'mfr')
		{
			$query->order('mfr_alias ASC');
		}
		else if ($profile_type === 'seller')
		{
			$query->order('seller_alias ASC');
		}

		return $query;
	}

	/**
	 * Process each item and compute completed progress
	 *
	 * @param   stdClass[]  $items  The items loaded from the database using the list query
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.6.2
	 */
	protected function processList($items): array
	{
		$items = parent::processList($items);

		foreach ($items as $item)
		{
			$model = JModelLegacy::getInstance('User', 'SellaciousModel');

			$model->getState();
			$model->setState('user.id', $item->id);

			$form  = $model->getForm();
			$total = 0;
			$setV  = 0;

			$missing = [];

			foreach ($form->getFieldsets() as $key => $fieldset)
			{
				foreach ($form->getFieldset($fieldset->name) as $field)
				{
					if ($field->required)
					{
						$total++;

						if (is_null($field->value) || $field->value == '' || ($field->getAttribute('default', '') != '' && $field->value === $field->getAttribute('default')))
						{
							$missing[] = JText::sprintf($field->getAttribute('label'));
						}
						else
						{
							$setV++;
						}
					}
				}
			}

			$item->percent_completed = number_format($setV / $total * 100, 2);
			$item->missing_fields    = $missing;

			$termsAgreement     = new UserAgreement($item->id);
			$item->terms_agreed = $termsAgreement->hasAgreed();
		}

		return $items;
	}
}
