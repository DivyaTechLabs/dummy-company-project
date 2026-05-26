<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

JFormHelper::loadFieldClass('list');

class JFormFieldFileTypes extends JFormFieldList
{
	/**
	 * The field type.
	 *
	 * @var		string
	 */
	protected $type = 'FileTypes';

	/**
	 * Method to get a list of options for a list input.
	 *
	 * @return	array		An array of JHtml options.
	 */
	protected function getOptions()
	{
		$types = array(
			'jpg'  => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_JPG'),
			'png'  => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_PNG'),
			'gif'  => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_GIF'),
			'tif'  => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_TIF'),
			'tiff' => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_TIFF'),
			'pdf'  => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_PDF'),
			'doc'  => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_DOC'),
			'docx' => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_DOCX'),
			'xls'  => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_XLS'),
			'xlsx' => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_XLSX'),
			'rtf'  => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_RTF'),
			'txt'  => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_TXT'),
			'zip'  => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_ZIP'),
			'rar'  => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_RAR'),
			'7z'   => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_7Z'),
			'tar'  => JText::_('COM_SELLACIOUS_FILE_TYPE_EXT_TAR'),
		);

		$options = array();

		foreach ($types as $ext => $name)
		{
			$options[] = JHtml::_('select.option', $ext, $name);
		}

		$options = array_merge(parent::getOptions(), $options);

		return $options;
	}
}
