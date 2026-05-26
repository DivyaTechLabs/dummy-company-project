<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Indexing\Indexer;

use Exception;
use Joomla\CMS\Factory;
use JText;
use Sellacious\Config\ConfigHelper;
use Sellacious\SEO\Indexing\UrlIndexBuilder;

/**
 * Interface for URL Adapters
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
abstract class AbstractUrlIndexer
{
	/**
	 * The indexer key
	 *
	 * @var   string
	 *
	 * @since   2.4.4
	 */
	protected $key;

	/**
	 * The taxonomy
	 *
	 * @var   string
	 *
	 * @since   2.4.4
	 */
	protected $taxonomy;

	/**
	 * The indexer builder instance
	 *
	 * @var   UrlIndexBuilder
	 *
	 * @since   2.4.4
	 */
	protected $builder;

	/**
	 * Constructor
	 *
	 * @param   string  $key
	 * @param   string  $taxonomy
	 *
	 * @since   2.4.4
	 */
	public function __construct($key, $taxonomy)
	{
		$this->key      = $key;
		$this->taxonomy = $taxonomy;
		$this->builder  = UrlIndexBuilder::getInstance();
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
	abstract public function index();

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
	abstract public function onUpdate($event, $context, $pks);

	/**
	 * Method to return the indexer key
	 *
	 * @return  string
	 *
	 * @since   2.4.4
	 */
	public function getKey()
	{
		return $this->key;
	}

	/**
	 * Method to return the taxonomy
	 *
	 * @return  string
	 *
	 * @since   2.4.4
	 */
	public function getTaxonomy()
	{
		return $this->taxonomy;
	}

	/**
	 * Method to get the sitemap file name
	 *
	 * @return  string
	 *
	 * @since   2.4.5
	 */
	public function getFilename()
	{
		$config = ConfigHelper::getInstance('com_distyman_seo');

		return $config->get($this->taxonomy . '.sitemaps.filename', 'sitemap_' . $this->taxonomy);
	}

	/**
	 * Method to return the label
	 *
	 * @return  string
	 *
	 * @since   2.4.6
	 */
	public function getLabel()
	{
		$segments = explode('.', $this->key);

		if ($segments[0] === 'com_sellacious')
		{
			unset($segments[0]);
		}
		elseif (strpos($segments[0], 'com_') === 0)
		{
			$segments[0] = substr($segments[0], 4);
		}

		return ucwords(implode(' ', $segments));
	}

	/**
	 * Get URL count label
	 *
	 * @return  string
	 *
	 * @since   2.5.6
	 */
	public function getCountLabel(): string
	{
		return JText::_('COM_DISTYMAN_SEO_URLS_COUNT_' . strtoupper($this->getTaxonomy()));
	}

	/**
	 * Get Total URLs indexed for current taxonomy, with a label
	 *
	 * @return  integer
	 *
	 * @since   2.5.6
	 */
	public function getUrlCount(): int
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('COUNT(id) AS all_urls')
			->from('#__distyman_seo_urls')
			->where('expired = 0');

		$query->where('context = ' . $db->q($this->key));

		return (int) $db->setQuery($query)->loadResult();
	}
}
