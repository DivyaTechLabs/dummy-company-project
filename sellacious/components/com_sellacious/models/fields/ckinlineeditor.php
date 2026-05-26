<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access.
defined('_JEXEC') or die;

/**
 * Form Field class for CKInlinEditor.
 * Provides an input field for inline wysiwyg editor
 *
 * @since   1.7.0
 */
class JFormFieldCkInlineEditor extends JFormFieldHidden
{
	/**
	 * The form field type.
	 *
	 * @var    string
	 * @since  1.7.0
	 */
	public $type = 'ckInlineEditor';

	/**
	 * Method to get the field input markup.
	 *
	 * @return  string  The field input markup.
	 *
	 * @since   1.7.0
	 */
	protected function getInput()
	{
		$input = parent::getInput();

		$value = $this->value;
		$html  = '<div id="'. $this->id . '_editor">' . $value . '</div>' . $input;

		JHtml::_('jquery.framework');
		JHtml::_('script', 'com_sellacious/plugin/ckeditor/ckeditor.js', array('version' => S_VERSION_CORE, 'relative' => true));

		$doc = JFactory::getDocument();
		$doc->addStyleDeclaration('
			div[contenteditable] {
			    outline: 1px solid blue;
			}
		');
		$doc->addScriptDeclaration("
			jQuery(document).ready(function () {
				let editor = document.getElementById('" . $this->id . "_editor');
				editor.setAttribute('contenteditable', true);

				CKEDITOR.inline('" . $this->id . "_editor', {
					extraPlugins: 'sourcedialog'
				});
			});
		");

		return $html;
	}
}
