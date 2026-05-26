<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

$data = array(
	'name'      => $this->getName(),
	'state'     => $this->state,
	'item'      => $this->item,
	'form'      => $this->form,
	'multipart' => true
);

$options = array(
	'client' => 2,
	'debug'  => 0,
);

JText::script('COM_DISTYMAN_SEO_BUTTON_BUILD_URL_INDEX_LABEL');
JText::script('COM_DISTYMAN_SEO_BUTTON_BUILDING_URL_INDEX_LABEL');
JText::script('COM_DISTYMAN_SEO_BUTTON_GENERATE_SITEMAP_LABEL');
JText::script('COM_DISTYMAN_SEO_BUTTON_GENERATING_SITEMAP_LABEL');
JText::script('COM_DISTYMAN_SEO_STAGING_MODE_SWITCH_ALERT');
JText::script('COM_DISTYMAN_SEO_PRODUCTION_MODE_SWITCH_ALERT');

JHtml::_('jquery.framework');
JHtml::_('ctech.alert');
JHtml::_('script', 'com_distyman_seo/view.config.js', array('version' => S_VERSION_CORE, 'relative' => true));

echo JLayoutHelper::render('com_sellacious.view.edittabs', $data, '', $options);
