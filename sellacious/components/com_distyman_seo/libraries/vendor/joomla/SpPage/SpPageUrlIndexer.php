<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Joomla\Component\ComSpPageBuilder\SEO\Indexing\Pages\SpPage;

use Exception;
use JDatabaseDriver;
use JDatabaseQuery;
use JFactory;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Indexer\ExpirableUrlIndexerInterface;

/**
 * Class to handle the SP page builder Pages URL and add them to index
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
class SpPageUrlIndexer extends AbstractUrlIndexer implements ExpirableUrlIndexerInterface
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
		$query = $this->getQuery();

		$iterator = $this->dbo->setQuery($query)->getIterator();

		foreach ($iterator as $spPage)
		{
			$spPageUrl = new SpPageIndexUrl($this, $spPage->id);

			$spPageUrl->bind($spPage);

			$this->builder->addUrl($spPageUrl);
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

		foreach ($pks as $spPageId)
		{
			$query = $this->getQuery();

			$query->where('a.id = ' . $spPageId);

			$record = $this->dbo->setQuery($query)->loadObject();

			$indexUrl = new SpPageIndexUrl($this, $spPageId);

			$key = $indexUrl->getKey();

			if ($record)
			{
				$indexUrl->bind($record);
				$indexUrl->setUpdatedAt(JFactory::getDate()->toSql());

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
		if ($context === 'com_sppagebuilder.page')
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
		elseif ($context === 'com_menus.item')
		{
			$app   = JFactory::getApplication();
			$menu  = $app->getMenu('site');
			$ids   = [];
			$items = $menu->getItems('id', $pks);

			foreach ($items as $item)
			{
				if ($item->component === 'com_sppagebuilder' && $item->query['view'] === 'page')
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
	 * Method to get the database query for SP page builder Pages
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.4.4
	 */
	protected function getQuery()
	{
		$query = $this->dbo->getQuery(true);

		$query->select('a.*')
			->from($this->dbo->qn('#__sppagebuilder', 'a'));

		return $query;
	}
}
