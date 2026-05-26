<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\ListView\ListTableFactory;

defined('_JEXEC') or die;

/**
 * View class for a list of order items.
 *
 * @since  2.4.0
 */
class SellaciousViewOrderItems extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $action_prefix = 'order';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_item = 'order';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_list = 'orderitems';

	/**
	 * @var    bool
	 *
	 * @since  2.4.0
	 */
	protected $only_electronic = false;

	/**
	 * @var    bool
	 *
	 * @since  2.4.0
	 */
	protected $allow_status_edit = false;

	/**
	 * @var    stdClass
	 *
	 * @since  2.4.0
	 */
	protected $order = null;

	/**
	 * @var    array
	 *
	 * @since  2.4.0
	 */
	protected $list_columns = array();

	/**
	 * @var    array
	 *
	 * @since  2.4.0
	 */
	protected $config;

	/**
	 * Method to prepare data/view before rendering the display.
	 * Child classes can override this to alter view object before actual display is called.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function prepareDisplay()
	{
		/** @var SellaciousModelOrderItems $model */
		$model = $this->getModel();
		$canDo = AccessHelper::getAllowed('com_sellacious');

		$productTypes            = array_unique(ArrayHelper::getColumn($this->items, 'product_type'));
		$isItemWise              = $this->items[0]->status->seller_uid == 0;
		$this->only_electronic   = !in_array('physical', $productTypes) && !in_array('package', $productTypes);
		$this->order             = $model->getOrderDetails($this->state->get('com_sellacious.orderstatusform.order_id'));
		$this->allow_status_edit = $canDo->some(array('order.item.edit.status', 'order.item.edit.status.own')) && $isItemWise;

		$dataTable = ListTableFactory::getInstance('order_items_config');
		$dataTable->setManifestPath('components/com_sellacious/models/manifests/orderitems-config-listviewtable.xml');

		$defaultColumns = $dataTable->getDefaultValues();
		$viewConfig     = $this->helper->order->getViewConfig();
		$cols           = $viewConfig->get('order_item_form_columns', $defaultColumns) ?: $defaultColumns;

		$this->list_columns = $cols;

		parent::prepareDisplay();
	}

	/**
	 * Add the page title and toolbar
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function addToolbar()
	{
		$this->app->input->set('tmpl', 'component');
	}
}
