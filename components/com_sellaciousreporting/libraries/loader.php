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
JLoader::registerNamespace('Sellacious', __DIR__ . '/src', false, false, 'psr4');
JLoader::registerPrefix('Sellacious', __DIR__);

$lang = JFactory::getLanguage();

$lang->load('lib_report', __DIR__ . '/language');
$lang->load('lib_report', JPATH_BASE . '/language');
