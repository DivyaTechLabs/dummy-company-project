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

echo $this->app->getUserState('com_sellacioustemplates.preview');

// Remove from session as already used
$this->app->setUserState($this->_option . '.preview', null);
$this->app->setUserState($this->_option . '.preview_context', null);
