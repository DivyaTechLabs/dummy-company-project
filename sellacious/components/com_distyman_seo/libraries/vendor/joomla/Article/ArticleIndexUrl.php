<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Joomla\Component\ComContent\SEO\Indexing\Pages\Article;

use ContentHelperRoute;
use Exception;
use JUri;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Url\AbstractIndexUrl;
use Sellacious\SEO\Indexing\Url\ItemUrlTrait;
use stdClass;

/**
 * Class to handle an Articles url
 * Build an object with sef and non-sef links and last modified and no-index values for a single Article
 *
 * @package     Sellacious
 *
 * @since       2.4.4
 */
class ArticleIndexUrl extends AbstractIndexUrl
{
	/**
	 * Each page corresponds to a specific joomla article item
	 */
	use ItemUrlTrait;

	/**
	 * The article id
	 *
	 * @var    integer
	 *
	 * @since  2.4.4
	 */
	protected $articleId;

	/**
	 * Constructor method
	 *
	 * @param   AbstractUrlIndexer  $indexer    The indexer
	 * @param   integer             $articleId  The article ID
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function __construct(AbstractUrlIndexer $indexer, $articleId)
	{
		$this->articleId = $articleId;

		$uri = new JUri('index.php?option=com_content&view=article&id=' . $articleId);

		parent::__construct($indexer, $uri, 'id:' . $articleId);
	}

	/**
	 * Bind the record
	 *
	 * @param   stdClass  $record  The record object
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function bind(stdClass $record)
	{
		$this->record = $record;

		$slug = $record->alias ? ($record->id . ':' . $record->alias) : $record->id;

		$this->uri = new JUri(ContentHelperRoute::getArticleRoute($slug, $record->catid, $record->language));
	}

	/**
	 * Method to get the state of the record
	 *
	 * @return  boolean
	 *
	 * @since   2.4.4
	 */
	public function isActive()
	{
		return $this->record && $this->record->state == 1;
	}

	/**
	 * Method to get the last modified date
	 *
	 * @return  string
	 *
	 * @since   2.4.4
	 */
	protected function calculateUpdatedAt()
	{
		return $this->record ? max($this->record->created, $this->record->modified) : '';
	}
}
