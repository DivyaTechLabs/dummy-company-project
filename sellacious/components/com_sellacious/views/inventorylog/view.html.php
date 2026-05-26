<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// no direct access
defined('_JEXEC') or die;

/**
 * View class for a list of Inventory log.
 *
 * @since  2.5.0
 */
class SellaciousViewInventorylog extends SellaciousViewList
{
	/** @var  string */
	protected $action_prefix = 'inventorylog';

	/** @var  string */
	protected $view_item = 'inventorylog';

	/** @var  string */
	protected $view_list = 'inventorylog';

	/**
	 * @var   int
	 *
	 * @since 2.5.0
	 */
	protected $totalProducts;

	/**
	 * @var   int
	 *
	 * @since 2.5.0
	 */
	protected $totalVariants;

	/**
	 * @var   int
	 *
	 * @since 2.5.0
	 */
	protected $totalListings;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  mixed
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.0
	 */
	public function display($tpl = null)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('COUNT(*)')
			->from('#__sellacious_product_sellers');

		$this->totalListings = $db->setQuery($query)->loadResult();
		$this->totalProducts = $this->helper->product->count(array('list.select' => 'a.id'));
		$this->totalVariants = $this->helper->variant->count(array('list.select' => 'a.id'));

		return parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  2.5.0
	 */
	protected function addToolbar()
	{
		$this->setPageTitle();

		if (count($this->items))
		{
			JToolBarHelper::custom($this->view_list . '.export', 'export', 'export', 'COM_SELLACIOUS_INVENTORYLOG_EXPORT', false);
		}
	}
}
