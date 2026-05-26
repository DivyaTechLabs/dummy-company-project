<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

// Include the syndicate functions only once
require_once __DIR__ . '/helper.php';

// Get the breadcrumbs
/** @var  \Joomla\Registry\Registry  $params */
$list  = ModBreadCrumbsHelper::getList($params);
$count = count($list);

// Set the default separator
$moduleclass_sfx = htmlspecialchars($params->get('moduleclass_sfx'));

$layout = JModuleHelper::getLayoutPath('mod_breadcrumbs', $params->get('layout', 'default'));

require $layout;
