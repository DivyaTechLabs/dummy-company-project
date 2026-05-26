<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

defined('_JEXEC') or die;

/**
 * Distyman maintenance database model
 *
 * @since   2.6.0
 */
class DistymanMaintenanceModelDatabase extends SellaciousModelList
{
	/**
	 * @var   string
	 *
	 * @since   2.6.0
	 */
	protected $option = 'com_distyman_maintenance';

	/**
	 * The constructor method
	 *
	 * @param array $config The config array
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.0
	 */
	public function __construct($config = [])
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = [

			];
		}

		parent::__construct($config);
	}

	/**
	 * Method to get the patch meta list from cache
	 *
	 * @return  array
	 *
	 * @since   2.6.0
	 */
	public function getChanges(): array
	{
		/** @var  JCache $cache */
		$cache = JFactory::getCache($this->option, 'output');

		$cache->setCaching(true);

		return $cache->get('schema.patches.rendered') ?: [];
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.0
	 */
	protected function getListQuery()
	{
		return $this->getDbo()->getQuery(true)->select('1')->where('0');
	}

	/**
	 * Method to get an array of data items.
	 *
	 * @return  array  An array of data items on success, false on failure.
	 *
	 * @since   2.6.0
	 */
	public function getItems()
	{
		$state = $this->getState();
		$items = $this->getChanges();

		$items = array_filter($items, function ($item) use ($state) {
			$search    = $state->get('filter.search');
			$extension = $state->get('list.extension');
			$type      = $state->get('list.type');

			if ($type && $item['mismatch_type'] !== $type)
			{
				return false;
			}

			if ($extension && $item['extension_name'] !== $extension)
			{
				return false;
			}

			if ($search && (
					strpos($item['table_name'], $search) === false &&
					strpos($item['field_name'] ?? '', $search) === false &&
					strpos(implode(',', (array) ($item['attribute_name'] ?? '')), $search) === false
				)
			)
			{
				return false;
			}

			return true;
		});

		return $items;
	}

	/**
	 * Method to get a Pagination object for the data set.
	 *
	 * @return  null
	 *
	 * @since   2.6.0
	 */
	public function getPagination()
	{
		return null;
	}

	/**
	 * Preprocess the form instance
	 *
	 * @param   JForm   $form
	 * @param   mixed   $data
	 * @param   string  $group
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.0
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		if ($form->getName() === 'com_distyman_maintenance.database.filter')
		{
			$changes = $this->getChanges();

			if (count($changes) === 0)
			{
				$form->removeField('extension', 'list');
				$form->removeField('type', 'list');
			}
			else
			{
				$names = array_unique(array_column($changes, 'extension_name'));

				sort($names);

				/** @var  JFormFieldList  $field */
				$field = $form->getField('extension', 'list');

				foreach ($names as $name)
				{
					$field->addOption('- ' . $name, ['value' => $name]);
				}
			}
		}

		parent::preprocessForm($form, $data, $group);
	}
}
