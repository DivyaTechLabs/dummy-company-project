<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Seller;

defined('_JEXEC') or die;

use Exception;
use JDatabaseDriver;
use JDatabaseQuery;
use Joomla\CMS\Factory;
use JText;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Indexer\ExpirableUrlIndexerInterface;
use Sellacious\SEO\Indexing\UrlIndexHelper;

/**
 * Class to handle the Seller URL and add them to index
 *
 * @package  Sellacious
 *
 * @since    2.6.0
 */
class SellerUrlIndexer extends AbstractUrlIndexer implements ExpirableUrlIndexerInterface
{
	/**
	 * The database driver instance
	 *
	 * @var   JDatabaseDriver
	 *
	 * @since   2.6.0
	 */
	protected $dbo;

	/**
	 * Constructor
	 *
	 * @param   string  $key
	 *
	 * @since   2.6.0
	 */
	public function __construct($key)
	{
		$this->dbo = Factory::getDbo();

		parent::__construct($key, 'seller');
	}

	/**
	 * Method to return the label
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	public function getLabel()
	{
		return JText::_('COM_DISTYMAN_SEO_INDEXER_LABEL_SELLER');
	}

	/**
	 * Method to build the url index
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.0
	 */
	public function index()
	{
		$query = $this->getQuery();

		$iterator = $this->dbo->setQuery($query)->getIterator();

		foreach ($iterator as $seller)
		{
			$indexUrl = new SellerIndexUrl($this, $seller->user_id);

			$indexUrl->bind($seller);

			$this->builder->addUrl($indexUrl);
		}

		$this->builder->flush();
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
	 * @since   2.6.0
	 */
	public function onUpdate($event, $context, $pks)
	{
		if ($context === 'com_sellacious.user')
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
			$query = $this->dbo->getQuery(true);

			$query->select('DISTINCT seller_uid')
				->from($this->dbo->qn('#__sellacious_product_sellers'))
				->where(sprintf('product_id IN (%s)', implode(',', $pks)));

			$this->dbo->setQuery($query);

			$sellers = $this->dbo->loadColumn();

			$this->reindex($sellers);
		}
		elseif ($context === 'com_sellacious.category')
		{
			$query = $this->dbo->getQuery(true);

			$query->select('DISTINCT a.seller_uid ')
				->from($this->dbo->qn('#__sellacious_product_sellers', 'a'))
				->join('inner', $this->dbo->qn('#__sellacious_product_categories', 'pc') . ' ON pc.product_id = a.product_id')
				->where(sprintf('pc.category_id IN (%s)', implode(',', $pks)));

			$this->dbo->setQuery($query);

			$sellerIds = $this->dbo->loadColumn();

			$keys = $this->getKeys($sellerIds);

			$this->builder->setUpdate($this->getKey(), $keys);
		}
		elseif ($context === 'com_menus.item')
		{
			$app   = Factory::getApplication();
			$menu  = $app->getMenu('site');
			$items = $menu->getItems('id', $pks);

			foreach ($items as $item)
			{
				if ($item->component === 'com_sellacious' && $item->query['view'] === 'store')
				{
					$urlIndexHelper = UrlIndexHelper::getInstance();

					$urlIndexHelper->addIndexer($this->getKey());

					break;
				}
			}
		}
	}

	/**
	 * Method to expire the url when the record is deleted
	 *
	 * @param   array  $pks  The list of primary keys
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.0
	 */
	public function expire($pks)
	{
		$keys = $this->getKeys($pks);

		$this->builder->setExpired($this->getKey(), $keys);
	}

	/**
	 * Method to reindex specific items with new last modified date
	 *
	 * @param   int[]  $pks  The primary keys of items
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.0
	 */
	public function reindex($pks)
	{
		$expired = [];
		$now     = Factory::getDate()->toSql();

		foreach ($pks as $sellerId)
		{
			$query = $this->getQuery();

			$query->where('a.user_id = ' . $sellerId);

			$record = $this->dbo->setQuery($query)->loadObject();

			$indexUrl = new SellerIndexUrl($this, $sellerId);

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
	 * Method to get the keys for specific records
	 *
	 * @param   array  $pks  The list of primary keys
	 *
	 * @return  array
	 *
	 * @since   2.6.0
	 */
	protected function getKeys(array $pks): array
	{
		$keys = [];

		foreach ($pks as $sellerId)
		{
			// Manually creating 'key' here to avoid unnecessary IndexUrl instantiation
			$keys[] = 'id:' . $sellerId;
		}

		return $keys;
	}

	/**
	 * Method to get the database query
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.6.0
	 */
	protected function getQuery()
	{
		return $this->dbo->getQuery(true)
			->select('a.*')
			->from($this->dbo->qn('#__sellacious_sellers', 'a'))
			->where('a.category_id > 0 AND a.state = 1');
	}
}
