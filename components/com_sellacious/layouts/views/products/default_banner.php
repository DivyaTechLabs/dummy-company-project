<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;

$config          = ConfigHelper::getInstance('com_sellacious');
$catId           = $this->state->get('filter.category_id');
$catBannerH      = $config->getInt('category_banner_height', 300);
$showBannerScope = $this->helper->category->getCategoryParam($catId, 'category_banner_config');
$catTitle        = $this->helper->category->getItem($catId)->title;
$showBanner      = $config->getBool('show_category_banner');

if ($showBannerScope == 'category')
{
	$showBanner = $this->helper->category->getCategoryParam($catId, 'banners_on_product_listing');
}

if ($catId > 1 && $showBanner)
{
	try
	{
		$banners = $this->helper->category->getBanners($catId, false);

		if ($banners)
		{
			$this->viewOpts->set('banner.primary', reset($banners));
			$this->viewOpts->set('banner.banners', $banners);
			$this->viewOpts->set('banner.category_title', $catTitle);
			$this->viewOpts->set('banner.style', array('min-height' => $catBannerH . 'px'));
		}
	}
	catch (Exception $e)
	{
	}
}
