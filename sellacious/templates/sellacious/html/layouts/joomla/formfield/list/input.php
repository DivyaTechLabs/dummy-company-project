<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var  array  $displayData */
$field        = (object) $displayData;
$fieldOptions = (array) $field->options;

$options = array();

if ($fieldOptions)
{
	foreach ($fieldOptions as $option)
	{
		$options[] = JHtml::_('select.option', $option->value, $option->text);
	}
}

$attr = '';

// Initialize some field attributes.
$attr .= !empty($field->class) ? ' class="' . $field->class . '"' : '';
$attr .= !empty($field->size) ? ' size="' . $field->size . '"' : '';
$attr .= $field->multiple ? ' multiple' : '';
$attr .= $field->required ? ' required aria-required="true"' : '';
$attr .= $field->autofocus ? ' autofocus' : '';
$attr .= $field->onchange ? ' onchange="' . $field->onchange . '"' : '';

$listoptions                   = array();
$listoptions['option.key']     = 'value';
$listoptions['option.text']    = 'text';
$listoptions['list.select']    = $field->value;
$listoptions['id']             = $field->id;
$listoptions['list.translate'] = false;
$listoptions['option.attr']    = 'optionattr';
$listoptions['list.attr']      = trim($attr);

echo JHtml::_('select.genericlist', $options, $field->name, $listoptions);
