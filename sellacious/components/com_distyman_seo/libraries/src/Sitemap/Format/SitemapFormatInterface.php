<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Sitemap\Format;

use Sellacious\SEO\Sitemap\SitemapUrl;


/**
 * Class to handle a sitemap file format
 *
 * @package  Sellacious
 *
 * @since    2.4.5
 */
interface SitemapFormatInterface
{
	/**
	 * Method to get the extension
	 *
	 * @return  string
	 *
	 * @since   2.4.5
	 */
	public function getExtension();

	/**
	 * Method to write the index file
	 *
	 * @param   string[]  $urls      The list of urls
	 * @param   string    $filepath  The absolute path of the file
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public function writeIndex(array $urls, $filepath);

	/**
	 * Method to write the file
	 *
	 * @param   SitemapUrl[]  $urls      The list of urls
	 * @param   string        $filepath  The absolute path of the file
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public function write(array $urls, $filepath);
}
