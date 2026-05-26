<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\CustomField;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Factory;
use SellaciousHelper;
use SimpleXMLElement;

/**
 * Helper class to generate XML for custom fields
 *
 * @since   2.4.0
 */
class CustomFieldXmlHelper
{
	/**
	 * Method to get xml for element for the set of custom fields
	 *
	 * @param   AbstractCustomFieldCollection  $collection     Collection of fields
	 * @param   string                         $fieldsetName   Name for the fields group generated (use NULL to create fieldsets based on field group)
	 * @param   string                         $fieldsetLabel  Label for the fields group generated (use NULL to create fieldsets based on field group)
	 * @param   string                         $group          Name for the fieldset generated
	 * @param   string                         $language       Language to which fields need to be translated to
	 *
	 * @return  SimpleXMLElement
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getFieldsXml(
		AbstractCustomFieldCollection $collection,
		$fieldsetName,
		$fieldsetLabel = null,
		$group = null,
		$language = null
	)
	{
		if ($fieldsetLabel === null)
		{
			$fieldsetLabel = 'COM_SELLACIOUS_FIELDSET_FIELDS';
		}

		$helper = SellaciousHelper::getInstance();
		$dispatcher = $helper->core->loadPlugins();
		$xml        = new SimpleXMLElement('<form/>');

		if ($fields = $collection->getList())
		{
			$fieldset = $xml->addChild('fieldset');
			$element  = $helper->field->addGroup($fieldset, $group);

			$fieldset['name']  = (string) $fieldsetName;
			$fieldset['label'] = (string) $fieldsetLabel;

			foreach ($fields as $field)
			{
				static::getFieldXml($field, $element, $language);

				$dispatcher->trigger('OnCreateFormField', array('com_sellacious.form', $field, $element, $group));
			}
		}

		return $xml;
	}

	/**
	 * Get custom field in xml_element form ready to be injected into a JForm object
	 *
	 * @param   CustomField       $field     The field object
	 * @param   SimpleXmlElement  $parent    Source xml_element into which the node will be appended
	 * @param   string            $language  Language to which XML field need to be translated to
	 *
	 * @return  SimpleXmlElement  XMLElement representation of the field OR the parent (if given) with field node added
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getFieldXml(CustomField $field, SimpleXMLElement &$parent = null, $language = null)
	{
		if (!$field->level)
		{
			return null;
		}

		$helper   = SellaciousHelper::getInstance();
		$language = ($language && $language != '*') ? $language : Factory::getLanguage()->getTag();

		// TODO: Implement XML cache in future
		$element = $parent instanceOf SimpleXMLElement ? $parent->addChild('field') : new SimpleXMLElement('<field/>');

		// Core attributes exist for all field types
		$attributes = array(
			'type'        => 'type',
			'message'     => 'message',
			'description' => 'description',
			'class'       => 'class',
			'validate'    => 'validate',
			'parent_id'   => 'parent_id',
		);

		$element->addAttribute('name', $field->field_id);
		$element->addAttribute('label', $field->getTitle($language));

		if ($field->isRequired())
		{
			$element->addAttribute('required', 'true');
		}

		foreach ($attributes as $attribute => $property)
		{
			if (!empty($field->$property))
			{
				$element->addAttribute($attribute, $field->$property);
			}
		}

		if ($field->is_unique)
		{
			$element->addAttribute('validate', 'uniquefield');
		}

		if ($field->type === 'list')
		{
			$element->addAttribute('filter', 'array');
		}

		$dispatcher = $helper->core->loadPlugins('sellacious');
		$dispatcher->trigger('onRenderCustomField', array('com_sellacious.field', $field, &$element, $language));

		return $element;
	}
}
