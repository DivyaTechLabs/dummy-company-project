<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

require_once JPATH_BASE . '/includes/defines.php';
require_once JPATH_BASE . '/includes/framework.php';
require_once JPATH_BASE . '/includes/libraries/application.php';
require_once JPATH_BASE . '/includes/libraries/router.php';
require_once JPATH_BASE . '/includes/libraries/menu.php';

// Load this already to avoid loading from Joomla CMS, we want to skip unrecognised plugins
require_once JPATH_BASE . '/includes/libraries/PluginHelper.php';

// Load this to use Sellacious include paths
require_once JPATH_BASE . '/libraries/joomla/src/CMS/Layout/FileLayout.php';
