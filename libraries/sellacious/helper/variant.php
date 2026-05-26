<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\CustomField\CustomField;
use Sellacious\UOM\UnitCompat;

/**
 * Sellacious variant helper
 *
 * @since   1.2.0
 */
class SellaciousHelperVariant extends SellaciousHelperBase
{
	/**
	 * Get the owner user id for the given variant
	 * NOTE: Variant owner id is deprecated as of @20210827@, now it is inherited from product
	 *
	 * @param   int  $variantId
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	public function getOwner($variantId)
	{
		$query = $this->db->getQuery(true);

		$query->select('a.owned_by')
			->from($this->db->qn('#__sellacious_products', 'a'))
			->join('inner', $this->db->qn('#__sellacious_variants', 'v') . ' ON v.product_id = a.id')
			->where('v.id = ' . (int) $variantId);

		return $this->db->setQuery($query)->loadResult();
	}

	/**
	 * Check if the given user is has valid owner/managed-by privilege to a variant
	 *
	 * @param   null  $userId     The user id to check against
	 * @param   int   $variantId  The variant id to check for, this will be optional if owner id and mfr id is explicitly given
	 * @param   null  $ownedBy    The product owner id, if not given - it will be read from db using variant id above
	 * @param   null  $mfrId      The product mfr id, if not given - it will be read from db using variant id above
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function isOwner($userId, $variantId = null, $ownedBy = null, $mfrId = null)
	{
		// Matched owner uid, ok
		if ($ownedBy && $userId == $ownedBy)
		{
			return true;
		}

		$config = ConfigHelper::getInstance('com_sellacious');
		$mam    = $config->getBool('manufacturer_allow_manage');

		// Matched mfr id and is acceptable, ok
		if ($mam && $mfrId && $userId == $mfrId)
		{
			return true;
		}

		// See if we need to fetch values to match
		if ($variantId && (!isset($ownedBy) || (!isset($mfrId) && $mam)))
		{
			$query = $this->db->getQuery(true);

			$query->select('a.manufacturer_id, a.owned_by')
				->from($this->db->qn('#__sellacious_products', 'a'))
				->join('inner', $this->db->qn('#__sellacious_variants', 'v') . ' ON v.product_id = a.id')
				->where('v.id = ' . (int) $variantId);

			$obj = $this->db->setQuery($query)->loadObject();

			if ($obj)
			{
				// Match pending and now matched owner uid, ok
				if (!isset($ownedBy) && $obj->owned_by && $userId == $obj->owned_by)
				{
					return true;
				}

				// Match pending and now matched mfr id and is acceptable, ok
				if (!isset($mfrId) && $mam && $obj->manufacturer_id && $userId == $obj->manufacturer_id)
				{
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Save the spec attributes of a variant
	 *
	 * @param   int    $variant_id  Variant id in concern
	 * @param   array  $attributes  Associative array of spec field id and field value
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function setSpecifications($variant_id, array $attributes)
	{
		foreach ($attributes as $field_id => $value)
		{
			$this->helper->field->setValue('variants', $variant_id, $field_id, $value);
		}
	}

	/**
	 * Get full fields values for a given variant id
	 *
	 * @param   int     $variant_id  Target variant Id
	 * @param   mixed   $fields      false == just values from the fields-values table,
	 *                               array() == Array of product variant fields, use given list of fields,
	 *                               null == load respective product's variant fields internally
	 * @param   bool    $full_field  Whether to return full field object with the values or just field id => value pair
	 * @param   string  $language    Language to which the variant specifications need to be translated to
	 * @param   bool    $process     Whether to process field value
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function getSpecifications($variant_id, $fields = null, $full_field = false, $language = null, $process = false)
	{
		$values = $this->helper->field->getValue('variants', $variant_id);

		if ($fields === false)
		{
			return $values;
		}
		elseif (!is_array($fields))
		{
			$product_id = $this->getFieldValue($variant_id, 'product_id');
			$fields     = $this->helper->product->getFields($product_id, array('variant'));
		}

		$return = array();

		if (!$language || $language == '*')
		{
			$language = JFactory::getLanguage()->getTag();
		}

		foreach ($fields as $field)
		{
			$params            = new Registry($field->params);
			$translatedOptions = (array) $params->get('listoptions_translated', array());
			$value             = ArrayHelper::getValue($values, $field->field_id);

			if ($language != 'en-GB')
			{
				if (is_array($value))
				{
					foreach ($value as &$item)
					{
						if (isset($translatedOptions[$item]->$language) && !empty($translatedOptions[$item]->$language))
						{
							$item = $translatedOptions[$item]->$language;
						}
					}
				}
				elseif (isset($translatedOptions[$value]->$language) && !empty($translatedOptions[$value]->$language))
				{
					$value = $translatedOptions[$value]->$language;
				}
			}

			// Process field value
			if ($process && $value)
			{
				$value = $this->helper->field->renderValue($value, $field->type, $field);
			}

			if ($full_field)
			{
				$object = new stdClass;

				$object->field_id    = $field->field_id;
				$object->field_type  = $field->type;
				$object->field_group = $field->group_title;
				$object->field_title = $field->getTitle($language);
				$object->field_value = $value;
				$object->params      = $field->params;

				$return[] = $object;
			}
			else
			{
				$return[$field->field_id] = $value;
			}
		}

		return $return;
	}

	/**
	 * Get full fields values for a given product id's variant fields only
	 *
	 * @param   int     $product_id  Target product Id
	 * @param   mixed   $fields      false == just values from the fields-values table,
	 *                               array() == Array of product variant fields, use given list of fields,
	 *                               null == load respective product's variant fields internally
	 * @param   bool    $full_field  Whether to return full field object with the values or just field id => value pair
	 * @param   string  $language    Language to which the variant specifications need to be translated to
	 * @param   bool    $process     Whether to process field value
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function getProductSpecifications($product_id, $fields = null, $full_field = false, $language = null, $process = false)
	{
		$values = $this->helper->field->getValue('products', $product_id);

		if ($fields === false)
		{
			return $values;
		}
		elseif (!is_array($fields))
		{
			$fields = $this->helper->product->getFields($product_id, array('variant'));
		}

		$return = array();

		if (!$language || $language == '*')
		{
			$language = JFactory::getLanguage()->getTag();
		}

		foreach ($fields as $field)
		{
			$params            = new Registry($field->params);
			$translatedOptions = (array) $params->get('listoptions_translated', array());
			$value             = ArrayHelper::getValue($values, $field->field_id);

			if ($language != 'en-GB')
			{
				if (is_array($value))
				{
					foreach ($value as &$item)
					{
						if (isset($translatedOptions[$item]->$language) && !empty($translatedOptions[$item]->$language))
						{
							$item = $translatedOptions[$item]->$language;
						}
					}
				}
				elseif (isset($translatedOptions[$value]->$language) && !empty($translatedOptions[$value]->$language))
				{
					$value = $translatedOptions[$value]->$language;
				}
			}

			// Process field value
			if ($process && $value)
			{
				$value = $this->helper->field->renderValue($value, $field->type, $field);
			}

			if ($full_field)
			{
				$object              = new stdClass;
				$object->field_id    = $field->field_id;
				$object->field_type  = $field->type;
				$object->field_group = $field->group_title;
				$object->field_title = $field->getTitle();
				$object->field_value = $value;

				$return[] = $object;
			}
			else
			{
				$return[$field->field_id] = $value;
			}
		}

		return $return;
	}

	/**
	 * Return all spec attributes of a given product/variant
	 *
	 * @param   int   $variant_id    Variant Id
	 * @param   bool  $group_wise    Whether to group field values group
	 * @param   bool  $with_product  Whether to include concerned products core attributes as well
	 *
	 * @return  CustomField[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function getAttributes($variant_id = null, $group_wise = true, $with_product = false)
	{
		$attributes = array();

		$language = JFactory::getLanguage()->getTag();
		$variant  = $this->getItem($variant_id);

		// Only core fields are bound to products, variant field are taken from variants
		$types   = $with_product ? array('core', 'variant') : array('variant');
		$fields  = $this->helper->product->getFields($variant->product_id, $types);
		$valuesP = $this->helper->field->getValue('products', $variant->product_id);
		$valuesV = $this->helper->field->getValue('variants', $variant->id);

		foreach ($fields as $field)
		{
			$field->title = $field->getTitle($language);

			// Ideally the field should be in either of core/variant section. But we do not restrict
			// and allow variant values to override the value in core field.
			$value = ArrayHelper::getValue($valuesP, $field->field_id);
			$value = ArrayHelper::getValue($valuesV, $field->field_id, $value);

			// Special condition for measurement field
			if ($field->type === 'measurement')
			{
				$value = UnitCompat::value($value);
			}

			if (isset($value))
			{
				// Values are all json_encoded for consistency.
				$field->value = $this->helper->field->renderValue($value, $field->type, $field);

				if ($group_wise)
				{
					$attributes[$field->parent_id][$field->field_id] = $field;
				}
				else
				{
					$attributes[$field->field_id] = $field;
				}
			}
		}

		return $attributes;
	}

	/**
	 * Remove a variant
	 *
	 * @param   int  $variant_id  Id of the variant to be removed
	 *
	 * @return  void
	 *
	 * @since   1.2.0
	 */
	public function delete($variant_id)
	{
		$table = $this->getTable();
		$table->load($variant_id);

		if ($table->get('id'))
		{
			if ($table->delete())
			{
				$this->helper->field->deleteValue('variants', $variant_id);
				$this->deleteRecords(array('list.from' => '#__sellacious_pvs_barcodes', 'variant_id' => $variant_id));
			}
		}
	}

