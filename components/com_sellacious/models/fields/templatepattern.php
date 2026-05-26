<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die;

use Joomla\Event\Event;
use Sellacious\Template\AbstractTemplate;

JFormHelper::loadFieldClass('Text');

/**
 * Form Field class.
 *
 * @since   2.4.0
 */
class JFormFieldTemplatePattern extends JFormFieldText
{
	/**
	 * The field type.
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'TemplatePattern';

	/**
	 * Name of the layout that will render the details of template variables
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $variablesLayout = 'sellacious.form.field.templatepattern.variables';

	/**
	 * Method to get the data to be passed to the layout for rendering.
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getLayoutData()
	{
		$data = parent::getLayoutData();

		$labelData = ['variables' => []];
		$className = (string) $this->element['template_class'];

		if (strlen($className) && class_exists($className))
		{
			/** @var  AbstractTemplate $template */
			$template               = new $className(new Event(''));
			$labelData['variables'] = $template->getVariables();
		}

		$data['description'] .= $this->getRenderer($this->variablesLayout)->render($labelData);

		return $data;
	}
}
