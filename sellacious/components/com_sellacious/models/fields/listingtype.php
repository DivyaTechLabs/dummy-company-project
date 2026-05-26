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

JFormHelper::loadFieldClass('Radio');

/**
 * Form Field class.
 *
 * @since   1.1.0
 */
class JFormFieldListingType extends JFormFieldRadio
{
	/**
	 * The field type.
	 *
	 * @var  string
	 *
	 * @since   1.1.0
	 */
	protected $type = 'ListingType';

	/**
	 * Listing types to be displayed.
	 *
	 * @var  int[]
	 *
	 * @since   2.4.0
	 */
	protected $listingTypes = array();

	/**
	 * Method to attach a JForm object to the field.
	 *
	 * @param   \SimpleXMLElement  $element  The SimpleXMLElement object representing the `<field>` tag for the form field object.
	 * @param   mixed              $value    The form field value to validate.
	 * @param   string             $group    The field name group control value. This acts as as an array container for the field.
	 *                                       For example if the field has name="foo" and the group value is set to "bar" then the
	 *                                       full field name would end up being "bar[foo]".
	 *
	 * @return  boolean  True on success.
	 *
	 * @since   1.6.0
	 */
	public function setup(\SimpleXMLElement $element, $value, $group = null)
	{
		parent::setup($element, $value, $group);

		try
		{
			$helper    = SellaciousHelper::getInstance();
			$sellerUid = $this->form->getValue('seller_uid');
			$type      = (string) $this->element['context'] ?: 'listing';

			if ($type == 'item_condition')
			{
				$parentId = (int) $this->element['parent_id'];

				if ($parentId > 0)
				{
					$this->listingTypes = $helper->listingtype->getItemConditions($parentId, false, true, true);
				}
			}
			else
			{
				$this->listingTypes = $helper->listingtype->getListingTypes($sellerUid);
			}

			if (count($this->listingTypes) == 1)
			{
				$this->type   = 'Hidden';
				$this->hidden = true;
				$this->class .= ' hidden ';
			}
		}
		catch (Exception $e)
		{
		}

		return true;
	}

	/**
	 * Method to get the field options.
	 *
	 * @return  array  The field option objects.
	 *
	 * @since   1.1.0
	 */
	protected function getOptions()
	{
		$options = array();
		$values  = array();

		foreach ($this->listingTypes as $listingType)
		{
			$values[]  = $listingType->id;
			$options[] = JHtml::_('select.option', $listingType->id, $listingType->title);
		}

		// If selected value is not enabled change to one of the available one
		if (!in_array($this->value, $values))
		{
			$this->value = reset($values);
		}

		return array_merge(parent::getOptions(), $options);
	}
}
