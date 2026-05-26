<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Categories;

use Exception;
use JFactory;
use JUri;
use Sellacious\Config\ConfigHelper;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Url\AbstractIndexUrl;

/**
 * Class to handle categories sitemap url
 * Build an object with sef and non-sef links and last modified and no-index values for a single category
 *
 * @package     Sellacious
 *
 * @since       2.4.4
 */
class CategoriesIndexUrl extends AbstractIndexUrl
{
	/**
	 * Allowed product type options
	 *
	 * @var  string[]
	 *
	 * @since  2.5.5
	 */
	protected array $types = [];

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
		$uri = new JUri('index.php?option=com_sellacious&view=categories');

		parent::__construct($indexer, $uri, 'pages');

		$config  = ConfigHelper::getInstance('com_sellacious');
		$allowed = $config->get('allowed_product_type');
		$package = $config->get('allowed_product_package');

		if ($allowed == 'physical' || $allowed == 'both')
		{
			$this->types[] = 'product/physical';
		}

		if ($allowed == 'electronic' || $allowed == 'both')
		{
			$this->types[] = 'product/electronic';
		}

		if ($package)
		{
			$this->types[] = 'product/package';
		}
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
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('MAX(a.created) as last_created, MAX(a.modified) as last_modified')
			->from($db->qn('#__sellacious_categories', 'a'))
			->where('a.state = 1');

		if ($this->types)
		{
			$query->where('a.type IN (' . implode(', ', $db->q($this->types)) . ')');
		}
		else
		{
			$query->where('a.type LIKE ' . $db->q('product%', false));
		}

		$result = $db->setQuery($query)->loadObject();

		return $result ? max($result->last_created, $result->last_modified) : '';
	}
}