	/**
	 * Add price modifier for a variant
	 *
	 * @param   int    $variantId
	 * @param   int    $sellerUid
	 * @param   array  $data
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function setSellerAttributes($variantId, $sellerUid, $data)
	{
		$table = $this->getTable('VariantSeller');
		$keys  = array('variant_id' => $variantId, 'seller_uid' => $sellerUid);

		$table->load($keys);

		if (!$table->get('id'))
		{
			$table->bind($keys);
			$table->set('state', 1);
		}

		$productId = $this->helper->variant->loadResult(array('list.select' => 'a.product_id', 'id' => $variantId));

		// Category must have been saved already otherwise this will break
		list($hStock, $dStock, $doStock) = $this->helper->product->getStockHandling($productId, $sellerUid);

		if ($hStock)
		{
			// Its ok, we have the value from input to be saved
		}
		elseif ($table->get('id'))
		{
			// If super stock management, do not change existing stock
			unset($data['stock'], $data['over_stock']);
		}
		else
		{
			$data['stock']      = $dStock;
			$data['over_stock'] = $doStock;
		}

		$data['price_mod_perc'] = isset($data['price_mod_perc']) ? $data['price_mod_perc'] : 0;

		$table->bind($data);
		$table->check();

		return $table->store();
	}

	/**
	 * Get the seller specific attributes such as stocks and price modifier for a variant
	 *
	 * @param   int  $variant_id
	 * @param   int  $seller_uid
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function getSellerAttributes($variant_id, $seller_uid)
	{
		$table = $this->getTable('VariantSeller');

		$table->load(array('variant_id' => $variant_id, 'seller_uid' => $seller_uid));

		$properties = $table->getProperties();

		return (object) $properties;
	}

	/**
	 * Return the list of variations available for a given product
	 *
	 * @param   int  $product_id  Target product Id
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function getVariations($product_id)
	{
		$fields = $this->helper->product->getFields($product_id, array('variant'));
		$fields = ArrayHelper::getColumn($fields, 'id');

		if (count($fields) == 0)
		{
			return array();
		}

		$query = $this->db->getQuery(true);

		$query->select('a.record_id AS variant_id, a.field_id, a.field_value, a.is_json')
			->from($this->db->qn('#__sellacious_field_values', 'a'))
			->where('a.table_name = ' . $this->db->q('variants'));

		$query->join('inner', '#__sellacious_variants AS v ON v.id = a.record_id')
			->where('v.product_id = ' . (int) $product_id)
			->where('v.state = 1');

		$query->select('f.title AS field_title, f.type AS field_type')
			->join('inner', '#__sellacious_fields AS f ON f.id = a.field_id')
			->where('f.id IN (' . implode(', ', $this->db->q($fields)) . ')')
			->where('f.state = 1')
			->order('f.id');

		$result = $this->db->setQuery($query)->loadObjectList();

		$variances  = array();
		$variations = array();
		$titles     = $this->helper->core->arrayAssoc($result, 'field_id', 'field_title');
		$types      = $this->helper->core->arrayAssoc($result, 'field_id', 'field_type');

		// Initialize array for all fields coz some may be
		foreach ($fields as $field_id)
		{
			$variances[$field_id] = array();
		}

		foreach ($result as $record)
		{
			$value = $record->is_json ? json_decode($record->field_value) : $record->field_value;

			if (is_array($value))
			{
				foreach ($value as $val)
				{
					$variances[$record->field_id][] = $val;
				}
			}
			else
			{
				$variances[$record->field_id][] = $value;
			}
		}

		foreach ($variances as $field_id => &$variance)
		{
			$values = array_values(array_unique(array_filter($variance)));

			if ($values)
			{
				$variations[] = (object) array(
					'id'     => $field_id,
					'title'  => ArrayHelper::getValue($titles, $field_id),
					'type'   => ArrayHelper::getValue($types, $field_id),
					'values' => $values,
				);
			}
		}

		return $variations;
	}

	/**
	 * Pick one or more variants out of a given set of variants based on the selected specification set
	 *
	 * @param   array       $specifications  Given specification set to match the variant attributes with
	 * @param   stdClass[]  $variants        All variants from which to filter
	 * @param   int         $limit           Limit recursion, stops at this much matched items. Performance-wise important
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.2.0
	 */
	public function pick($specifications, $variants, $limit = null)
	{
		$picked = array();

		foreach ($variants as $variant)
		{
			$include = true;

			foreach ($specifications as $f_id => $value)
			{
				$v_value = ArrayHelper::getValue($variant->fields, $f_id);

				if (is_array($v_value) ? !in_array($value, $v_value) : $v_value != $value)
				{
					$include = false;
 					break;
				}
			}

			if ($include)
			{
				$picked[] = $variant;

				if ($limit && count($picked) >= $limit)
				{
					break;
				}
			}
		}

		return $picked;
	}

