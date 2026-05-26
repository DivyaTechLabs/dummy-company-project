<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Distyman\CDN\Cloudflare\CloudflareHelper;
use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

jimport('sellacious.loader');

$helper    = SellaciousHelper::getInstance();
$config    = ConfigHelper::getInstance('com_sellacious');
$isAllowed = AccessHelper::allow('app.manage');

$showCopyright = $config->get('copyright_information.show_copyright_text', 0);
$copyright     = $config->get('copyright_information.copyright_text', '');
$license       = $helper->core->getLicense();

if (JComponentHelper::isEnabled('com_distyman_cloudflare'))
{
	$canConnect    = CloudflareHelper::canConnect();
	$devModeOn     = CloudflareHelper::isDevModeOn();
	$proxyDisabled = CloudflareHelper::isProxyDisabled();

	$devModeLastRefreshedAt = $devModeOn ? CloudflareHelper::getDevModeLastRefreshedAt() : null;
	$proxyLastRefreshedAt   = $proxyDisabled ? CloudflareHelper::getProxyLastRefreshedAt() : null;
}

// Get site template
$tpl   = array('list.select' => 'a.template, a.title', 'list.from' => '#__template_styles', 'client_id' => '0', 'home' => 1);
$style = $helper->config->loadObject($tpl);
$style = is_object($style) ? sprintf('%s (%s)', $style->template, $style->title) : 'NA';

$license->set('template', $style);
unset($tpl, $style);

/** @var  Registry $params */
require JModuleHelper::getLayoutPath('mod_footer', $isAllowed ? 'default_auto' : 'default_basic');
