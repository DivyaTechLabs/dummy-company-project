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

use stdClass;

/**
 * Class to handle a sitemap url element
 *
 * @package  Sellacious
 *
 * @since    2.4.5
 */
class SitemapUrl
{
	/**
	 * The URL id
	 *
	 * @var     integer
	 *
	 * @since   2.4.6
	 */
	public $id;

	/**
	 * The URL
	 *
	 * @var     string
	 *
	 * @since   2.4.5
	 */
	public $url;

	/**
	 * The created date
	 *
	 * @var     string
	 *
	 * @since   2.5.1
	 */
	public $created;

	/**
	 * The last modified date
	 *
	 * @var     string
	 *
	 * @since   2.4.5
	 */
	public $lastModified;

	/**
	 * The change frequency
	 *
	 * @var     string
	 *
	 * @since   2.4.5
	 */
	public $changeFrequency;

	/**
	 * The priority
	 *
	 * @var     string
	 *
	 * @since   2.4.5
	 */
	public $priority;

	/**
	 * The taxonomy
	 *
	 * @var     string
	 *
	 * @since   2.4.5
	 */
	public $taxonomy;

	/**
	 * Constructor method
	 *
	 * @param   string    $url              The URL identifier
	 * @param   stdClass  $record           The sitemap URL object of db
	 * @param   string    $changeFrequency  The change frequency
	 * @param   string    $priority         The priority
	 * @param   string    $taxonomy         The taxonomy
	 *
	 * @since   2.4.5
	 */
	public function __construct(string $url, stdClass $record, $changeFrequency, $priority, $taxonomy)
	{
		$this->id              = $record->id;
		$this->url             = $url;
		$this->created         = date('c', strtotime($record->created_at));
		$this->lastModified    = date('c', strtotime($record->updated_at));
		$this->changeFrequency = $changeFrequency;
		$this->priority        = $priority;
		$this->taxonomy        = $taxonomy;
	}
}
