<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Joomla\Component\ComContent\SEO\Indexing\Pages\ArticleCategoryList;

use Exception;
use JFactory;
use JUri;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Url\AbstractIndexUrl;
use Sellacious\SEO\Indexing\Url\ItemUrlTrait;

/**
 * Class to handle an Articles Category url
 * Build an object with sef and non-sef links and last modified and no-index values for a single Article
 *
 * @package     Sellacious
 *
 * @since       2.4.4
 */
class ArticleCategoryListIndexUrl extends AbstractIndexUrl
{
	/**
	 * Each page corresponds to a specific joomla article parent category item
	 */
	use ItemUrlTrait;

	/**
	 * The article category id
	 *
	 * @var    integer
	 *
	 * @since  2.4.4
	 */
	protected $categoryId;

	/**
	 * Constructor method
	 *
	 * @param   AbstractUrlIndexer  $indexer     The indexer
	 * @param   integer             $categoryId  The article ID
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function __construct(AbstractUrlIndexer $indexer, $categoryId)
	{
		$this->categoryId = $categoryId;

		$uri = new JUri('index.php?option=com_content&view=categories&id=' . $categoryId);

		parent::__construct($indexer, $uri, 'id:' . $categoryId);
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
		return $this->record && $this->record->published == 1;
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
		$lastUpdated = $this->record ? max($this->record->created_time, $this->record->modified_time) : '';

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('MAX(a.created_time) as last_created, MAX(a.modified_time) as last_modified')
			->from($db->qn('#__categories', 'a'))
			->where('a.parent_id = ' . $this->categoryId)
			->where('a.published = 1');

		$result = $db->setQuery($query)->loadObject();

		return $result ? max($lastUpdated, $result->last_created, $result->last_modified) : $lastUpdated;
	}
}
