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
 * Form Field class for the Joomla Framework.
 *
 */
class JFormFieldProduct extends JFormFieldHidden
{
	/**
	 * The field type.
	 *
	 * @var   string
	 */
	protected $type = 'Product';

	/**
	 * Method to get the field input markup.
	 *
	 * @return   string  The field input markup.
	 * @since    1.6
	 */
	protected function getInput()
	{
		JHtml::_('jquery.framework');

		if (!JFactory::getApplication()->isClient('sellacious'))
		{
			JHtml::_('ctech.select2');
		}

		JHtml::_('script', 'com_sellacious/field.product.js', array('version' => S_VERSION_CORE, 'relative' => true));

		$class     = get_class($this);
		$rel       = (string) $this->element['rel'];
		$type      = (string) $this->element['product_type'];
		$multiple  = $this->multiple ? 'true' : 'false';
		$hint      = $this->hint ? JText::_($this->hint) : null;
		$separate  = (string) $this->element['separate'] == 'true' ? 1 : 0;
		$sellerUid = $this->element['seller_uid'] ? (int) $this->element['seller_uid']: 0;
		$ajaxUrl   = JUri::root() . 'index.php?option=com_sellacious&task=product.autocomplete&format=json';
		$infoUrl   = JUri::root() . 'index.php?option=com_sellacious&task=product.getInfoAjax&format=json';

		if ($rel)
		{
			$rel = $this->formControl . '_' . str_replace('.', '_', $rel);
		}

		if (is_array($this->value))
		{
			$this->value = implode(',', $this->value);
		}

		$input  = parent::getInput();
		$script = <<<JS
		jQuery(document).ready(function() {
			var o = new {$class};
			o.setup({
				ajax_url : '{$ajaxUrl}',
				info_url : '{$infoUrl}',
				id : '{$this->id}',
				name : '{$this->name}',
				multiple : $multiple,
				context : 'product-sku',
				type : '{$type}',
				rel : '{$rel}',
				hint : '{$hint}',
				separate: '{$separate}',
				seller_uid: '{$sellerUid}',
			});
		});
JS;

		// $doc = JFactory::getDocument();
		// $doc->addScriptDeclaration($script);

		// Fixme: This is workaround for ajax, which misses script header.
		$input .= "<script>$script</script>";

		return $input;
	}

	/**
	 * Get input field name
	 *
	 * @param   string  $fieldName
	 *
	 * @return  string
	 */
	protected function getName($fieldName)
	{
		// Prevent names from appending [] for multiple
		$old  = $this->multiple;

		$this->multiple = false;

		$name = parent::getName($fieldName);

		$this->multiple = $old;

		return $name;
	}
}
