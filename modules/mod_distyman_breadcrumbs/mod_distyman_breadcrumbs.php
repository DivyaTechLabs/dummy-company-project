<?php
/**
 * @version     2.6.2
 * @package     Distyman Breadcrumb module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

// Include the breadcrumbs functions only once
JLoader::register('ModDistymanBreadCrumbsHelper', __DIR__ . '/helper.php');

// Get the breadcrumbs
$list  = ModDistymanBreadCrumbsHelper::getList($params);
$count = count($list);

// Set the default separator
$separator = ModDistymanBreadCrumbsHelper::setSeparator($params->get('separator'));
$moduleclass_sfx = htmlspecialchars($params->get('moduleclass_sfx', ''), ENT_COMPAT, 'UTF-8');

require JModuleHelper::getLayoutPath('mod_distyman_breadcrumbs', $params->get('layout', 'default'));
