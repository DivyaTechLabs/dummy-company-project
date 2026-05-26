<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;

JFormHelper::loadFieldClass('list');

/**
 * Form Field class for the Joomla Framework
 *
 * @since   2.4.0
 */
class JFormFieldUniqueField extends JFormFieldList
{
	/**
	 * The field type
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'UniqueField';

	/**
	 * Method to get a list of options for a list input.
	 *
	 * @return  array  An array of JHtml options.
	 *
	 * @since    2.4.0
	 */
	protected function getOptions()
	{
		$options          = array();
		$helper           = SellaciousHelper::getInstance();
		$uniqueFieldTypes = $helper->product->getUniqueFieldTypes();

		$useConfig = (string) $this->element['from_config'] === 'true';

		if ($useConfig)
		{
			$config           = ConfigHelper::getInstance('com_sellacious');
			$uniqueFields     = $config->getArray('product_unique_fields');
			$uniqueFieldTypes = array_intersect_key($uniqueFieldTypes, array_flip($uniqueFields));
		}

		foreach ($uniqueFieldTypes as $type => $title)
		{
			$options[] = JHtmlSelect::option($type, $title, 'value', 'text');
		}

		return array_merge(parent::getOptions(), $options);
	}
}
