<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Manufacturer;

use Exception;
use JFactory;
use JUri;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Url\AbstractIndexUrl;
use Sellacious\SEO\Indexing\Url\ItemUrlTrait;
use Sellacious\SEO\Indexing\Url\ListUrlTrait;

/**
 * Class to handle manufacturer url
 * Build an object with sef and non-sef links and last modified and no-index values for a single category
 *
 * @package     Sellacious
 *
 * @since       2.4.4
 */
class ManufacturerIndexUrl extends AbstractIndexUrl
{
	/**
	 * Each page corresponds to a single manufacturer category item
	 */
	use ItemUrlTrait;

	/**
	 * Each page contains a paginated list of products for a manufacturer
	 */
	use ListUrlTrait;

	/**
	 * The manufacturer id
	 *
	 * @var    integer
	 *
	 * @since  2.4.4
	 */
	protected $manufacturerId;

	/**
	 * Constructor method
	 *
	 * @param   AbstractUrlIndexer  $indexer         The indexer
	 * @param   integer             $manufacturerId  The manufacturer id
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function __construct(AbstractUrlIndexer $indexer, $manufacturerId)
	{
		$this->manufacturerId = $manufacturerId;

		$uri = new JUri( 'index.php?option=com_sellacious&view=manufacturer&id=' . $manufacturerId);

		$this->pageLimit = 0;

		parent::__construct($indexer, $uri, 'id:' . $manufacturerId);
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
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.block')
			->from($db->qn('#__users', 'a'))
			->where('id = ' . $this->manufacturerId);

		$block = $db->setQuery($query)->loadResult();

		return $this->record && $this->record->state == 1 && $block == 0;
	}

	/**
	 * Method to get the number of items in all pages
	 *
	 * @return  integer
	 *
	 * @since   2.4.4
	 */
	public function getTotal()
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
		$loader = new ProductsCacheReader;

		$loader->filterValue('is_visible', 0, '>');
		$loader->filterValue('manufacturer_id', $this->manufacturerId);

		$config       = ConfigHelper::getInstance('com_sellacious');
		$multiVariant = $config->getInt('multi_variant', 0);

		// If variants are configured to be shown as option to product but still to remain hidden
		if ($multiVariant === 3)
		{
			$loader->filterValue('variant_id', 0);
		}

		$loader->filterValue('is_preferred', 1);

		return $loader;
	}

	protected function getUser()
	{

	}
}
