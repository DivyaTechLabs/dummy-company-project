<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access.
defined('_JEXEC') or die;

JFormHelper::loadFieldClass('List');

/**
 * Form Field class
 *
 * @since   2.5.3
 */
class JFormFieldAjaxSelect extends JFormFieldList
{
	/**
	 * The field type.
	 *
	 * @var   string
	 *
	 * @since   2.5.3
	 */
	protected $type = 'Ajaxselect';

	/**
	 * @var  string
	 *
	 * @since   2.5.3
	 */
	protected $ajaxUrl = null;

	/**
	 * @var  string
	 *
	 * @since   2.5.3
	 */
	protected $infoUrl = null;

	/**
	 * Name of the layout being used to render the field
	 *
	 * @var    string
	 *
	 * @since  2.5.3
	 */
	protected $layout = 'com_distyman_seo.formfield.ajaxselect';

	/**
	 * Method to attach a JForm object to the field.
	 *
	 * @param   SimpleXMLElement  $element  The SimpleXMLElement object representing the <field /> tag for the form field object.
	 * @param   mixed             $value    The form field value to validate.
	 * @param   string            $group    The field name group control value.
	 *
	 * @return  boolean  True on success.
	 *
	 * @since   2.5.3
	 */
	public function setup(SimpleXMLElement $element, $value, $group = null)
	{
		if (!parent::setup($element, $value, $group))
		{
			return false;
		}

		$this->ajaxUrl = (string) $this->element['ajax_url'];
		$this->infoUrl = (string) $this->element['info_url'];

		return true;
	}

	/**
	 * Method to get the field input markup.
	 *
	 * @return  string  The field input markup.
	 *
	 * @throws  Exception
	 *
	 * @since    2.5.3
	 */
	protected function getInput()
	{
		if (empty($this->ajaxUrl) || empty($this->infoUrl))
		{
			return '<div class="alert alert-warning margin-top-5">' . JText::_('COM_DISTYMAN_SEO_FIELD_AJAXSELECT_INVALID_URL') . '</div>';
		}

		JHtml::_('jquery.framework');
		JHtml::_('ctech.select2');

		JHtml::_('script', (string) $this->element['js'], array('version' => S_VERSION_CORE, 'relative' => true));

		$renderer = $this->getRenderer($this->layout);
		$renderer->addIncludePaths(JPATH_SITE . '/components/com_distyman_seo/layouts');

		return $renderer->render($this->getLayoutData());
	}

	/**
	 * Method to get the data to be passed to the layout for rendering.
	 *
	 * @return  array
	 *
	 * @since   2.5.3
	 */
	protected function getLayoutData()
	{
		$data = parent::getLayoutData();

		$data['ajaxUrl'] = $this->ajaxUrl;
		$data['infoUrl'] = $this->infoUrl;
		$data['options'] = $this->getOptions();

		return $data;
	}
}
