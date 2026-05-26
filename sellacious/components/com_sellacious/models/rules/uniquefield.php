<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;

/**
 * Form Rule class for the Joomla Platform
 *
 * @since   2.4.0
 */
class JFormRuleUniqueField extends JFormRule
{
	/**
	 * Method to test the integer validity.
	 *
	 * @param   SimpleXMLElement &$element The JXmlElement object representing the <field /> tag for the form field
	 *                                     object.
	 * @param   mixed            $value    The form field value to validate.
	 * @param   string           $group    The field name group control value. This acts as as an array container for
	 *                                     the field. For example if the field has name="foo" and the group value is
	 *                                     set to "bar" then the full field name would end up being "bar[foo]".
	 * @param   Registry         $input   An optional Registry object with the entire data set to validate against
	 *                                     the entire form.
	 * @param   JForm            $form    The form object for which the field is being tested.
	 *
	 * @return  boolean  True if the value is valid, false otherwise.
	 *
	 * @since   2.4.0
	 *
	 * @throws  UnexpectedValueException on invalid rule.
	 */
	public function test(SimpleXMLElement $element, $value, $group = null, Registry $input = null, JForm $form = null)
	{
		// Only validate if not empty
		if (empty($value))
		{
			return true;
		}

		$me                  = JFactory::getUser();
		$helper              = SellaciousHelper::getInstance();
		$config              = ConfigHelper::getInstance('com_sellacious');
		$formName            = $form->getName();
		$fieldName           = (string) $element['name'];
		$show_product_detail = $config->get('product_detail_page', 0);

		if ($regex = (string) $element['regex'])
		{
			$this->regex = $regex;
		}

		if ($element['label'])
		{
			$label = JText::_($element['label']);
		}
		else
		{
			$label = JText::_($element['name']);
		}

		$searchProductLink = JHtml::link('javascript:void', JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_SEARCH_PRODUCT'), array('data-drawer-url' => 'index.php?option=com_sellacious&view=productsearch&filter[search]=' . htmlspecialchars($value)));

		// Unique field validation for product
		if ($formName == 'com_sellacious.product')
		{
			$productId = (int) $input->get('id', 0);
			$sellerUid = (int) $input->get('seller_uid', 0);

			if ($group == 'basic')
			{
				if ($foundId = $this->findInProduct($fieldName, $value, $productId))
				{
					$sellerUids  = $helper->product->getSellerUids($productId, true);
					$text        = in_array($me->id, $sellerUids) ? JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_MANAGE_LISTING') : JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_LIST_PRODUCT');
					$lang        = in_array($me->id, $sellerUids) ? 'COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_INVALID_LISTED' : 'COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_INVALID';
					$editLink    = JHtml::link('index.php?option=com_sellacious&task=product.edit&id=' . $productId . ':' . $me->id . '#tab-seller', $text, array('target' => '_blank'));
					$productLink = ($show_product_detail == 0) ? JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_VIEW_PRODUCT') : JHtml::link('../index.php?option=com_sellacious&view=product&id=' . $foundId, JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_VIEW_PRODUCT'), array('target' => '_blank'));

					throw new UnexpectedValueException(JText::sprintf($lang, $label, $productLink, $searchProductLink, $editLink));
				}
			}
			elseif ($group == 'basic.barcodes')
			{
				if ($this->regex && !parent::test($element, $value, $group, $input, $form))
				{
					throw new UnexpectedValueException(JText::sprintf('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_INVALID_BARCODE', $label));
				}

				if ($foundCode = $this->findInProductBarcodes($fieldName, $value, $productId))
				{
					$helper->product->parseCode($foundCode, $pId, $vId, $sUid);

					$sellerUids  = $helper->product->getSellerUids($pId, true);
					$text        = in_array($me->id, $sellerUids) ? JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_MANAGE_LISTING') : JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_LIST_PRODUCT');
					$lang        = in_array($me->id, $sellerUids) ? 'COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_INVALID_LISTED' : 'COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_INVALID';
					$editLink    = JHtml::link('index.php?option=com_sellacious&task=product.edit&id=' . $pId . ':' . $me->id . '#tab-seller', $text, array('target' => '_blank'));
					$productLink = ($show_product_detail == 0) ? JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_VIEW_PRODUCT') : JHtml::link('../index.php?option=com_sellacious&view=product&p=' . $foundCode, JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_VIEW_PRODUCT'), array('target' => '_blank'));

					throw new UnexpectedValueException(JText::sprintf($lang, $label, $productLink, $searchProductLink, $editLink));
				}
			}
			elseif ($group == 'seller.barcodes')
			{
				if ($this->regex && !parent::test($element, $value, $group, $input, $form))
				{
					throw new UnexpectedValueException(JText::sprintf('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_INVALID_BARCODE', $label));
				}

				if ($foundCode = $this->findInProductBarcodes($fieldName, $value, $productId, 0, $sellerUid))
				{
					$helper->product->parseCode($foundCode, $pId, $vId, $sUid);

					$editLink    = JHtml::link('index.php?option=com_sellacious&task=product.edit&id=' . $pId . ':' . $me->id . '#tab-seller', JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_MANAGE_LISTING'), array('target' => '_blank'));
					$productLink = ($show_product_detail == 0) ? JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_VIEW_PRODUCT') : JHtml::link('../index.php?option=com_sellacious&view=product&p=' . $foundCode, JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_VIEW_PRODUCT'), array('target' => '_blank'));
					throw new UnexpectedValueException(JText::sprintf('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_SELLER_INVALID', $label, $productLink, $editLink));
				}
			}
			elseif ($group == 'specifications')
			{
				if ($foundCode = $this->findInSpecifications((int) $fieldName, $value, $productId))
				{
					$helper->product->parseCode($foundCode, $pId, $vId, $sUid);

					$sellerUids  = $helper->product->getSellerUids($pId, true);
					$text        = in_array($me->id, $sellerUids) ? JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_MANAGE_LISTING') : JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_LIST_PRODUCT');
					$lang        = in_array($me->id, $sellerUids) ? 'COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_INVALID_LISTED' : 'COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_INVALID';
					$editLink    = JHtml::link('index.php?option=com_sellacious&task=product.edit&id=' . $pId . ':' . $me->id . '#tab-seller', $text, array('target' => '_blank'));
					$productLink = ($show_product_detail == 0) ? JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_VIEW_PRODUCT') : JHtml::link('../index.php?option=com_sellacious&view=product&p=' . $foundCode, JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_VIEW_PRODUCT'), array('target' => '_blank'));

					throw new UnexpectedValueException(JText::sprintf($lang, $label, $productLink, $searchProductLink, $editLink));
				}
			}
		}
		elseif ($formName == 'com_sellacious.variant')
		{
			$variantId = (int) $input->get('id', 0);
			$model     = SellaciousModel::getInstance('Variant', 'SellaciousModel');
			$sellerUid = (int) $model->getState('variant.sellerUid', 0);

			if ($group == 'variant_fields')
			{
				if ($foundCode = $this->findInSpecifications((int) $fieldName, $value, $variantId, 'variant'))
				{
					$helper->product->parseCode($foundCode, $pId, $vId, $sUid);

					$sellerUids  = $helper->product->getSellerUids($pId, true);
					$text        = in_array($me->id, $sellerUids) ? JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_MANAGE_LISTING') : JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_LIST_PRODUCT');
					$lang        = in_array($me->id, $sellerUids) ? 'COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_INVALID_LISTED' : 'COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_INVALID';
					$editLink    = JHtml::link('index.php?option=com_sellacious&task=product.edit&id=' . $pId . ':' . $me->id . '#tab-seller', $text, array('target' => '_blank'));
					$productLink = ($show_product_detail == 0) ? JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_VIEW_PRODUCT') : JHtml::link('../index.php?option=com_sellacious&view=product&p=' . $foundCode, JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_VIEW_PRODUCT'), array('target' => '_blank'));

					throw new UnexpectedValueException(JText::sprintf($lang, $label, $productLink, $searchProductLink, $editLink));
				}
			}
			elseif ($group == 'barcodes' || $group == 'seller.barcodes')
			{
				if ($this->regex && !parent::test($element, $value, $group, $input, $form))
				{
					throw new UnexpectedValueException(JText::sprintf('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_INVALID_BARCODE', $label));
				}

				$sellerUid = $group == 'barcodes' ? 0 : $sellerUid;

				if ($foundCode = $this->findInProductBarcodes($fieldName, $value, 0, $variantId, $sellerUid))
				{
					$helper->product->parseCode($foundCode, $pId, $vId, $sUid);

					$sellerUids  = $helper->product->getSellerUids($pId, true);
					$text        = ($sellerUid > 0 || in_array($me->id, $sellerUids)) ? JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_MANAGE_LISTING') : JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_LIST_PRODUCT');
					$lang        = in_array($me->id, $sellerUids) ? 'COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_INVALID_LISTED' : 'COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_SELLER_INVALID';
					$editLink    = JHtml::link('index.php?option=com_sellacious&task=product.edit&id=' . $pId . ':' . $me->id . '#tab-seller', $text, array('target' => '_blank'));
					$productLink = ($show_product_detail == 0) ? Text::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_VIEW_PRODUCT') : JHtml::link('../index.php?option=com_sellacious&view=product&p=' . $foundCode, JText::_('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_VIEW_PRODUCT'), array('target' => '_blank'));

					throw new UnexpectedValueException(JText::sprintf($lang, $label, $productLink, $editLink));
				}
			}
		}

		return true;
	}

	/**
	 * Method to find id of the product for which the field value exists
	 *
	 * @param   string  $fieldName   Name of the field to search for
	 * @param   mixed   $fieldValue  Value of the field
	 * @param   int     $productId   Id of the product
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function findInProduct($fieldName, $fieldValue, $productId)
	{
		$db     = JFactory::getDbo();
		$helper = SellaciousHelper::getInstance();

		$filters = array(
			'list.select' => 'a.id',
			'list.where'  => array(
				'a.' . $fieldName . ' = ' . $db->q($fieldValue)
			)
		);

		if ($productId > 0)
		{
			$filters['list.where'][] = 'a.id != ' . $productId;
		}

		$foundId = (int) $helper->product->loadResult($filters);

		return $foundId;
	}

	/**
	 * Method to find id of the product for which the field value exists
	 *
	 * @param   string  $fieldName   Name of the field to search for
	 * @param   mixed   $fieldValue  Value of the field
	 * @param   int     $productId   Id of the product
	 * @param   int     $variantId   Id of the variant
	 * @param   int     $sellerUid   User Id of the seller
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function findInProductBarcodes($fieldName, $fieldValue, $productId = 0, $variantId = 0, $sellerUid = 0)
	{
		$helper    = SellaciousHelper::getInstance();
		$foundCode = null;

		if ($record = $helper->product->searchBarcode($fieldName, $fieldValue, $productId, $variantId, $sellerUid))
		{
			if ($record->variant_id > 0)
			{
				$productId = (int) $helper->variant->getFieldValue($record->variant_id, 'product_id', 0);
				$foundCode = $helper->product->getCode($productId, $record->variant_id, $record->seller_uid);
			}
			else
			{
				$foundCode = $helper->product->getCode($record->product_id, $record->variant_id, $record->seller_uid);
			}
		}

		return $foundCode;
	}

	/**
	 * Method to find id of the product for which the field value exists
	 *
	 * @param   int     $fieldId     Id of the specification field
	 * @param   mixed   $fieldValue  Value of the field
	 * @param   int     $recordId    Id of the record (product or variant)
	 * @param   string  $context     Context for which fields values need to be searched (product or variant)
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function findInSpecifications($fieldId, $fieldValue, $recordId, $context = 'product')
	{
		$db     = JFactory::getDbo();
		$helper = SellaciousHelper::getInstance();

		$filters = array(
			'list.select' => 'a.record_id, a.table_name',
			'list.from'   => '#__sellacious_field_values',
			'list.join'   => array(
				array('INNER', $db->qn('#__sellacious_fields', 'f') . ' ON f.id = a.field_id')
			),
			'list.where'  => array(
				'a.field_id = ' . (int) $fieldId,
				'a.field_value = ' . $db->q($fieldValue),
				'f.state = 1',
			),
		);

		if ($context == 'variant')
		{
			$where = '(a.table_name = ' . $db->q('products') . ' OR (a.table_name = ' . $db->q('variants');
		}
		else
		{
			$where = '(a.table_name = ' . $db->q('variants') . ' OR (a.table_name = ' . $db->q('products');
		}

		if ($recordId > 0)
		{
			$where .= ' AND a.record_id != ' . $recordId;
		}

		$filters['list.where'][] = $where . '))';

		$foundCode = null;

		if ($record = $helper->field->loadObject($filters))
		{
			$foundId = $record->record_id;

			if ($record->table_name == 'variants')
			{
				$productId = (int) $helper->variant->getFieldValue($foundId, 'product_id', 0);
				$foundCode = $helper->product->getCode($productId, $foundId, 0);
			}
			else
			{
				$foundCode = $helper->product->getCode($foundId, 0, 0);
			}
		}

		return $foundCode;
	}
}
