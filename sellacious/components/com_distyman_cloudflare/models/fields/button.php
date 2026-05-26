<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */
// no direct access
use Joomla\CMS\Layout\FileLayout;

defined('_JEXEC') or die;

/**
 * Form field class for button
 *
 * @since  2.5.4
 */
class DistymanCloudflareFormFieldButton extends JFormField
{
	/**
	 * The form field type.
	 *
	 * @var    string
	 *
	 * @since  2.5.4
	 */
	protected $type = 'button';

	/**
	 * Name of the layout being used to render the field
	 *
	 * @var    string
	 *
	 * @since  2.5.4
	 */
	protected $layout = 'com_distiman_cloudflare.form.field.button';

	/**
	 * Alert message that will appear below radio switch
	 *
	 * @var    string
	 *
	 * @since  2.5.4
	 */
	protected $message = '';

	/**
	 * Button label
	 *
	 * @var    string
	 *
	 * @since  2.5.4
	 */
	protected $btnLabel = '';

	/**
	 * Message that will appear on confirm box
	 *
	 * @var    string
	 *
	 * @since  2.5.4
	 */
	protected $confirmMsg = '';

	/**
	 * Url on which button will submit form
	 *
	 * @var    string
	 *
	 * @since  2.5.4
	 */
	protected $taskUrl = 'index.php';

	/**
	 * Get the renderer
	 *
	 * @param   string  $layoutId  Id to load
	 *
	 * @return  FileLayout
	 *
	 * @since   2.5.4
	 */
	protected function getRenderer($layoutId = 'default')
	{
		$renderer = parent::getRenderer($layoutId);

		$renderer->setComponent('com_distyman_cloudflare');

		return $renderer;
	}

	/**
	 * Method to set certain otherwise inaccessible properties of the form field object.
	 *
	 * @param   string  $name   The property name for which to set the value.
	 * @param   mixed   $value  The value of the property.
	 *
	 * @return  void
	 *
	 * @since   2.5.4
	 */
	public function __set($name, $value)
	{
		switch ($name)
		{
			case 'message':
			case 'btnLabel':
			case 'taskUrl':
			case 'confirmMsg':
				$this->$name = (string) $value;
				break;

			default:
				parent::__set($name, $value);
		}
	}

	/**
	 * Method to get certain otherwise inaccessible properties of the form field object.
	 *
	 * @return  mixed
	 *
	 * @since   2.5.4
	 */
	public function __get($name)
	{
		switch ($name)
		{
			case 'message':
			case 'btnLabel':
			case 'taskUrl':
			case 'confirmMsg':
				return $this->$name;

			default:
				return parent::__get($name);
		}
	}

	/**
	 * Method to attach a JForm object to the field.
	 *
	 * @param   SimpleXMLElement  $element  The SimpleXMLElement object representing the `<field>` tag for the form field object.
	 * @param   mixed             $value    The form field value to validate.
	 * @param   string            $group    The field name group control value. This acts as as an array container for the field.
	 *                                      For example if the field has name="foo" and the group value is set to "bar" then the
	 *                                      full field name would end up being "bar[foo]".
	 *
	 * @return  boolean  True on success
	 *
	 * @since   2.5.4
	 */
	public function setup(SimpleXMLElement $element, $value, $group = null)
	{
		$setup = parent::setup($element, $value, $group);

		if ($setup)
		{
			$this->__set('message', $element['message']);
			$this->__set('btnLabel', $element['btnLabel']);
			$this->__set('taskUrl', $element['taskUrl']);
			$this->__set('confirmMsg', $element['confirmMsg']);
		}

		return $setup;
	}
}
