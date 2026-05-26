<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

use Sellacious\SEO\SeoFactory;

// No direct access.
defined('_JEXEC') or die;

JFormHelper::loadFieldClass('List');

/**
 * Form field class for URL contexts
 *
 * @since   2.4.6
 */
class DistymanSeoFormFieldContexts extends JFormFieldList
{
	/**
	 * The field type.
	 *
	 * @var   string
	 *
	 * @since   2.4.6
	 */
	protected $type = 'Contexts';

	/**
	 * Method to get the field options.
	 *
	 * @return  array  The field option objects.
	 *
	 * @since   2.4.6
	 */
	protected function getOptions()
	{
		$options  = [];
		$indexers = SeoFactory::getIndexers();

		foreach ($indexers as $name => $ignored)
		{
			$indexer = SeoFactory::getIndexer($name);

			$options[] = JHtml::_('select.option', $indexer->getKey(), $indexer->getLabel());
		}

		return array_merge(parent::getOptions(), $options);
	}
}
