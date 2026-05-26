<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Component\ComSellacious\SEO\Indexing\Pages\ProductSearch;

use Exception;
use JFactory;
use JUri;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Url\AbstractIndexUrl;

/**
 * Class to handle search page url
 * Build an object with sef and non-sef links and last modified and no-index values for the url
 *
 * @package     Sellacious
 *
 * @since       2.4.4
 */
class ProductSearchIndexUrl extends AbstractIndexUrl
{
	/**
	 * The context of the url
	 *
	 * @var    string
	 *
	 * @since  2.4.4
	 */
	protected $context = 'product_search';

	/**
	 * Constructor method
	 *
	 * @param   AbstractUrlIndexer  $indexer
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function __construct(AbstractUrlIndexer $indexer)
	{
		$uri = new JUri('index.php?option=com_sellacious&view=products&layout=search');

		parent::__construct($indexer, $uri, 'page');
	}

	/**
	 * Method to get the last modified date
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	protected function calculateUpdatedAt()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('MAX(created) as last_created, MAX(modified) as last_modified')
			->from($db->qn('#__sellacious_products'));

		$result = $db->setQuery($query)->loadObject();

		return $result ? max($result->last_created, $result->last_modified) : '';
	}
}
