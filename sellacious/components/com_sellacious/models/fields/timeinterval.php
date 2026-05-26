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
 * Form Field class for Time Interval or time period selection.
 *
 * @since   1.2.0
 */
class JFormFieldTimeInterval extends JFormField
{
	/**
	 * The field type
	 *
	 * @var  string
	 *
	 * @since   1.2.0
	 */
	protected $type = 'TimeInterval';

	/**
	 * Name of the layout being used to render the field
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $layout = 'sellacious.form.field.timeinterval.default';

	/**
	 * Method to get the data to be passed to the layout for rendering.
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getLayoutData()
	{
		$data          = parent::getLayoutData();
		$data['value'] = implode(' ', (array) $this->value);

		if (!preg_match('/^([1-9]\d*) (minute|hour|day)s?$/i', $data['value']))
		{
			$data['value'] = '1 day';
		}

		$data['periods'] = (string) $this->element['periods'];

		return $data;
	}
}
