<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Config\ConfigForm;

// No direct access
defined('_JEXEC') or die;

use JForm;
use Joomla\Registry\Registry;
use Sellacious\Config\ConfigForm;
use Sellacious\Config\ConfigHelper;
use Sellacious\ListView\ListTableFactory;

/**
 * Class for configuration form of different views
 *
 * @since   2.4.0
 */
class ListViews extends ConfigForm
{
	/**
	 * Process an existing form to load fields for this config
	 *
	 * @param   JForm   $form   The form object
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  The name of the plugin group to import (defaults to "content").
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function processForm($form, $data, $group = 'content')
	{
		if (!parent::processForm($form, $data, $group))
		{
			return false;
		}

		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->get('order_status_change', 0) == 0)
		{
			/* @var JFormFieldListViewElements $orderItemCols */
			$orderItemCols = $form->getField('order_item_form_columns', 'order_view_settings');

			if ($orderItemCols)
			{
				$orderItemCols->addOption('COM_SELLACIOUS_CONFIG_ORDERS_ITEM_FORM_FIELDS_OPTION_FULFIL_NOW', ['value' => 'fulfil_now']);
			}
		}

		return true;
	}

	/**
	 * Get data saved for the configuration form
	 *
	 * @return  Registry
	 *
	 * @since   2.4.0
	 */
	public function getData()
	{
		$data      = new Registry;
		$oldConfig = ConfigHelper::getInstance('com_sellacious');

		// Compatibility added with old configurations
		$newOrdersConfig = $this->config->getArray('order_view_settings', []);
		$newOrdersConfig = new Registry($newOrdersConfig);

		$oldOrdersConfig = $oldConfig->getArray('order_view_settings', []);
		$oldOrdersConfig = new Registry($oldOrdersConfig);

		$oldOrdersConfig->merge($newOrdersConfig, true);

		$data->set('order_view_settings', $oldOrdersConfig->toArray());

		// Process defaults
		$manifestPath = 'components/com_sellacious/models/manifests/';
		$this->processDefaultValues($data, 'order_view_settings.order_view_columns', $manifestPath . 'orders-config-listviewtable.xml');
		$this->processDefaultValues($data, 'order_view_settings.order_item_form_columns', $manifestPath . 'orderitems-config-listviewtable.xml');

		return $data;
	}

	/**
	 * Add any values to the data, which should be enabled by default in case they're not saved in DB
	 *
	 * @param   Registry  $data          Config data to process
	 * @param   string    $param         Config parameter
	 * @param   string    $manifestPath  Path of the manifest file of List Table corresponding to the config parameter
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function processDefaultValues($data, $param, $manifestPath)
	{
		$dataTable = ListTableFactory::getInstance();
		$dataTable->setManifestPath($manifestPath);

		if ($defaultOrderCols = $dataTable->getDefaultValues())
		{
			$defaultOrderCols = array_fill_keys($defaultOrderCols, 1);
			$value            = (array) $data->get($param, []);

			$data->set($param, $value + $defaultOrderCols);
		}

	}
}
