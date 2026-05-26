<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

JFormHelper::loadFieldClass('List');

/**
 * Form Field class
 *
 * @since   2.4.0
 */
class JFormFieldAutocomplete extends JFormFieldList
{
	/**
	 * The field type.
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'Autocomplete';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $ajaxUrl = null;

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $infoUrl = null;

	/**
	 * Name of the layout being used to render the field
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $layout = 'com_sellacious.formfield.autocomplete';

	/**
	 * Method to attach a JForm object to the field.
	 *
	 * @param   SimpleXMLElement  $element  The SimpleXMLElement object representing the <field /> tag for the form field object.
	 * @param   mixed             $value    The form field value to validate.
	 * @param   string            $group    The field name group control value.
	 *
	 * @return  boolean  True on success.
	 *
	 * @since   2.4.0
	 */
	public function setup(SimpleXMLElement $element, $value, $group = null)
	{
		if (!parent::setup($element, $value, $group))
		{
			return false;
		}

		$this->ajaxUrl = (string) $this->element['ajax_url'];
		$this->infoUrl = (string) $this->element['info_url'];

		$this->layoutComponent = (string) $this->element['layout_component'] ?: 'com_sellacious';

		return true;
	}

	/**
	 * Method to get the field input markup.
	 *
	 * @return  string  The field input markup.
	 *
	 * @throws  Exception
	 *
	 * @since    2.4.0
	 */
	protected function getInput()
	{
		if (empty($this->ajaxUrl) || empty($this->infoUrl))
		{
			return '<div class="alert alert-warning margin-top-5">' . JText::_('COM_SELLACIOUS_FIELD_AUTOCOMPLETE_INVALID_URL') . '</div>';
		}

		JHtml::_('jquery.framework');

		if (!JFactory::getApplication()->isClient('sellacious'))
		{
			JHtml::_('ctech.select2');
		}

		JHtml::_('script', 'com_sellacious/field.autocomplete.js', array('version' => S_VERSION_CORE, 'relative' => true));

		if (is_array($this->value))
		{
			$this->value = implode(',', $this->value);
		}

		$renderer = $this->getRenderer($this->layout);
		$renderer->addIncludePaths(JPATH_SITE . '/components/com_sellacious/layouts');

		return $renderer->render($this->getLayoutData());
	}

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

		$data['ajaxUrl'] = $this->ajaxUrl;
		$data['infoUrl'] = $this->infoUrl;
		$data['limit']   = (string) $this->element['limit'] === '' ? 10 : (int) $this->element['limit'];
		$data['options'] = $this->getOptions();

		return $data;
	}

	/**
	 * Get the renderer
	 *
	 * @param   string  $layoutId  Id to load
	 *
	 * @return  FileLayout
	 *
	 * @since   2.4.0
	 */
	protected function getRenderer($layoutId = 'default')
	{
		$renderer = parent::getRenderer($layoutId);

		$renderer->setComponent($this->layoutComponent);

		return $renderer;
	}

	/**
	 * Get input field name
	 *
	 * @param   string  $fieldName
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getName($fieldName)
	{
		// Prevent names from appending [] for multiple
		$old            = $this->multiple;
		$this->multiple = false;
		$name           = parent::getName($fieldName);
		$this->multiple = $old;

		return $name;
	}
}
