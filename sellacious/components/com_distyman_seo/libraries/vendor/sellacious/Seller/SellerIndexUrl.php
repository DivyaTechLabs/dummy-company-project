<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Seller;

defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Factory;
use JUri;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Url\AbstractIndexUrl;
use Sellacious\SEO\Indexing\Url\ItemUrlTrait;
use Sellacious\SEO\Indexing\Url\ListUrlTrait;

/**
 * Class to handle seller url
 * Build an object with sef and non-sef links and last modified and no-index values for a single category
 *
 * @package   Sellacious
 *
 * @since     2.6.0
 */
class SellerIndexUrl extends AbstractIndexUrl
{
	/**
	 * Each page corresponds to a single seller category item
	 */
	use ItemUrlTrait;

	/**
	 * Each page contains a paginated list of products for a seller
	 */
	use ListUrlTrait;

	/**
	 * The seller id
	 *
	 * @var    integer
	 *
	 * @since  2.6.0
	 */
	protected int $sellerId;

	/**
	 * Constructor method
	 *
	 * @param   AbstractUrlIndexer  $indexer   The indexer
	 * @param   integer             $sellerId  The seller id
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.0
	 */
	public function __construct(AbstractUrlIndexer $indexer, $sellerId)
	{
		$this->sellerId = $sellerId;

		$uri = new JUri('index.php?option=com_sellacious&view=store&id=' . $sellerId);

		parent::__construct($indexer, $uri, 'id:' . $sellerId);
	}

	/**
	 * Get the record state
	 *
	 * @return  bool
	 *
	 * @since   2.6.0
	 */
	public function isActive(): bool
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.block')
			->from($db->qn('#__users', 'a'))
			->where('id = ' . $this->sellerId);

		$block = $db->setQuery($query)->loadResult();

		return $this->record && $this->record->state == 1 && $block == 0;
	}

	/**
	 * Method to get the total number of items in all pages
	 *
	 * @return  integer
	 *
	 * @since   2.6.0
	 */
	public function getTotal(): int
	{
		try
		{
			$loader = $this->getLoader();

			return $loader->getTotal();
		}
		catch (Exception $e)
		{
			return 0;
		}
	}

	/**
	 * Method to calculate the last modified date
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	protected function calculateUpdatedAt(): string
	{
		$lastChanged = $this->record ? max($this->record->created, $this->record->modified) : '';

		try
		{
			$loader = $this->getLoader();

			$loader->addSelect(new SelectField('product_created', 'last_created', 'MAX'));
			$loader->addSelect(new SelectField('product_modified', 'last_modified', 'MAX'));

			$result = $loader->getItem();

			return max($lastChanged, $result->last_created, $result->last_modified);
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
	 * @since   2.6.0
	 */
	protected function getLoader(): ProductsCacheReader
	{
		$loader = new ProductsCacheReader;

		$loader->filterValue('is_visible', 0, '>');
		$loader->filterValue('seller_uid', $this->sellerId);

		$config       = ConfigHelper::getInstance('com_sellacious');
		$multiVariant = $config->getInt('multi_variant', 0);

		// If variants are configured to be shown as option to product but still to remain hidden
		if ($multiVariant === 3)
		{
			$loader->filterValue('variant_id', 0, '=');
		}

		$loader->addFilter(new FilterElement('=', 'is_seller_preferred', 1));

		return $loader;
	}
}
