<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/**
 * View class for a list of product variants.
 */
class SellaciousViewVariants extends SellaciousViewList
{
	/**
	 * @var  array
	 *
	 * @since   1.7.0
	 */
	protected $headings_display;

	/**
	 * Display the view
	 *
	 * @param   string $tpl
	 *
	 * @return  mixed
	 */
	public function display($tpl = null)
	{
		$this->headings_display = array();

		if (empty($this->state))
		{
			$this->state = $this->get('State');
		}

		if (empty($this->items))
		{
			$this->items = $this->get('Items');

			foreach ($this->items as $item)
			{
				$config     = ConfigHelper::getInstance('com_sellacious');
				$editFields = $config->get('product_fields');
				$editFields = new Registry($editFields);
				$editCols   = $editFields->extract($item->type) ?: new Registry;

				if ($editCols->get('over_stock'))
				{
					$this->headings_display['over_stock'][] = $item->id;
				}
			}
		}

		$this->pagination    = false;
		$this->filterForm    = false;
		$this->activeFilters = false;

		return parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  1.6
	 */
	public function addToolbar()
	{
		$canDo = AccessHelper::getAllowed('com_sellacious');

		if (!$this->helper->access->isSubscribed())
		{
			$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_PREMIUM_FEATURE_NOTICE_INVENTORY_MANAGER'), 'premium');
		}
		elseif ($canDo->some(array('listing.edit', 'listing.edit.product.own', 'listing.edit.own')))
		{
			JToolBarHelper::apply('variants.apply');
			JToolBarHelper::save('variants.save');
		}

		JToolBarHelper::cancel('variants.cancel');
	}
}
