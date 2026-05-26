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

use Sellacious\SEO\SeoFactory;
use Sellacious\SEO\Sitemap\SitemapBuilder;

/**
 * Class to handle a sitemap index file
 *
 * @package  Sellacious
 *
 * @since    2.4.5
 */
class SitemapIndexFile extends SitemapFile
{
	/**
	 * The list of urls
	 *
	 * @var    string[]
	 *
	 * @since  2.4.5
	 */
	protected $list;

	/**
	 * Method to append a URL
	 *
	 * @param   string  $url  The url
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public function append($url)
	{
		$this->list[] = $url;

		if (count($this->list) >= $this->limit)
		{
			$this->flush();
		}
	}

	/**
	 * Flush the records to a file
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
		$filepath = "{$this->name}_$this->number.$ext";

		$format->writeIndex($this->list, $builder->getPath() . '/' . $filepath);

		$this->reset();
	}
}
