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
use stdClass;

/**
 * Adapter class for product categories search
 *
 * @since   1.7.0
 */
class CategoriesSearchAdapter extends AbstractSearchAdapter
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
		$sid      = $this->filters->get('seller');

		foreach ($this->items as $category)
		{
			try
			{
				$link  = 'index.php?option=com_sellacious&view=products&category_id=' . $category->id;
				$plink = $link;

				if ($sid)
				{
					$link  .= '&store_id=' . $sid;
					$plink .= '&shop_uid=' . $sid;
				}

				$item  = new stdClass;
				$image = ImageHelper::getImage('categories', $category->id) ?: ImageHelper::getBlank('categories');

				$item->type        = 'categories';
				$item->category_id = $category->id;
				$item->image       = $image->getUrl();
				$item->q           = $this->filters->get('q');
				$item->value       = $category->title;
				$item->link        = JRoute::_($link, false);
				$item->plink       = JRoute::_($plink, false);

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

		$query->select('a.id, a.title')
			->select('FIELD(a.id, ' . implode(', ', $this->pks) . ') AS priority')
			->from('#__sellacious_categories a')
			->where('a.id IN (' . implode(', ', $this->pks) . ')')
			->where('a.parent_id > 0')
			->where('a.level > 0');

		$sid = $this->filters->get('seller');

		if ($sid)
		{
			$query->join('inner', $db->qn('#__sellacious_product_categories', 'c') . ' ON c.category_id = a.id');
			$query->join('inner', $db->qn('#__sellacious_product_sellers', 'p') . ' ON p.product_id = c.product_id AND p.state = 1');
			$query->where('p.seller_uid = ' . (int) $sid);
		}

		$query->order('priority = 0');
		$query->order('priority');

		$items = $db->setQuery($query, $this->start, $this->limit)->loadObjectList();

		$this->items = $items;
	}
}
