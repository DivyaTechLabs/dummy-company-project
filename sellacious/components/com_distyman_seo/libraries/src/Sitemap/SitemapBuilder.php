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
use JFactory;
use JFolder;
use JMenu;
use JRouter;
use JUri;
use Sellacious\Event\EventHelper;
use Sellacious\SEO\SeoFactory;
use Sellacious\SEO\Sitemap\File\SitemapFile;
use Sellacious\SEO\Sitemap\File\SitemapIndexFile;

/**
 * Class to build the sitemap
 *
 * @package  Sellacious\SEO\Sitemap
 *
 * @since    2.4.5
 */
class SitemapBuilder
{
	/**
	 * A UrlIndexBuilder instance
	 *
	 * @var    SitemapBuilder
	 *
	 * @since  2.4.5
	 */
	protected static $instance;

	/**
	 * The list of sitemap files
	 *
	 * @var     SitemapFile[]
	 *
	 * @since   2.4.5
	 */
	protected $files = [];

	/**
	 * The sitemap index instance
	 *
	 * @var     SitemapIndexFile
	 *
	 * @since   2.4.5
	 */
	protected $index;

	/**
	 * The temporary path to store sitemaps
	 *
	 * @var     string
	 *
	 * @since   2.4.5
	 */
	protected $tmpPath;

	/**
	 * Flag to check the live status
	 *
	 * @var    boolean
	 *
	 * @since  2.4.5
	 */
	protected $isLive = true;

	/**
	 * The home url of the site
	 *
	 * @var    string
	 *
	 * @since  2.4.6
	 */
	protected $homeUrl;

	/**
	 * Constructor method
	 *
	 * @since   2.4.5
	 */
	private function __construct()
	{
		$jConfig = JFactory::getConfig();

		$this->tmpPath = $jConfig->get('tmp_path') . '/sitemaps_' . getmypid();
	}

	/**
	 * Method to get a SitemapBuilder instance
	 *
	 * @return  SitemapBuilder
	 *
	 * @since   2.4.5
	 */
	public static function getInstance()
	{
		if (!isset(self::$instance))
		{
			self::$instance = new SitemapBuilder;
		}

		return self::$instance;
	}

	/**
	 * Method to build the sitemap
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public function build()
	{
		$this->isLive = false;

		$indexers = SeoFactory::getIndexers();

		$this->expireOld();

		foreach ($indexers as $name => $ignored)
		{
			$sitemap = new Sitemap($name);

			$sitemap->generate();
		}

		foreach ($this->files as $file)
		{
			$file->flush();
		}

		if ($this->index != null)
		{
			$this->index->flush();
		}

		if (!$this->isLive)
		{
			JFolder::delete(JPATH_ROOT . '/sitemaps');

			JFolder::move($this->tmpPath . '/sitemaps', JPATH_ROOT . '/sitemaps');

			$this->isLive = true;

			EventHelper::trigger('onAfterSitemapsGenerated', array('context' => 'com_distyman_seo'));
		}
	}

	/**
	 * Get the temporary path to store sitemaps
	 *
	 * @return  string
	 *
	 * @since   2.4.5
	 */
	public function getPath()
	{
		if ($this->isLive)
		{
			return JPATH_ROOT . '/sitemaps';
		}

		return $this->tmpPath . '/sitemaps';
	}

	/**
	 * Get the base url for sitemaps so that they can be accessed publicly
	 *
	 * @return  string
	 *
	 * @since   2.5.1
	 */
	public function getBaseUrl()
	{
		if ($this->isLive)
		{
			return rtrim(JUri::root(), '/') . '/sitemaps';
		}

		return rtrim(str_replace(JPATH_ROOT, JUri::root(), $this->tmpPath), '/') . '/sitemaps';
	}

	/**
	 * Method to append an url to sitemap file
	 *
	 * @param   SitemapUrl  $url     The url
	 * @param   string      $prefix  The file name prefix
	 *
	 * @return void
	 *
	 * @since   2.4.5
	 */
	public function appendUrl($url, $prefix)
	{
		if (!isset($this->files[$prefix]))
		{
			$this->files[$prefix] = new SitemapFile($prefix);
		}

		$this->files[$prefix]->append($url);
	}

	/**
	 * Method to append a sitemap file to sitemap index
	 *
	 * @param   string  $filepath  The file path eg: sitemaps/files/products_1.xml
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public function appendIndex($filepath)
	{
		if (!$this->index)
		{
			$this->index = new SitemapIndexFile('sitemap_index');
		}

		$this->index->append(JUri::root() . 'sitemaps/' . $filepath);
	}

	/**
	 * Method to expire the old sitemap files
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	protected function expireOld()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->update('#__distyman_seo_sitemaps')
			->set('expired = 1')
			->set('expired_at = ' . $db->q(JFactory::getDate()->toSql()));

		$db->setQuery($query)->execute();
	}

	/**
	 * Method to get the home url
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.6
	 */
	public function getHomeUrl()
	{
		if (!$this->homeUrl)
		{
			$router = JRouter::getInstance('site');

			$menu = JMenu::getInstance('site');
			$home = $menu->getDefault();

			$homeUrl       = $router->build($home->link . '&Itemid=' . $home->id);
			$this->homeUrl = str_replace(JUri::root(true), '', (string) $homeUrl);
		}

		return $this->homeUrl;
	}
}
