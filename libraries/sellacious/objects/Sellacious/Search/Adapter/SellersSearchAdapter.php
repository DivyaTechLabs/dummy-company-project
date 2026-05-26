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
use JFactory;
use JRoute;
use Sellacious\Media\Image\ImageHelper;
use SellaciousHelper;
use stdClass;

/**
 * Adapter class for product sellers search
 *
 * @since   1.7.0
 */
class SellersSearchAdapter extends AbstractSearchAdapter
{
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
		if (!$this->items)
		{
			return array();
		}

		$results  = array();
		$catid    = $this->filters->get('parent_category');

		foreach ($this->items as $seller)
		{
			try
			{
				$link  = 'index.php?option=com_sellacious&view=store&id=' . $seller->user_id;
				$plink = 'index.php?option=com_sellacious&view=products&shop_uid=' . $seller->user_id;

				if ($catid)
				{
					$link  .= '&category_id=' . $catid;
					$plink .= '&category_id=' . $catid;
				}

				$item  = new stdClass;
				$image = ImageHelper::getImage('sellers', $seller->id, 'logo') ?: ImageHelper::getBlank('sellers', 'logo');

				$item->type  = 'sellers';
				$item->uid   = $seller->user_id;
				$item->image = $image->getUrl();
				$item->q     = $this->filters->get('q');
				$item->value = !empty($seller->store_name) ? $seller->store_name : $seller->title;
				$item->link  = JRoute::_($link, false);
				$item->plink = JRoute::_($plink, false);

				$results[] = $item;
			}
			catch (Exception $e)
			{
			}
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
		if (!$this->pks)
		{
			return;
		}

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id, a.user_id, a.title, a.store_name')
			->from($db->qn('#__sellacious_sellers', 'a'))
			->where('a.user_id IN (' . implode(', ', $this->pks) . ')');

		$query->select('FIELD(a.user_id, ' . implode(', ', $this->pks) . ') AS priority');

		$catid = $this->filters->get('parent_category');

		if ($catid)
		{
			$helper = SellaciousHelper::getInstance();
			$cats   = $helper->category->getChildren($catid, true);

			if (!$cats)
			{
				return;
			}

			$query->join('inner', $db->qn('#__sellacious_product_sellers', 'p') . ' ON p.seller_uid = a.user_id AND p.state = 1');
			$query->join('inner', $db->qn('#__sellacious_product_categories', 'c') . ' ON c.product_id = p.product_id');
			$query->where('c.category_id IN (' . implode(',', $cats) . ')');
		}

		$query->order('priority = 0');
		$query->order('priority');

		$items = $db->setQuery($query, $this->start, $this->limit)->loadObjectList();

		$this->items = $items;
	}
}
