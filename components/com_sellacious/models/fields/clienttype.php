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

JFormHelper::loadFieldClass('List');

/**
 * Form field class for available client type
 *
 * @since   1.2.0
 */
class JFormFieldClientType extends JFormFieldList
{
	/**
	 * The field type.
	 *
	 * @var  string
	 *
	 * @since   1.2.0
	 */
	protected $type = 'ClientType';

	/**
	 * Method to get a list of options for a list input.
	 *
	 * @return  array  An array of JHtml options.
	 *
	 * @since   1.2.0
	 */
	protected function getOptions()
	{
		try
		{
			$helper   = SellaciousHelper::getInstance();
			$catTypes = $helper->client->getTypes();

			return array_merge(parent::getOptions(), $catTypes);
		}
		catch (Exception $e)
		{
			return parent::getOptions();
		}
	}
}