	/**
	 * Get List of images for a given product, if no images are set an array containing one blank image is returned
	 *
	 * @param   int   $variant_id  Product Id in concern
	 * @param   bool  $blank       If true and no images are found then a blank image link will be returned
	 *
	 * @return  string[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 *
	 * @deprecated   Use \SellaciousHelperMedia::getImages directly
	 */
	public function getImages($variant_id, $blank = true)
	{
		return $this->helper->media->getImages('variants', $variant_id, $blank);
	}

	/**
	 * Update stock and price for a variant for the given seller
	 *
	 * @param   int    $productId
	 * @param   int    $variantId
	 * @param   int    $sellerUid
	 * @param   int    $stock
	 * @param   int    $overStock
	 * @param   float  $priceMod
	 * @param   int    $priceModPerc
	 *
	 * @return  bool
	 *
	 * @since   1.5.2
	 */
	public function setPriceAndStock($productId, $variantId, $sellerUid, $stock = null, $overStock = null, $priceMod = null, $priceModPerc = 0)
	{
		$table = $this->getTable('VariantSeller');
		$keys  = array('variant_id' => $variantId, 'seller_uid' => $sellerUid);

		$table->load($keys);

		if (!$table->get('id'))
		{
			$table->bind($keys);
			$table->set('state', 1);
		}

		if (isset($stock) || isset($overStock))
		{
			// Category must have been saved already otherwise this will break
			list($hStock, $dStock, $doStock) = $this->helper->product->getStockHandling($productId, $sellerUid);

			if ($hStock)
			{
				// Its ok, we have the value from input to be saved
			}
			elseif ($table->get('id'))
			{
				// If super stock management, do not change existing stock
				$stock     = null;
				$overStock = null;
			}
			else
			{
				$stock     = $dStock;
				$overStock = $doStock;
			}

			$table->set('stock', $stock);
			$table->set('over_stock', $overStock);
		}

		$table->set('price_mod', $priceMod);
		$table->set('price_mod_perc', $priceModPerc);

		return $table->store();
	}

	/**
	 * Update stock for a variant for the given seller
	 *
	 * @param   int  $variant_id
	 * @param   int  $seller_uid
	 * @param   int  $stock
	 * @param   int  $over_stock
	 *
	 * @return  bool
	 *
	 * @since   1.0.0
	 *
	 * @deprecated   Use setPriceAndStock() directly
	 */
	public function setStock($variant_id, $seller_uid, $stock = null, $over_stock = null)
	{
		$productId = $this->helper->variant->loadResult(array('list.select' => 'a.product_id', 'id' => $variant_id));

		return $this->setPriceAndStock($productId, $variant_id, $seller_uid, $stock, $over_stock);
	}

	/**
	 * Update price modifier values for a variant for the given seller
	 *
	 * @param   int    $variant_id
	 * @param   int    $seller_uid
	 * @param   float  $price_mod
	 * @param   int    $price_mod_perc
	 *
	 * @return  bool
	 *
	 * @since   1.0.0
	 *
	 * @deprecated   Use setPriceAndStock() directly
	 */
	public function setPrice($variant_id, $seller_uid, $price_mod, $price_mod_perc = 0)
	{
		return $this->setPriceAndStock(null, $variant_id, $seller_uid, null, null, $price_mod, $price_mod_perc);
	}
}
