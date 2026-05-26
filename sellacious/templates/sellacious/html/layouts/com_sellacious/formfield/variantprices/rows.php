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

/** @var  stdClass  $displayData */
$formfield = $displayData;

$layout  = 'com_sellacious.formfield.variantprices.rowtemplate';
$options = array('client' => 2, 'debug' => 0);

foreach ($formfield->variants as $variant)
{
	$formfield->variant = $variant;

	echo JLayoutHelper::render($layout, $formfield, '', $options);
}

