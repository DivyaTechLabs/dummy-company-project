<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Search\Adapter;

defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Factory;
use JRoute;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Search\SearchHelper;
use Sellacious\Search\SearchIndex;
use SellaciousHelper;
use stdClass;

/**
 * Adapter class for products search
 *
 * NOTE: The products search index is not stored in the index database,
 * instead cache database is used to facilitate join
 *
 * @since   1.7.0
 */
class ProductsSearchAdapter extends AbstractSearchAdapter
{
	/**
	 * Find the records matching the given keywords
	 *
	 * @param   bool  $exact
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function search($exact = false)
	{
		$this->clearStat();

		$this->execute();
	}

	/**
	 * Prepare the search result objects for the matched records
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public function load()
	{
		$results = array();
		$helper  = SellaciousHelper::getInstance();

		foreach ($this->items as $p)
		{
			$dPrice = '';

			if (in_array($p->pricing_type, array('flat', 'basic', 'dynamic')))
			{
				$dPrice = $helper->currency->display($p->sales_price, $p->seller_currency, '');
			}

			$categories = json_decode($p->category_ext, true);

			// Exclude ROOT category
			unset($categories[1]);

			$language = Factory::getLanguage()->getTag();

			// Translate categories
			if ($categories)
			{
				foreach ($categories as $id => &$category)
				{
					$helper->translation->translateValue($id, 'sellacious_categories', 'title', $category, $language);
				}
			}

			$variantTitle = $p->variant_id ? '-' . $p->variant_title : '';

			$item = new stdClass;

			$item->type       = 'products';
			$item->value      = $p->product_title . $variantTitle;
			$item->sku        = $p->variant_id > 0 ? $p->variant_sku : $p->local_sku;
			$item->mfr        = $p->manufacturer_name;
			$item->price      = $dPrice;
			$item->code       = $p->code;
			$item->image      = $helper->product->getImage($p->product_id);
			$item->link       = JRoute::_('index.php?option=com_sellacious&view=product&p=' . $item->code, false);
			$item->categories = array_values($categories);

			$results[] = $item;
		}

		return $results;
	}

	/**
	 * Execute the search query to set the matching records list and total count
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	protected function execute()
	{
		$catId  = (int) $this->filters->get('category');
		$catIdP = (int) $this->filters->get('parent_category');
		$sid    = (int) $this->filters->get('seller');
		$tag    = Factory::getLanguage()->getTag();
		$helper = SellaciousHelper::getInstance();

		$loader = new ProductsCacheReader;

		$loader->addFilter(new FilterElement('in', 'language', array($tag, '*', '')));
		$loader->addFilter(new FilterElement('>', 'is_visible', 0));

		// Category filter
		if ($catId > 1)
		{
			try
			{
				$tmp = new ProductsCacheReader;

				$tmp->setFrom('products_' . $catId);
				$tmp->getItem();

				$loader->setFrom('products_' . $catId);
			}
			catch (Exception $e)
			{
				$loader->fallacy();
			}
		}

		// Parent category filter
		// @2021-12-16@izharaazmi@ Why is this even needed? Commenting for now, restore with fixes if needed.
		if ($catIdP)
		{
			//	$loader->addFilter(new FilterElement('set_contains', 'category_id_ext', $catIdP));
		}

		// Hide products with no categories
		$loader->addFilter(new FilterElement('!=', 'category_id', '[]'));

		// Seller filter
		if ($sid)
		{
			$loader->addFilter(new FilterElement('=', 'seller_uid', $sid));
		}

		// Keyword filter
		$words = SearchIndex::split($this->keyword);

		if (count($words))
		{
			SearchHelper::addSearchFilter($loader, $words);
		}

		// Do query
		$this->total = $loader->getTotal();
		$this->items = $loader->getItems($this->start, $this->limit);
		$this->items = $helper->product->getFilteredSearchResults($this->items);
	}
}
