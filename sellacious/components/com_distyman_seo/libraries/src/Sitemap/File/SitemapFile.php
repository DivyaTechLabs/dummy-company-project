<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Sitemap\File;

use JFactory;
use Sellacious\Config\ConfigHelper;
use Sellacious\SEO\Indexing\UrlIndexBuilder;
use Sellacious\SEO\SeoFactory;
use Sellacious\SEO\Sitemap\SitemapBuilder;
use Sellacious\SEO\Sitemap\SitemapUrl;

/**
 * Class to handle a sitemap file
 *
 * @package  Sellacious
 *
 * @since    2.4.5
 */
class SitemapFile
{
	/**
	 * The list of urls
	 *
	 * @var    SitemapUrl[]
	 *
	 * @since  2.4.5
	 */
	protected $list;

	/**
	 * The name of file
	 *
	 * @var    string
	 *
	 * @since  2.4.5
	 */
	protected $name;

	/**
	 * The current file number
	 *
	 * @var    integer
	 *
	 * @since  2.4.5
	 */
	protected $number = 1;

	/**
	 * The maximum number of element added
	 *
	 * @var     integer
	 *
	 * @since   2.4.5
	 */
	protected $limit;

	/**
	 * The maximum last_modified value of all URLs in the batch
	 *
	 * @var     string
	 *
	 * @since   2.4.5
	 */
	protected   $lastModified;

	/**
	 * The UrlIndexBuilder instance
	 *
	 * @var    UrlIndexBuilder
	 *
	 * @since  2.4.5
	 */
	protected $indexBuilder;

	/**
	 * The taxonomies of URLs added to this file
	 *
	 * @var     string[]
	 *
	 * @since   2.4.5
	 */
	protected   $taxonomies = [];

	/**
	 * Constructor method
	 *
	 * @param   string  $name  The name of file
	 *
	 * @since   2.4.5
	 */
	public function __construct($name)
	{
		$config = ConfigHelper::getInstance('com_distyman_seo');

		$this->name         = $name;
		$this->limit        = $config->getInt('sitemaps.max_urls_per_file', 5000);
		$this->indexBuilder = UrlIndexBuilder::getInstance();
	}

	/**
	 * Method to append a URL
	 *
	 * @param   SitemapUrl  $url  The url
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public function append(SitemapUrl $url)
	{
		$this->list[] = $url;

		if ($url->lastModified > $this->lastModified)
		{
			$this->lastModified = $url->lastModified;
		}

		if (!in_array($url->taxonomy, $this->taxonomies))
		{
			$this->taxonomies[] = $url->taxonomy;
		}

		if (count($this->list) >= $this->limit)
		{
			$this->flush();
		}
	}

	/**
	 * Flush the records to a file and add file to the index
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public function flush()
	{
		if (count($this->list) === 0)
		{
			return;
		}

		$builder  = SitemapBuilder::getInstance();
		$format   = SeoFactory::getFormat();
		$ext      = $format->getExtension();
		$filepath = "files/{$this->name}_$this->number.$ext";

		$format->write($this->list, $builder->getPath() . '/' . $filepath);

		$builder->appendIndex($filepath);

		$this->updateTable($builder->getPath() . '/' . $filepath);

		$this->reset();
	}

	/**
	 * Method to reset the state
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public function reset()
	{
		$this->list = [];
		$this->number++;
	}

	/**
	 * Method to update the sitemaps table
	 *
	 * @param   string  $filepath  The name of the sitemap file
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public function updateTable($filepath)
	{
		$filename = basename($filepath);
		$filesize = filesize($filepath);

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('id')
			->from('#__distyman_seo_sitemaps')
			->where('filename = ' . $db->q($filename));

		$old = $db->setQuery($query)->loadObject();

		$now = JFactory::getDate()->toSql();

		if ($old === null)
		{
			$query->clear()
				->insert('#__distyman_seo_sitemaps')
				->columns(['filename', 'filesize', 'taxonomies', 'urls_count', 'created_at', 'updated_at', 'modified_at']);

			$values = [$filename, $filesize, json_encode($this->taxonomies), count($this->list), $now, $this->lastModified, $now];

			$query->values(implode(', ', $db->q($values)));

			$db->setQuery($query)->execute();

			$sitemapId = $db->insertid();
		}
		else
		{
			$old->filesize    = $filesize;
			$old->taxonomies  = json_encode($this->taxonomies);
			$old->urls_count  = count($this->list);
			$old->updated_at  = $this->lastModified;
			$old->modified_at = $now;
			$old->expired     = 0;
			$old->expired_at  = NULL;

			$db->updateObject('#__distyman_seo_sitemaps', $old, ['id'], true);

			$sitemapId = $old->id;
		}

		$urlIds = [];

		foreach ($this->list as $url)
		{
			$urlIds[] = $url->id;
		}

		$this->indexBuilder->setSitemap($urlIds, $sitemapId);
	}
}
