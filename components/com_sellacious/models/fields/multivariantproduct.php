<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

JFormHelper::loadFieldClass('Hidden');

/**
 * Form Field class for the product/variant selection.
 *
 * @since  1.3.5
 */
class JFormFieldMultiVariantProduct extends JFormFieldHidden
{
	/**
	 * The field type.
	 *
	 * @var   string
	 */
	protected $type = 'MultiVariantProduct';

	/**
	 * Method to get the field input markup.
	 *
	 * @return   string  The field input markup.
	 * @since    1.6
	 */
	protected function getInput()
	{
		JText::script('JDISABLED');
		JHtml::_('jquery.framework');
		JHtml::_('script', 'com_sellacious/field.multivariant.product.js', array('version' => S_VERSION_CORE, 'relative' => true));

		if ($this->value)
		{
			if (is_array($this->value))
			{
				$this->value = implode(',', $this->value);
			}
		}
		else
		{
			$options    = array();
			$product_id = (int) $this->element['product_id'];

			$helper   = SellaciousHelper::getInstance();
			$products = $helper->package->getProducts($product_id);

			foreach ($products as $value)
			{
				$options[] = $helper->product->getCode($value->product_id, $value->variant_id, 0);
			}

			$this->value = implode(',', $options);
		}

		$classname = get_class($this);

		// Initialize some field attributes.
		$token    = JSession::getFormToken();
		$disabled = $this->disabled ? ' disabled' : '';
		$title    = JText::_("COM_SELLACIOUS_PRODUCT_HEADING_TITLE");
		$sku      = JText::_("COM_SELLACIOUS_PRODUCT_HEADING_SKU");
		$stock    = JText::_("COM_SELLACIOUS_PRODUCT_HEADING_STOCK");
		$html     = <<<HTML
			<input type="hidden" id="{$this->id}" name="{$this->name}" value="{$this->value}" class="w100p s2-no-remove {$this->class}" {$disabled}/>
			<table id="{$this->id}_preview" class="w100p table table-bordered">
			<thead><tr>
			<td>{$title}</td>
			<td>{$sku}</td>
			<td>{$stock}</td>
			</tr></thead>
			<tbody style="background: #fff"></tbody>
			</table>
			<script>
			jQuery(document).ready(function($) {
				var o = new {$classname};
				 o.setup('#{$this->id}', '{$token}');
			});
			</script>
HTML;

		return $html;
	}

	/**
	 * Method to get the name used for the field input tag.
	 *
	 * @param   string $fieldName The field element name.
	 *
	 * @return  string  The name to be used for the field input tag.
	 *
	 * @since   11.1
	 */
	protected function getName($fieldName)
	{
		$name = parent::getName($fieldName);

		// We don't want the input array suffix [] as this is not exactly multiple input
		return $this->multiple ? substr($name, 0, -2) : $name;
	}
}
