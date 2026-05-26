<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Search\Indexer;

defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Factory;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Search\SearchIndex;
use SellaciousHelper;

/**
 * Indexer class for products search
 *
 * @since   2.4.0
 */
class ProductsSearchIndexer extends AbstractSearchIndexer
{
	/**
	 * Fields available for products search
	 *
	 * @var   string[]
	 *
	 * @since   2.4.0
	 */
	protected $cols = array(
		'title',
		'local_sku',
		'manufacturer_sku',
		'metakey',
		'tags',
		'variant_title',
		'variant_local_sku',
		'variant_tags',
		'product_barcode',
		'variant_barcode'
	);

	/**
	 * Fields selected to search products
	 *
	 * @var   string[]
	 *
	 * @since   2.4.0
	 */
	protected $fields;

	/**
	 * AbstractSearchIndexer constructor
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct()
	{
		parent::__construct();

		$config = ConfigHelper::getInstance('com_sellacious');
		$fields = $config->get('search_keyword_match_product', array('title', 'local_sku', 'tags'));

		$this->fields = array_filter($fields) ?: $this->cols;
	}

	/**
	 * Perform the index operation by adding keywords to $index object
	 *
	 * @param   array  $pks  Primary Keys (product ids)
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function index(array $pks = array())
	{
		$this->processMain($pks);

		$ids = array();
		$ffs = $this->getFilterableFields();

		foreach ($ffs as $id)
		{
			if (in_array('f' . $id, $this->fields))
			{
				$ids[] = $id;
			}
		}

		$this->processFields($ids, $pks);
	}

	/**
	 * Index the products/variants as per the instance
	 *
	 * @param   int[]  $pks  Primary Keys (product ids)
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processMain(array $pks = array())
	{
		$helper       = SellaciousHelper::getInstance();
		$db           = Factory::getDbo();
		$productQuery = $db->getQuery(true);
		$variantQuery = $db->getQuery(true);
		$barcodeQuery = $db->getQuery(true);
		$cols         = array_intersect($this->cols, $this->fields);
		$queries      = array($productQuery);

		if (!$cols)
		{
			return;
		}

		$productBarcode = false;
		$variantBarcode = false;
		$variantSearch  = false;
		$barcodeTypes   = $helper->product->getBarcodeTypes();

		$productQuery->select('a.id');

		foreach ($cols as $col)
		{
			if ($col == 'product_barcode')
			{
				$productBarcode = true;
			}
			elseif ($col == 'variant_barcode')
			{
				$variantBarcode = true;
			}
			elseif ($col == 'variant_title' || $col == 'variant_local_sku' || $col == 'variant_tags')
			{
				$variantSearch = true;
				$colName       = str_replace('variant_', '', $col);

				$variantQuery->select('v.' . $colName . ' AS ' . $col)
					->select('v.product_id AS id, v.id AS variant_id');
			}
			else
			{
				$productQuery->select('a.' . $col)->select('0 AS variant_id');
			}
		}

		$productQuery->from($db->qn('#__sellacious_products', 'a'))
			->where('a.state = 1');

		if ($variantSearch)
		{
			$variantQuery->from($db->qn('#__sellacious_variants', 'v'));
			$queries[] = $variantQuery;
		}

		if ($barcodeTypes)
		{
			if ($productBarcode || $variantBarcode)
			{
				foreach ($barcodeTypes as $barcodeType)
				{
					$parts = explode('_', $barcodeType);
					$alias = count($parts) > 1 ? $barcodeType : 'product_' . $parts[0];
					$name  = count($parts) > 1 ? $parts[1] : $barcodeType;

					$barcodeQuery->select('b.' . $name . ' as ' . $alias);
				}

				if ($productBarcode && $variantBarcode)
				{
					$condition = 'b.product_id > 0 OR b.variant_id > 0';
				}
				elseif (!$productBarcode && $variantBarcode)
				{
					$condition = 'b.variant_id > 0';
				}
				else
				{
					$condition = 'b.product_id > 0 AND b.variant_id = 0';
				}

				$barcodeQuery->select('IFNULL(v.product_id, b.product_id) AS id, b.variant_id AS variant_id')
					->from($db->qn('#__sellacious_pvs_barcodes', 'b'))
					->join('left', $db->qn('#__sellacious_variants', 'v') . 'ON ' . $db->qn('v.id') . ' = ' . $db->qn('b.variant_id'))
					->where($condition)
					->group($db->qn('b.id'));

				$queries[] = $barcodeQuery;
			}
		}

		if ($pks)
		{
			$productQuery->where('a.id IN (' . implode(', ', $pks) . ')');
			$variantQuery->where('v.product_id IN (' . implode(', ', $pks) . ')');
			$barcodeQuery->where('v.product_id IN (' . implode(', ', $pks) . ')');
		}

		foreach ($queries as $dbQuery)
		{
			$iterator = $db->setQuery($dbQuery)->getIterator();

			$this->processTerms($iterator);
		}

		$this->index->flush();

		$this->enqueueMessage('Processed all ' . $this->getName() . ' at ' . microtime(true) . ' sec');
	}

	/**
	 * Process product keywords before storing to temporary store
	 *
	 * @param   \JDatabaseIterator  $iterator  Iterator
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processTerms($iterator)
	{
		if ($iterator)
		{
			foreach ($iterator as $i => $obj)
			{
				$terms = ArrayHelper::fromObject($obj);
				$id    = $terms['variant_id'] ? -$terms['variant_id'] : $terms['id'];

				unset($terms['id'], $terms['variant_id']);

				$this->addTermsToStore($terms, $id);

				if ($i > 0 && $i % 20000 === 0)
				{
					$this->enqueueMessage('Processed ' . ($i + 1) . ' ' . $this->getName() . ' at ' . microtime(true) . ' sec');
				}
			}
		}
	}

	/**
	 * Add product keywords to temporary store. It will run recursively if keyword is an array
	 *
	 * @param   array  $terms  Search Keywords
	 * @param   int    $id     Product ID/Variant ID
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function addTermsToStore($terms, $id)
	{
		foreach ($terms as $term)
		{
			$keywords = json_decode($term, true);

			if (is_array($keywords))
			{
				$this->addTermsToStore($keywords, $id);

				continue;
			}

			$this->index->addWords(SearchIndex::split($term), $id);
		}
	}

	/**
	 * Index the specifications
	 *
	 * @param   int[]  $fields  The field ids to process for search indexing
	 * @param   int[]  $pks     The product ids for which search indexing will be applied
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processFields(array $fields, array $pks = array())
	{
		if (!$fields)
		{
			return;
		}

		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.record_id, a.field_value')
			->from($db->qn('#__sellacious_field_values', 'a'))
			->where('a.table_name = ' . $db->q('products'))
			->where('a.field_id IN (' . implode(', ', $fields) . ')');

		if ($pks)
		{
			$query->where('a.record_id IN (' . implode(', ', $pks) . ')');
		}

		$iterator = $db->setQuery($query)->getIterator();

		if ($iterator && $iterator->count())
		{
			foreach ($iterator as $i => $obj)
			{
				$this->index->addWords(SearchIndex::split($obj->field_value), $obj->record_id);

				if ($i > 0 && $i % 20000 === 0)
				{
					$this->enqueueMessage('Processed ' . ($i + 1) . ' ' . $this->getName() . ' specs at ' . microtime(true) . ' sec');
				}
			}

			$this->index->flush();

			$this->enqueueMessage('Processed all ' . $this->getName() . ' specs at ' . microtime(true) . ' sec');
		}
	}

	/**
	 * Method to get the filterable field list
	 *
	 * @return  int[]
	 *
	 * @since   2.4.0
	 */
	protected function getFilterableFields()
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('id')
			->from('#__sellacious_fields')
			->where('context = ' . $db->q('product'))
			->where('type != ' . $db->q('fieldgroup'))
			->where('filterable = 1')
			->where('state = 1')
			->order('title');

		return (array) $db->setQuery($query)->loadColumn();
	}
}
