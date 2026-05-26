<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Joomla\Component\ComContent\SEO\Indexing\Pages\ArticleCategoryList;

use Exception;
use JDatabaseDriver;
use JDatabaseQuery;
use JFactory;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Indexer\ExpirableUrlIndexerInterface;
use stdClass;

/**
 * Class to handle the Article Category URL and add them to index
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
class ArticleCategoryListUrlIndexer extends AbstractUrlIndexer implements ExpirableUrlIndexerInterface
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
	 * Constructor method
	 *
	 * @param   string  $key
	 *
	 * @since   2.4.4
	 */
	public function __construct($key)
	{
		$this->dbo = JFactory::getDbo();

		parent::__construct($key, 'statics');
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
		$root = $this->getRootCategory();

		$indexUrl = new ArticleCategoryListIndexUrl($this, 0);

		$indexUrl->bind($root);

		$this->builder->addUrl($indexUrl);

		$query    = $this->getQuery();
		$iterator = $this->dbo->setQuery($query)->getIterator();

		foreach ($iterator as $category)
		{
			$indexUrl = new ArticleCategoryListIndexUrl($this, $category->id);

			$indexUrl->bind($category);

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

		$root     = $this->getRootCategory();
		$indexUrl = new ArticleCategoryListIndexUrl($this, 0);

		$indexUrl->bind($root);
		$indexUrl->setUpdatedAt($now);

		$this->builder->addUrl($indexUrl);

		foreach ($pks as $categoryId)
		{
			$query = $this->getQuery();
			$query->where('a.id = ' . $categoryId);
			$record = $this->dbo->setQuery($query)->loadObject();

			$indexUrl = new ArticleCategoryListIndexUrl($this, $categoryId);

			$key = $indexUrl->getKey();

			if ($record)
			{
				$indexUrl->bind($record);

				$indexUrl->setUpdatedAt($now);

				$this->builder->addUrl($indexUrl);
			}
			else
			{
				$expired[] = $key;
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
		$keys = [];

		foreach ($pks as $id)
		{
			$keys[] = 'id:' . $id;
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
		if ($context === 'com_content.category')
		{
			if (in_array($event, ['save', 'publish', 'unpublish']))
			{
				$query = $this->dbo->getQuery(true);

				$query->select('DISTINCT parent_id')
					->from($this->dbo->qn('#__categories', 'a'))
					->where(sprintf('id IN (%s)', implode(',',  $pks)));

				$catIds = $this->dbo->setQuery($query)->loadColumn();

				$pks = array_merge($pks, $catIds);

				$this->reindex($pks);
			}
			elseif ($event === 'delete')
			{
				$this->expire($pks);
			}
		}
		elseif ($context === 'com_content.article')
		{
			$query = $this->dbo->getQuery(true);

			$query->select('DISTINCT catid')
				->from($this->dbo->qn('#__content'))
				->where(sprintf('id IN (%s)', implode(',',  $pks)));

			$catIds = $this->dbo->setQuery($query)->loadColumn();

			// Always update the root category
			$catIds[] = 0;

			$keys = [];

			foreach ($catIds as $id)
			{
				$keys[] = 'id:' . $id;
			}

			$this->builder->setUpdate($this->getKey(), $keys);
		}
		elseif ($context === 'com_menus.item')
		{
			$app  = JFactory::getApplication();
			$menu = $app->getMenu('site');
			$ids  = [];

			$items = $menu->getItems('id', $pks);

			foreach ($items as $item)
			{
				if ($item->component === 'com_content' && $item->query['view'] === 'categories')
				{
					$ids[] = $item->query['id'];
				}
			}

			if (count($ids) > 0)
			{
				if ($event === 'delete' || $event === 'unpublish')
				{
					$menu->load();
				}

				$this->reindex($ids);
			}
		}
	}

	/**
	 * Method to get the database query for joomla article categories
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.4.4
	 */
	protected function getQuery()
	{
		$query = $this->dbo->getQuery(true);

		$query->select('a.*')
			->from($this->dbo->qn('#__categories', 'a'))
			->where('a.extension = ' . $this->dbo->q('com_content'));

		return $query;
	}

	/**
	 * Method to get the root category
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.4
	 */
	protected function getRootCategory()
	{
		$query = $this->dbo->getQuery(true);

		$query->select('a.*')
			->from($this->dbo->qn('#__categories', 'a'))
			->where('a.extension = ' . $this->dbo->q('system'))
			->where('a.level = 0');

		$result = $this->dbo->setQuery($query)->loadObject();

		return $result;
	}
}
