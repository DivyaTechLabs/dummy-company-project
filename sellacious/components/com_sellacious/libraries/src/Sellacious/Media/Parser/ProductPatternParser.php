<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */
// no direct access.
namespace Sellacious\Media\Parser;

use JDatabaseIterator;
use JFactory;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Product;
use stdClass;

defined('_JEXEC') or die;

/**
 * Parse sellacious product media from given paths
 *
 * @since   2.5.2
 */
class ProductPatternParser extends AbstractPatternParser
{
	/**
	 * @var   bool
	 *
	 * @since   2.5.2
	 */
	protected bool $loadVariants = false;

	/**
	 * @var   bool
	 *
	 * @since   2.5.2
	 */
	protected bool $loadSellers = false;

	/**
	 * @var   bool
	 *
	 * @since   2.5.2
	 */
	protected bool $loadMfr = false;

	/**
	 * @var   bool
	 *
	 * @since   2.5.2
	 */
	protected bool $loadSpecs = false;

	/**
	 * @var   array
	 *
	 * @since   2.5.2
	 */
	protected array $specShortcodes = [];

	/**
	 * @param   array  $patterns
	 *
	 * @since   2.5.2
	 */
	public function __construct(array $patterns)
	{
		parent::__construct($patterns);

		$possibleShortcodes = [
			'variant' => ['variant_id', 'variant_title', 'variant_alias', 'variant_sku'],
			'seller'  => ['seller_uid', 'seller_name', 'seller_username', 'seller_company', 'seller_code'],
			'mfr'     => ['manufacturer_name', 'manufacturer_username', 'manufacturer_company', 'manufacturer_code'],
		];

		foreach ($this->patterns as $path)
		{
			preg_match_all('#%(.*?)%#i', strtolower($path), $matches, PREG_SET_ORDER);

			$used = ArrayHelper::getColumn($matches, 1);

			if (!$this->loadVariants && array_intersect($possibleShortcodes['variant'], $used))
			{
				$this->loadVariants = true;
			}

			if (!$this->loadSellers && array_intersect($possibleShortcodes['seller'], $used))
			{
				$this->loadSellers = true;
			}

			if (!$this->loadMfr && array_intersect($possibleShortcodes['mfr'], $used))
			{
				$this->loadMfr = true;
			}

			foreach ($used as $shortcode)
			{
				$shortcode = strtolower($shortcode);

				if (substr($shortcode, 0, 5) === 'spec_' && is_numeric(str_replace('spec_', '', $shortcode)))
				{
					$this->specShortcodes[] = $shortcode;

					if (!$this->loadSpecs)
					{
						$this->loadSpecs = true;
					}
				}
			}
		}
	}

	/**
	 * Get list of all records for which we will attach new media if found
	 *
	 * @param   int  $offset
	 * @param   int  $limit
	 *
	 * @return  JDatabaseIterator
	 *
	 * @since   2.5.2
	 */
	public function getRecords(int $offset = 0, int $limit = 0): JDatabaseIterator
	{
		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$query->select('a.id, a.title, a.type, a.local_sku as product_sku, a.manufacturer_sku, a.manufacturer_id')
			->from('#__sellacious_products as a');

		if ($this->loadMfr)
		{
			$query->select('m.title AS manufacturer_company, mu.name as manufacturer_name, mu.username as manufacturer_username, m.code as manufacturer_code')
				->leftJoin('#__sellacious_manufacturers as m ON m.user_id = a.manufacturer_id')
				->leftJoin('#__users as mu ON mu.id = m.user_id');
		}

		if ($this->loadVariants)
		{
			$query->select('v.title as variant_title, v.alias as variant_alias, v.local_sku as variant_sku, v.id as variant_id')
				->leftJoin('#__sellacious_variants as v ON v.product_id = a.id');
		}

		if ($this->loadSellers)
		{
			$query->select('ps.seller_uid as seller_uid, su.name as seller_name, su.username as seller_username, s.code as seller_code, s.title as seller_company')
				->leftJoin('#__sellacious_product_sellers as ps ON ps.product_id = a.id')
				->leftJoin('#__sellacious_sellers as s ON ps.seller_uid = s.user_id')
				->leftJoin('#__users as su ON su.id = s.user_id');
		}

		return $dbo->setQuery($query, $offset, $limit)->getIterator();
	}

	/**
	 * Get list of shortcodes' values for given record
	 *
	 * @param   stdClass  $record
	 *
	 * @return  array
	 *
	 * @since   2.5.2
	 */
	protected function getShortcodeValues(stdClass $record): array
	{
		$values = [
			'product_id'            => $record->id,
			'code'                  => sprintf('P%dV%dS%d', $record->id, $record->variant_id ?? 0, $record->seller_uid ?? 0),
			'variant_id'            => $record->variant_id ?? 0,
			'seller_uid'            => $record->seller_uid ?? 0,
			'product_title'         => $record->title,
			'product_type'          => $record->type,
			'product_sku'           => $record->product_sku,
			'variant_title'         => $record->variant_title ?? '',
			'variant_alias'         => $record->variant_alias ?? '',
			'variant_sku'           => $record->variant_sku ?? '',
			'manufacturer_sku'      => $record->manufacturer_sku ?? '',
			'manufacturer_id'       => $record->manufacturer_id ?? '',
			'manufacturer_name'     => $record->manufacturer_name ?? '',
			'manufacturer_username' => $record->manufacturer_username ?? '',
			'manufacturer_company'  => $record->manufacturer_company ?? '',
			'manufacturer_code'     => $record->manufacturer_code ?? '',
			'seller_name'           => $record->seller_name ?? '',
			'seller_username'       => $record->seller_username ?? '',
			'seller_company'        => $record->seller_company ?? '',
			'seller_code'           => $record->seller_code ?? '',
		];

		if ($this->loadSpecs)
		{
			$product        = new Product($record->id, $record->variant_id, $record->seller_uid);
			$specifications = $product->getSpecifications(false, ['core', 'variant'], true);

			// Try to support spec fields, this is slow - we'd implement speedy later
			foreach ($this->specShortcodes as $shortcode)
			{
				if (substr($shortcode, 0, 5) == 'spec_' && is_numeric($fid = str_replace('spec_', '', $shortcode)))
				{
					$value              = ArrayHelper::getValue($specifications, $fid);
					$values[$shortcode] = is_scalar($value) && $value ? $value : '(?!.*)';
				}
			}
		}

		return $values;
	}
}
