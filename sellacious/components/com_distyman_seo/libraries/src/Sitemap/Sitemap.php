<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Sitemap;

use Exception;
use JDatabaseQuery;
use JFactory;
use JUri;
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\EventHelper;
use Sellacious\SEO\SeoFactory;
use stdClass;

/**
 * Class to build the sitemap of a context
 *
 * @package  Sellacious
 *
 * @since    2.4.5
 */
class Sitemap
{
	/**
	 * The change frequency
	 *
	 * @var    string
	 *
	 * @since  2.4.5
	 */
	protected $frequency;

	/**
	 * The priority
	 *
	 * @var    string
	 *
	 * @since  2.4.5
	 */
	protected $priority;

	/**
	 * The priority for page 2 and beyond
	 *
	 * @var    string
	 *
	 * @since  2.4.5
	 */
	protected $priorityPage2;

	/**
	 * The context name
	 *
	 * @var    string
	 *
	 * @since  2.4.5
	 */
	protected $name;

	/**
	 * The sitemap filename
	 *
	 * @var    string
	 *
	 * @since  2.4.5
	 */
	protected $filename;

	/**
	 * Whether to only use canonical urls
	 *
	 * @var    boolean
	 *
	 * @since  2.4.5
	 */
	protected $canonicalOnly;

	/**
	 * The list of urls or url prefixes to be excluded from the sitemap
	 *
	 * @var    false|string[]
	 *
	 * @since  2.4.5
	 */
	protected $excludeUrls;

	/**
	 * The taxonomy of the indexer
	 *
	 * @var    string
	 *
	 * @since  2.4.5
	 */
	protected $taxonomy;

	/**
	 * Constructor method
	 *
	 * @param   string  $name      The context name
	 *
	 * @since   2.4.5
	 */
	public function __construct($name)
	{
		$this->name = $name;

		$indexer = SeoFactory::getIndexer($name);
		$config  = ConfigHelper::getInstance('com_distyman_seo');

		$this->taxonomy      = $indexer->getTaxonomy();
		$configPrefix        = $this->taxonomy . '.sitemaps.';
		$this->filename      = $indexer->getFilename();
		$this->frequency     = $config->get($configPrefix . 'change_frequency');
		$this->priority      = $config->get($configPrefix . 'priority');
		$this->priorityPage2 = $config->get($configPrefix . 'priority_page_2', $this->priority);
		$this->canonicalOnly = $config->get($configPrefix . 'url_in_sitemap', 'canonical') === 'canonical';

		$excludeUrls       = $config->get('exclude_urls', '');
		$this->excludeUrls = preg_split('/(\n|\r|\n\r|\r\n)/', $excludeUrls);
	}

	/**
	 * Method to generate the sitemap
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public function generate()
	{
		$db         = JFactory::getDbo();
		$countQuery = $this->getQuery()->clear('select')->select('COUNT(*)');

		$iterated  = 0;
		$batchSize = 100000;
		$total     = $db->setQuery($countQuery)->loadResult();

		// We need to batch read to avoid database cursor's buffer limits
		while($iterated < $total)
		{
			$query = $this->getQuery();

			$iterator = $db->setQuery($query, $iterated, $batchSize)->getIterator();

			foreach ($iterator as $record)
			{
			    $this->addUrl($record);
			}

			$iterated += $batchSize;
		}
	}

	/**
	 * Method to get the database query
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.4.5
	 */
	protected function getQuery()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id, a.context, a.unique_key, a.sef_url, a.updated_at, a.paginated, a.items_count, a.created_at')
			->from($db->qn('#__distyman_seo_urls', 'a'))
			->where('a.context = ' . $db->q($this->name))
			->where('a.noindex = 0')
			->where('a.expired = 0')
			->where('a.state = 1');

		return $query;
	}

	/**
	 * Method to add url to the sitemap
	 *
	 * @param   stdClass  $record  The url index record
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.5
	 */
	public function addUrl($record)
	{
		$url = trim(JUri::root(), '/') . '/' . trim($record->sef_url, '/');

		if ($this->isExcluded($url))
		{
			return;
		}

		$pageLimit = 0;

		$event     = EventHelper::trigger('onBeforeBuildSitemapUrl', ['context' => 'com_distyman_seo', 'url' => $record, 'pageLimit' => &$pageLimit]);
		$pageLimit = $event->getArgument('pageLimit');

		$builder = SitemapBuilder::getInstance();

		if ($record->sef_url === $builder->getHomeUrl())
		{
			$config   = ConfigHelper::getInstance('com_distyman_seo');

			$frequency  = $config->get('homepage.sitemaps.change_frequency');
			$priority   = $config->getString('homepage.sitemaps.priority');
			$filename   = $config->getString('homepage.sitemaps.filename', 'sitemaps_homepage');
			$sitemapUrl = new SitemapUrl($url, $record, $frequency, $priority, 'homepage');

			$builder->appendUrl($sitemapUrl, $filename);
		}
		else
		{
			$sitemapUrl = new SitemapUrl($url, $record, $this->frequency, $this->priority, $this->taxonomy);

			$builder->appendUrl($sitemapUrl, $this->filename);
		}

		if ($record->paginated == 1)
		{
			$pages = $pageLimit > 0 ? ceil($record->items_count / $pageLimit) : 1;

			for ($page = 1; $page <= $pages; $page++)
			{
				// If only canonical URLs are allowed then ?page=1 will be skipped
				if ($page === 1 && $this->canonicalOnly)
				{
					continue;
				}

				$pageUrl = $url . '?page=' . $page;

				if (!$this->isExcluded($pageUrl))
				{
					$priority   = $page === 1 ? $this->priority : $this->priorityPage2;
					$sitemapUrl = new SitemapUrl($pageUrl, $record, $this->frequency, $priority, $this->taxonomy);

					$builder->appendUrl($sitemapUrl, $this->filename);
				}
			}
		}
	}

	/**
	 * Method to check if the url is excluded in the config
	 *
	 * @param   string  $url  The url to be checked
	 *
	 * @return  boolean
	 *
	 * @since   2.4.5
	 */
	public function isExcluded($url)
	{
		foreach ($this->excludeUrls as $excludedUrl)
		{
			// URLs ending with asterisk * will be treated as a prefix rule
			if (substr($excludedUrl, -1) === '*')
			{
				$urlPrefix = substr($excludedUrl, 0, -1);

				if (strpos($url, $urlPrefix) === 0)
				{
					return true;
				}
			}
			elseif ($excludedUrl === $url)
			{
				return true;
			}
		}

		return false;
	}
}
