<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\SEO\Indexing;

use Exception;
use JDatabaseDriver;
use JDatabaseQuery;
use JFactory;
use RuntimeException;
use Sellacious\SEO\Indexing\Url\AbstractIndexUrl;
use Sellacious\SEO\SeoFactory;
use Sellacious\Utilities\Timer;
use stdClass;

/**
 * Class to handle the URL index in the database
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
class UrlIndexBuilder
{
	/**
	 * A UrlIndexBuilder instance
	 *
	 * @var    UrlIndexBuilder
	 *
	 * @since  2.4.4
	 */
	protected static $instance;

	/**
	 * List of insert values
	 *
	 * @var    AbstractIndexUrl[]
	 *
	 * @since  2.4.4
	 */
	protected $insertQueue = [];

	/**
	 * The number of URLs updated
	 *
	 * @var    integer
	 *
	 * @since  2.4.4
	 */
	protected $updatedCount = 0;

	/**
	 * The number of URLs inserted
	 *
	 * @var    integer
	 *
	 * @since  2.4.4
	 */
	protected $insertedCount = 0;

	/**
	 * The db object
	 *
	 * @var    JDatabaseDriver
	 *
	 * @since  2.4.4
	 */
	protected $db;

	/**
	 * The timer
	 *
	 * @var    Timer
	 *
	 * @since  2.4.4
	 */
	protected $timer;

	/**
	 * Constructor method
	 *
	 * @since   2.4.4
	 */
	private function __construct()
	{
		$this->db    = JFactory::getDbo();
		$this->timer = Timer::getInstance('url-index');
	}

	/**
	 * Method to get a UrlIndexBuilder instance
	 *
	 * @return  UrlIndexBuilder
	 *
	 * @since   2.4.4
	 */
	public static function getInstance()
	{
		if (!isset(self::$instance))
		{
			self::$instance = new UrlIndexBuilder;
		}

		return self::$instance;
	}

	/**
	 * Method to build the index
	 *
	 * @param   string[]  $indexers  The list of indexers for which we want to build
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function build($indexers = [])
	{
		if (count($indexers) === 0)
		{
			$indexers = SeoFactory::getIndexers();
			$indexers = array_keys($indexers);
		}

		foreach ($indexers as $indexer)
		{
			SeoFactory::getIndexer($indexer)->index();
		}
	}

	/**
	 * Method to add or update a URL in the index
	 *
	 * @param   AbstractIndexUrl  $url  The index url instance
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.4
	 */
	public function addUrl(AbstractIndexUrl $url)
	{
		$iKey = $url->getIndexer()->getKey();
		$uKey = $url->getKey();
		$key  = $url->getKey(true);
		$old  = static::get($iKey, $uKey);

		if (!$old)
		{
			$this->insertQueue[$key] = $url;
		}
		elseif ($old->sef_url === (string) $url->getSef() && $old->non_sef_url === (string) $url->getUri())
		{
			$itemsCount = $this->getItemsCount($url);

			$old->updated_at  = max($url->getUpdatedAt(), $old->updated_at);
			$old->noindex     = $url->isNoIndex();
			$old->state       = (int) $this->isActive($url);
			$old->paginated   = (int) is_int($itemsCount);
			$old->items_count = (int) $itemsCount;

			$this->db->updateObject('#__distyman_seo_urls', $old, ['id']);

			$this->updatedCount++;

			if ($this->updatedCount % 1000 === 0)
			{
				$this->writeLog();
			}
		}
		else
		{
			$old->expired    = 1;
			$old->expired_at = $url->getUpdatedAt();

			$this->db->updateObject('#__distyman_seo_urls', $old, ['id']);

			$this->insertQueue[$key] = $url;
		}

		if (count($this->insertQueue) >= 1000)
		{
			$this->flush();
		}
	}

	/**
	 * Method to get the url record
	 *
	 * @param   string  $iKey  The indexer unique key
	 * @param   string  $uKey  The url unique key
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.4
	 */
	public function get($iKey, $uKey)
	{
		$query = $this->db->getQuery(true);

		$query->select('a.id, a.sef_url, a.non_sef_url, a.updated_at')
			->from($this->db->qn('#__distyman_seo_urls', 'a'))
			->where('a.context = ' . $this->db->q($iKey))
			->where('a.unique_key = ' . $this->db->q($uKey))
			->where('a.expired = 0');

		return $this->db->setQuery($query)->loadObject();
	}

	/**
	 * Method to change the last updated date for one or more indexed urls
	 *
	 * @param   string    $iKey       The indexer key
	 * @param   string[]  $uKeys      The list of url keys
	 * @param   string    $matchType  Type of match for the unique keys. Possible values are exact, start, end, contains
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.4
	 */
	public function setUpdate($iKey, array $uKeys = [], $matchType = 'exact')
	{
		$now   = JFactory::getDate()->toSql();
		$query = $this->db->getQuery(true);

		$query->update($this->db->qn('#__distyman_seo_urls'))
			->set('updated_at = ' . $this->db->q($now))
			->where('context = ' . $this->db->q($iKey));

		if ($uKeys)
		{
			$query = $this->setUniqueKeyFilter($uKeys, $query, $matchType);
		}

		$this->db->setQuery($query)->execute();
	}

	/**
	 * Method to set the expiration state and date for one or more indexed urls
	 *
	 * @param   string    $iKey       The indexer key
	 * @param   string[]  $uKeys      The list of url keys
	 * @param   string    $matchType  Type of match for the unique keys. Possible values are exact, start, end, contains
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.4
	 */
	public function setExpired($iKey, array $uKeys = [], $matchType = 'exact')
	{
		$now   = JFactory::getDate()->toSql();
		$query = $this->db->getQuery(true);

		$query->update($this->db->qn('#__distyman_seo_urls'))
			->set('expired = 1')
			->set('expired_at = ' . $this->db->q($now))
			->where('context = ' . $this->db->q($iKey));

		if ($uKeys)
		{
			$query = $this->setUniqueKeyFilter($uKeys, $query, $matchType);
		}

		$this->db->setQuery($query)->execute();
	}

	/**
	 * Method to update the sitemap_id for a list of URLs
	 *
	 * @param   int[]  $urlIds     The list of URL ids
	 * @param   int    $sitemapId  The sitemap id
	 *
	 * @return  void
	 *
	 * @since   2.4.6
	 */
	public function setSitemap($urlIds, $sitemapId)
	{
		$query = $this->db->getQuery(true);

		$query->update($this->db->qn('#__distyman_seo_urls'))
			->set('sitemap_id = ' . $sitemapId)
			->where('id IN (' . implode(', ', $urlIds) . ')');

		$this->db->setQuery($query)->execute();
	}

	/**
	 * Method to flush the current data
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.4
	 */
	public function flush()
	{
		if (count($this->insertQueue) === 0)
		{
			return;
		}

		$query = $this->db->getQuery(true);

		$query->insert('#__distyman_seo_urls')
			->columns([
				'context',
				'unique_key',
				'non_sef_url',
				'sef_url',
				'noindex',
				'paginated',
				'items_count',
				'state',
				'created_at',
				'updated_at'
			]);

		$now = JFactory::getDate()->toSql();

		foreach ($this->insertQueue as $url)
		{
			$itemsCount = $this->getItemsCount($url);

			$values = [
				$url->getIndexer()->getKey(),
				$url->getKey(),
				(string) $url->getUri(),
				(string) $url->getSef(),
				$url->isNoIndex(),
				(int) is_int($itemsCount),
				(int) $itemsCount,
				(int) $this->isActive($url),
				$now,
				// As of now we have dates 0000-00-00 00:00:00 stored in db which can return from independent index url objects,
				// so we are suppressing it till fixes modified to contain valid dates
				$url->getUpdatedAt() && $url->getUpdatedAt() !== '0000-00-00 00:00:00' ? $url->getUpdatedAt() : $now
			];

			$query->values(implode(', ', $this->db->q($values)));
		}

		$this->db->setQuery($query)->execute();

		$this->insertedCount += count($this->insertQueue);

		$this->timer->enqueueMessage('Inserted ' . $this->insertedCount . ' URLs');

		$this->insertQueue = [];
	}

	/**
	 * Method to get total items count if the url supports pagination parameter
	 * NOTE: Fix in PHP8, use trait usage check
	 *
	 * @param   AbstractIndexUrl  $url  The url
	 *
	 * @return  int|null
	 *
	 * @see     ListUrlTrait
	 *
	 * @since   2.4.4
	 */
	public function getItemsCount(AbstractIndexUrl $url)
	{
		return method_exists($url, 'getTotal') ? $url->getTotal() : null;
	}

	/**
	 * Method to get url linked record state, only available for ItemUrlTrait
	 * NOTE: Fix in PHP8, use trait usage check
	 *
	 * @param   AbstractIndexUrl  $url  The url
	 *
	 * @return  bool
	 *
	 * @see     ItemUrlTrait
	 *
	 * @since   2.4.4
	 */
	public function isActive(AbstractIndexUrl $url)
	{
		return method_exists($url, 'isActive') ? $url->isActive() : true;
	}

	/**
	 * Method to set the unique key where clause to a query
	 *
	 * @param   array           $uKeys      The list of url keys
	 * @param   JDatabaseQuery  $query      The db query
	 * @param   string          $matchType  Type of match for the unique keys. Possible values are exact, start, end, contains
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.4.4
	 */
	protected function setUniqueKeyFilter(array $uKeys, JDatabaseQuery $query, $matchType)
	{
		if ($matchType === 'exact')
		{
			$query->where('unique_key IN (' . implode(', ', $this->db->q($uKeys)) . ')');
		}
		else
		{
			$conditions = [];

			foreach ($uKeys as $uKey)
			{
				if ($matchType === 'start')
				{
					$uKey = $uKey . '%';
				}
				elseif ($matchType === 'end')
				{
					$uKey = '%' . $uKey;
				}
				elseif ($matchType === 'contains')
				{
					$uKey = '%' . $uKey . '%';
				}

				$conditions[] = 'unique_key LIKE ' . $this->db->q($uKey, false);
			}

			$query->where($conditions, 'OR');
		}

		return $query;
	}

	/**
	 * Method to write to the log
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function writeLog()
	{
		$this->timer->enqueueMessage('Updated ' . $this->updatedCount . ' URLs');
	}
}
