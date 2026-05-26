<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access.
defined('_JEXEC') or die;

JFormHelper::loadFieldClass('List');

/**
 * Form field class for URL contexts
 *
 * @since   2.4.6
 */
class DistymanSeoFormFieldSitemapFiles extends JFormFieldList
{
	/**
	 * The field type.
	 *
	 * @var   string
	 *
	 * @since   2.4.6
	 */
	protected $type = 'SitemapFiles';

	/**
	 * Method to get the field options.
	 *
	 * @return  array  The field option objects.
	 *
	 * @since   2.4.6
	 */
	protected function getOptions()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('id, filename')
			->from('#__distyman_seo_sitemaps')
			->where('expired = 0');

		$files = $db->setQuery($query)->loadObjectList();

		$options = [];

		foreach ($files as $file)
		{
			$option = new stdClass;

			$option->text  = $file->filename;
			$option->value = $file->id;

			$options[] = $option;
		}

		return array_merge(parent::getOptions(), $options);
	}
}
