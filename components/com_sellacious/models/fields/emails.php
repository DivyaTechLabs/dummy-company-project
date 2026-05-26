<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

/**
 * @class  SellaciousFormFieldEmail
 *
 * @since  2.4.0
 */
class SellaciousFormFieldEmails extends JFormField
{
	/**
	 * Name of the layout being used to render the field
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $layout = 'sellacious.formfield.emails.default';

	/**
	 * Method to get the data to be passed to the layout for rendering
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getLayoutData()
	{
		$data = parent::getLayoutData();

		$data['value'] = isset($data['value']) && is_array($data['value']) ? array_values($data['value']) : array();

		return $data;
	}
}
