<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Products;

use Exception;
use JDatabaseDriver;
use JDatabaseQuery;
use JFactory;
use Sellacious\Config\ConfigHelper;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Indexer\ExpirableUrlIndexerInterface;
use Sellacious\SEO\Indexing\UrlIndexHelper;
use SellaciousHelper;

/**
 * Class to handle the Category URL and add them to index
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
class ProductsUrlIndexer extends AbstractUrlIndexer implements ExpirableUrlIndexerInterface
{
	/**
	 * The database driver instance
	 *
	 * @var   JDatabaseDriver
	 *
	 * @since   2.4.4
	 */
	protected $dbo;

	/**
	 * Constructor
	 *
	 * @param   string  $key
	 *
	 * @since   2.4.4
	 */
	public function __construct($key)
	{
		$this->dbo = JFactory::getDbo();

		parent::__construct($key, 'category');
	}

	/**
	 * Method to build the url index for all products list pages
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function index()
	{
		$query    = $this->getQuery();
		$iterator = $this->dbo->setQuery($query)->getIterator();

		foreach ($iterator as $category)
		{
			$indexUrl = new ProductsIndexUrl($this, $category->id);

			$indexUrl->bind($category);

			$this->builder->addUrl($indexUrl);
		}

		$this->builder->flush();
	}

	/**
	 * Method to reindex products list pages for specific categories
	 *
	 * @param   int[]  $pks  An array of category ids
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function reindex($pks)
	{
		$now     = JFactory::getDate()->toSql();
		$expired = [];

		foreach ($pks as $catId)
		{
			$query    = $this->getQuery()->where('a.id = ' . $catId);
			$record   = $this->dbo->setQuery($query)->loadObject();
			$indexUrl = new ProductsIndexUrl($this, $catId);

			if ($record)
			{
				$indexUrl->bind($record);

				$indexUrl->setUpdatedAt($now);

				$this->builder->addUrl($indexUrl);
			}
			else
			{
				$expired[] = $indexUrl->getKey();
			}
		}

		$this->builder->flush();

		if (count($expired))
		{
			$this->builder->setExpired($this->getKey(), $expired);
		}
	}

	/**
	 * Method to expire the url when the record is deleted
	 *
	 * @param   int[]  $pks  An array of category ids
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function expire($pks)
	{
		$keys = [];

		// Manually creating 'key' here to avoid unnecessary IndexUrl instantiation
		foreach ($pks as $cId)
		{
			$keys[] = 'id:' . $cId;
		}

		$this->builder->setExpired($this->getKey(), $keys);
	}

	/**
	 * Method to change the updated date of urls when any associated record of different context is changed
	 *
	 * @param   string  $event    The update event type
	 * @param   string  $context  The associated record
	 * @param   array   $pks      The list of primary keys
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function onUpdate($event, $context, $pks)
	{
		$helper = SellaciousHelper::getInstance();

		if ($context === 'com_sellacious.category')
		{
			if (in_array($event, ['save', 'publish', 'unpublish']))
			{
				$this->reindex($pks);
			}
			elseif ($event === 'delete')
			{
				$this->expire($pks);
			}
		}
		elseif ($context === 'com_sellacious.product')
		{
			$this->reindex($helper->product->getCategories($pks, true));
		}
		elseif ($context === 'com_sellacious.manufacturer')
		{
			$keys = [];

			foreach ($pks as $mfrId)
			{
				$categories = $helper->manufacturer->getVisibleMfrCategories($mfrId);

				// Manually creating 'key' here to avoid unnecessary IndexUrl instantiation
				foreach ($categories as $category)
				{
					$keys[] = 'id:' . $category->id;
				}
			}

			$this->builder->setUpdate($this->getKey(), $keys);
		}
		elseif ($context === 'com_menus.item')
		{
			$app   = JFactory::getApplication();
			$menu  = $app->getMenu('site');
			$items = $menu->getItems('id', $pks);

			foreach ($items as $item)
			{
				if ($item->component === 'com_sellacious' && $item->query['view'] === 'products' && !(isset($item->query['layout']) && $item->query['layout'] === 'search'))
				{
					$urlIndexHelper = UrlIndexHelper::getInstance();

					$urlIndexHelper->addIndexer($this->getKey());

					break;
				}
			}
		}
	}

	/**
	 * Method to get the database query
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.4.4
	 */
	protected function getQuery()
	{
		$query  = $this->dbo->getQuery(true);
		$config = ConfigHelper::getInstance('com_sellacious');

		$query->select('a.*')
			->from($this->dbo->qn('#__sellacious_categories', 'a'));

		if ($config->get('hide_empty_categories', 0))
		{
			$query->where('a.item_count > 0');
		}

		$query->where('a.type LIKE ' . $this->dbo->q('product/%', false));

		$query->group(['a.id, a.lft, a.rgt, a.parent_id, a.title']);

		$allowed = $config->get('allowed_product_type');

		if ($allowed == 'electronic' || $allowed == 'physical')
		{
			$query->where('a.type = ' . $this->dbo->q('product/' . $allowed));
		}
		else
		{
			$query->where('a.type LIKE ' . $this->dbo->q('product/%', false));
		}

		return $query;
	}
}
