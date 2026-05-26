<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Manufacturer;

use Exception;
use JDatabaseDriver;
use JDatabaseQuery;
use JFactory;
use Sellacious\Config\ConfigHelper;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Indexer\ExpirableUrlIndexerInterface;
use Sellacious\SEO\Indexing\UrlIndexHelper;

/**
 * Class to handle the Manufacturer URL and add them to index
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
class ManufacturerUrlIndexer extends AbstractUrlIndexer implements ExpirableUrlIndexerInterface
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

		parent::__construct($key, 'manufacturer');
	}

	/**
	 * Method to build the url index
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function index()
	{
		$query = $this->getQuery();

		$iterator = $this->dbo->setQuery($query)->getIterator();

		foreach ($iterator as $manufacturer)
		{
			$indexUrl = new ManufacturerIndexUrl($this, $manufacturer->user_id);

			$indexUrl->bind($manufacturer);

			$this->builder->addUrl($indexUrl);
		}

		$this->builder->flush();
	}

	/**
	 * Method to reindex specific items
	 *
	 * @param   int[]  $pks  The primary keys of items
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function reindex($pks)
	{
		$expired = [];
		$now     = JFactory::getDate()->toSql();

		foreach ($pks as $mfrId)
		{
			$query = $this->getQuery();

			$query->where('a.user_id = ' . $mfrId);

			$record = $this->dbo->setQuery($query)->loadObject();

			$indexUrl = new ManufacturerIndexUrl($this, $mfrId);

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
	 * @param   array   $pks  The list of primary keys
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function expire($pks)
	{
		$keys = $this->getKeys($pks);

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

			$query->select('DISTINCT manufacturer_id')
				->from($this->dbo->qn('#__sellacious_products'))
				->where(sprintf('id IN (%s)', implode(',',  $pks)));

			$this->dbo->setQuery($query);

			$mfrs = $this->dbo->loadColumn();

			$this->reindex($mfrs);
		}
		elseif ($context === 'com_sellacious.category')
		{
			$query = $this->dbo->getQuery(true);

			$query->select('DISTINCT a.manufacturer_id')
				->from($this->dbo->qn('#__sellacious_products'  , 'a'))
				->join('inner', $this->dbo->qn('#__sellacious_product_categories', 'pc') . ' ON pc.product_id = a.id')
				->where(sprintf('pc.category_id IN (%s)', implode(',',  $pks)));

			$this->dbo->setQuery($query);

			$mfrIds = $this->dbo->loadColumn();

			$keys = $this->getKeys($mfrIds);

			$this->builder->setUpdate($this->getKey(), $keys);
		}
		elseif ($context === 'com_menus.item')
		{
			$app   = JFactory::getApplication();
			$menu  = $app->getMenu('site');
			$items = $menu->getItems('id', $pks);

			foreach ($items as $item)
			{
				if ($item->component === 'com_sellacious' && $item->query['view'] === 'manufacturer')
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
		$query = $this->dbo->getQuery(true);

		$query->select('a.*')
			->from($this->dbo->qn('#__sellacious_manufacturers', 'a'))
			->where('a.state = 1');

		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->get('hide_empty_mfrs', 1))
		{
			$query->leftJoin('#__sellacious_products as p ON p.manufacturer_id = a.user_id')
				->where('p.id IS NOT NULL')
				->group('a.id');
		}

		return $query;
	}

	/**
	 * Method to get the keys for specific records
	 *
	 * @param   array  $pks  The list of primary keys
	 *
	 * @return  array
	 *
	 * @since   2.4.4
	 */
	protected function getKeys(array $pks)
	{
		$keys = [];

		foreach ($pks as $mfrId)
		{
			// Manually creating 'key' here to avoid unnecessary IndexUrl instantiation
			$keys[] = 'id:' . $mfrId;
		}

		return $keys;
	}
}
