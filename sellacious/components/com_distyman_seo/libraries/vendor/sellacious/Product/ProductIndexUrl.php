<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Product;

use Exception;
use JUri;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Url\AbstractIndexUrl;
use Sellacious\SEO\Indexing\Url\ItemUrlTrait;
use stdClass;

/**
 * Class to handle category sitemap url
 * Build an object with sef and non-sef links and last modified and no-index values for a single category
 *
 * @package     Sellacious
 *
 * @since       2.4.4
 */
class ProductIndexUrl extends AbstractIndexUrl
{
	/**
	 * Each page corresponds to a specific product item
	 */
	use ItemUrlTrait;

	/**
	 * The product code
	 *
	 * @var    stdClass
	 *
	 * @since  2.4.4
	 */
	protected $productCode;

	/**
	 * Constructor method
	 *
	 * @param   AbstractUrlIndexer  $indexer  The indexer
	 * @param   string              $code     The product
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function __construct(AbstractUrlIndexer $indexer, $code)
	{
		$this->productCode = $code;

		$uri = new JUri('index.php?option=com_sellacious&view=product&p=' . $code);

		parent::__construct($indexer, $uri, 'code:' . $code);
	}

	/**
	 * Method to get the state of product
	 *
	 * @return  boolean
	 *
	 * @since   2.4.4
	 */
	public function isActive()
	{
		return $this->record && $this->record->product_active == 1;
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
		return $this->record ? max($this->record->product_created, $this->record->product_modified) : '';
	}
}
