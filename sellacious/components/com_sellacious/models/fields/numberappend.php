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

JFormHelper::loadFieldClass('Number');

/**
 * Form field class
 *
 * @since   2.4.0
 */
class JFormFieldNumberAppend extends JFormFieldNumber
{
	/**
	 * The field type
	 *
	 * @var	  string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'NumberAppend';

	/**
	 * Method to get the field input markup
	 *
	 * @return  string  The field input markup
	 *
	 * @since   2.4.0
	 */
	protected function getInput()
	{
		$this->class .= ' pull-left';
		$appendType  = (string) $this->element['append_type'] === 'label' ? 'label' : 'span';

		$input  = parent::getInput();
		$text   = JText::_((string) $this->element['append_text']);
		$append = '';

		if ($text)
		{
			$append = $appendType === 'label'
				? '<label class="btn btn-default disabled">' . $text . '</label>'
				: '<span class="number-append">' . $text . '</span>';
		}

		return $input . $append;
	}
}
