<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Indexing\Url;

use Exception;
use JFactory;
use Joomla\CMS\Application\CMSApplication;
use JRouter;
use JUri;
use Sellacious\Config\Config;
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\EventHelper;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;

/**
 * Abstract class for an url entity
 * Build an object with sef and non-sef links and last modified and no-index values for a page
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
abstract class AbstractIndexUrl
{
	/**
	 * The application instance
	 *
	 * @var    CMSApplication
	 *
	 * @since   2.4.4
	 */
	protected $app;

	/**
	 * The seo component config instance
	 *
	 * @var    Config
	 *
	 * @since   2.4.4
	 */
	protected $config;

	/**
	 * The parent indexer instance
	 *
	 * @var   AbstractUrlIndexer
	 *
	 * @since   2.4.4
	 */
	protected $indexer;

	/**
	 * The original uri
	 *
	 * @var    JUri
	 *
	 * @since   2.4.4
	 */
	protected $uri;

	/**
	 * The unique key
	 *
	 * @var    string
	 *
	 * @since   2.4.4
	 */
	protected $key;

	/**
	 * The sef uri
	 *
	 * @var    JUri
	 *
	 * @since   2.4.4
	 */
	protected $sef;

	/**
	 * The last modified date
	 *
	 * @var    string
	 *
	 * @since   2.4.4
	 */
	protected $updatedAt;

	/**
	 * Constructor
	 *
	 * @param   AbstractUrlIndexer  $indexer
	 * @param   JUri                $uri
	 * @param   string              $key
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function __construct(AbstractUrlIndexer $indexer, JUri $uri, $key)
	{
		$this->app     = JFactory::getApplication();
		$this->config  = ConfigHelper::getInstance('com_distyman_seo');
		$this->indexer = $indexer;
		$this->uri     = $uri;
		$this->key     = $key;

		EventHelper::trigger('onBeforeBuildUrlIndex', ['context' => 'com_distyman_seo', 'url' => $this]);
	}

	/**
	 * Method to get the parent indexer
	 *
	 * @return  AbstractUrlIndexer
	 *
	 * @since   2.4.4
	 */
	public function getIndexer()
	{
		return $this->indexer;
	}

	/**
	 * Method to get the key
	 *
	 * @param   bool  $absolute  Whether to include the indexer key
	 *
	 * @return  string
	 *
	 * @since   2.4.4
	 */
	public function getKey($absolute = false)
	{
		return $absolute ? sprintf('%s.%s', $this->getIndexer()->getKey(), $this->key) : $this->key;
	}

	/**
	 * Method to get the url
	 *
	 * @return  JUri
	 *
	 * @since   2.4.4
	 */
	public function getUri()
	{
		return $this->uri;
	}

	/**
	 * Method to get the sef uri object instance
	 * Uses site root relative path only and not root domain relative path
	 *
	 * @return  JUri
	 *
	 * @since   2.4.4
	 */
	public function getSef()
	{
		if (!$this->sef)
		{
			$sef = JRouter::getInstance('site')->build((string) $this->uri);

			// Remove sub-path under main domain to always represent site root relative paths
			// The path "/dev/staging/index.php/menu-alias" would be
			// converted to "/index.php/menu-alias"
			$sef->setPath(str_ireplace(JUri::root(true), '', $sef->getPath()));

			$this->sef = $sef;
		}

		return $this->sef;
	}

	/**
	 * Method to check if the url is nofollow/noindex
	 *
	 * Urls having a query parameter is nofollow, noindex.
	 * Urls starting with index.php or contains /component/ in the path are nofollow, noindex.
	 * Nofollow, noindex can also be set from config for particular page
	 * types – like products, categories, manufacturers, etc.
	 *
	 * @return  boolean
	 *
	 * @since   2.4.4
	 */
	public function isNoIndex()
	{
		$env   = $this->config->get('basic.website_environment', 'production');
		$robot = $this->config->get($this->getIndexer()->getTaxonomy() . '.crawler.robot_settings', 'index, follow');

		if ($env !== 'production' || $robot !== 'index, follow')
		{
			return true;
		}

		// The query "page=N" can be part of the url, but it is not part of this base query
		$uri   = $this->getSef();
		$query = $uri->getQuery(true);
		$path  = $uri->getPath();

		return count($query) > 0 || strpos($path, '/index.php') === 0 || strpos($path, '/component/') !== false;
	}

	/**
	 * Method to set the last modified date
	 *
	 * @param   string  $updatedAt  The updated at value
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function setUpdatedAt($updatedAt)
	{
		$this->updatedAt = $updatedAt;
	}

	/**
	 * Method to get the last modified date
	 *
	 * @return  string
	 *
	 * @since   2.4.4
	 */
	public function getUpdatedAt()
	{
		if (!$this->updatedAt)
		{
			$this->updatedAt = $this->calculateUpdatedAt();
		}

		return $this->updatedAt;
	}

	/**
	 * Method to calculate the last modified date
	 *
	 * @return  string
	 *
	 * @since   2.5.5
	 */
	protected function calculateUpdatedAt()
	{
		return '';
	}
}
