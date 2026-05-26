<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

JFormHelper::loadFieldClass('Radio');

class JFormFieldShopruleMethod extends JFormFieldRadio
{
	/**
	 * The field type.
	 *
	 * @var   string
	 *
	 * @since   1.7.0
	 */
	protected $type = 'ShopruleMethod';

	/**
	 * Method to get a list of options for a list input.
	 *
	 * @return  array  An array of JHtml options.
	 *
	 * @since   1.7.0
	 */
	protected function getOptions()
	{
		$options = array();

		try
		{
			$skip = (string) $this->element['showall'] == 'false';

			$helper   = SellaciousHelper::getInstance();
			$handlers = $helper->shopRule->getHandlers($skip);
		}
		catch (Exception $e)
		{
			$handlers = array();
		}

		if (!$helper->access->check('shoprule.edit'))
		{
			$choices = array_filter(explode('|', (string) $this->element['choices']), 'strlen');
		}

		foreach ($handlers as $handler)
		{
			if (empty($choices) || in_array($handler->name, $choices))
			{
				$options[] = JHtml::_('select.option', $handler->name, JText::_($handler->title));
			}
		}

		return array_merge(parent::getOptions(), $options);
	}
}
