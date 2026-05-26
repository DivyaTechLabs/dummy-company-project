<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
defined('_JEXEC') or die;

JFormHelper::loadFieldClass('Text');

/**
 * Form Field class for user account number input
 *
 * @since   2.4.4
 */
class JFormFieldAccountNumber extends JFormFieldText
{
	/**
	 * The field type
	 *
	 * @var   string
	 *
	 * @since   2.4.4
	 */
	protected $type = 'AccountNumber';

	/**
	 * Method to get the field input markup.
	 *
	 * @return  string  The field input markup.
	 *
	 * @since   2.4.4
	 */
	protected function getInput()
	{
		$input  = parent::getInput();
		$userId = (int) $this->element['userId'];
		$data   = ['input' => $input, 'userId' => $userId];

		return $this->getRenderer('com_sellacious.fields.accountnumber')->render($data);
	}
}
