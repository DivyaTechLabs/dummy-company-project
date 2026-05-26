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

use Exception;
use JFolder;
use Sellacious\SEO\Sitemap\SitemapUrl;
use SimpleXMLElement;

/**
 * Class to handle the sitemap XML format
 *
 * @package  Sellacious
 *
 * @since    2.4.5
 */
class SitemapFormatXml implements SitemapFormatInterface
{
	/**
	 * Method to get the extension
	 *
	 * @return  string
	 *
	 * @since   2.4.5
	 */
	public function getExtension()
	{
		return 'xml';
	}

	/**
	 * Method to append a URL
	 *
	 * @param   string[]  $urls      The list of urls
	 * @param   string    $filepath  The absolute path of the file
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.5
	 */
	public function writeIndex(array $urls, $filepath)
	{
		$schema = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
</sitemapindex>
XML;
		$xml = new SimpleXMLElement($schema);

		foreach ($urls as $url)
		{
			$element = $xml->addChild('sitemap');

			$element->addChild('loc', htmlspecialchars($url));
		}

		$dir = pathinfo($filepath, PATHINFO_DIRNAME);

		if (!is_dir($dir))
		{
			JFolder::create($dir);
		}

		$xml->asXML($filepath);
	}

	/**
	 * Method to write the xml file
	 *
	 * @param   SitemapUrl[]  $urls      The list of urls
	 * @param   string        $filepath  The absolute path of the file
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.5
	 */
	public function write(array $urls, $filepath)
	{
		$schema = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
</urlset>
XML;

		$xml = new SimpleXMLElement($schema);

		foreach ($urls as $url)
		{
			$element = $xml->addChild('url');

			$element->addChild('loc', htmlspecialchars($url->url));
			$element->addChild('changefreq', $url->changeFrequency);
			$element->addChild('priority', $url->priority);

			if ($url->lastModified > $url->created)
			{
				$element->addChild('lastmod', $url->lastModified);
			}
		}

		$dir = pathinfo($filepath, PATHINFO_DIRNAME);

		if (!is_dir($dir))
		{
			JFolder::create($dir);
		}

		$xml->asXML($filepath);
	}
}
