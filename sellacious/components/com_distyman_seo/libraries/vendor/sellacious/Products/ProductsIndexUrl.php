<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Products;

use Exception;
use JUri;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Url\AbstractIndexUrl;
use Sellacious\SEO\Indexing\Url\ItemUrlTrait;
use Sellacious\SEO\Indexing\Url\ListUrlTrait;

/**
 * Class to handle products category url
 * Build an object with sef and non-sef links and last modified and
 * no-index values for a single category products list
 *
 * @package  Sellacious
 *
 * @since   2.4.4
 */
class ProductsIndexUrl extends AbstractIndexUrl
{
	/**
	 * Each page corresponds to a specific product category item
	 */
	use ItemUrlTrait;

	/**
	 * Each page contains a paginated list of products for a category
	 */
	use ListUrlTrait;

	/**
	 * The category id
	 *
	 * @var   int
	 *
	 * @since  2.4.4
	 */
	protected $categoryId;

	/**
	 * Constructor
	 *
	 * @param   AbstractUrlIndexer  $indexer
	 * @param   integer             $categoryId
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function __construct(AbstractUrlIndexer $indexer, $categoryId)
	{
		$this->categoryId = $categoryId;

		$uri = new JUri('index.php?option=com_sellacious&view=products&category_id=' . $categoryId);

		$this->pageLimit = 0;

		parent::__construct($indexer, $uri, 'id:' . $categoryId);
	}

	/**
	 * Method to get the state of product
	 *
	 * @return  bool
	 *
	 * @since   2.4.4
	 */
	public function isActive()
	{
		return $this->record && $this->record->state == 1;
	}

	/**
	 * Method to get the total number items of all pages
	 *
	 * @return  integer
	 *
	 * @since   2.4.4
	 */
	public function getTotal()
	{
		$loader = $this->getLoader();

		try
		{
			return $loader->getTotal();
		}
		catch (Exception $e)
		{
			return 0;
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
		$lastChanged = $this->record ? max($this->record->created, $this->record->modified) : '';

		try
		{
			$loader = $this->getLoader();

			$loader->addSelect(new SelectField('product_created', 'last_created', 'MAX'));
			$loader->addSelect(new SelectField('product_modified', 'last_modified', 'MAX'));

			$result = $loader->getItem();

			return $result ? max($lastChanged, $result->last_created, $result->last_modified) : $lastChanged;
		}
		catch (Exception $e)
		{
			return $lastChanged;
		}
	}

	/**
	 * Method to get the products cache loader
	 *
	 * @return  ProductsCacheReader
	 *
	 * @since   2.4.4
	 */
	protected function getLoader()
	{
		$config = ConfigHelper::getInstance('com_sellacious');
		$loader = new ProductsCacheReader;

		$loader->setFrom('products_' . $this->categoryId);

		$loader->filterValue('is_visible', 0, '>');

		$multiVariant = $config->getInt('multi_variant', 0);

		// If variants are configured to be shown as an option to product but still to remain hidden
		if ($multiVariant === 3)
		{
			$loader->filterValue('variant_id', 0);
		}

		$loader->filterValue('is_preferred', 1);

		return $loader;
	}
}
