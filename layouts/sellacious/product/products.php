<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Product
 * @subpackage  Layout
 *
 * @copyright   Copyright (C) 2005 - 2019 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Config\Config;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Image\ImageHelper;
use Sellacious\Media\Image\ResizeImage;
use Sellacious\Price\PriceHelper;
use Sellacious\Product;

/**
 * @var  Registry    $params
 * @var  string      $context
 * @var  Config      $config
 * @var  stdClass[]  $items
 */
$app       = JFactory::getApplication();
$config    = ConfigHelper::getInstance('com_sellacious');
$helper    = SellaciousHelper::getInstance();
$splCatId  = $params->get('splcategory');
$showBadge = count(array_intersect((array) $context, (array) $config->get('splcategory_badge_display')));
$products  = array();

foreach ($items as $item)
{
	/** @var  mixed  $item */
	$item->css_class = array();
	$item->spl_badge = null;

	$sCatId = null;

	// If a fixed standout is needed, it should set the relevant standout category id
	// If NO standout is needed, it should set boolean 'false' value
	if ($params->get('standout_special_category'))
	{
		if (is_numeric($splCatId))
		{
			$sCatId = $splCatId;
		}
		elseif (is_array($item->spl_category))
		{
			$sCatId = key($item->spl_category);
		}

		if ($sCatId)
		{
			$item->css_class[] = 'spl-cat-' . $sCatId;
		}
	}

	if ($showBadge && $sCatId)
	{
		$splCat       = $helper->splCategory->getItem($sCatId);
		$splCatParams = new Registry($splCat->params);
		$badgeOptions = $splCatParams->get('badge.options', 'icon');
		$badgeText    = $splCatParams->get('badge.text');
		$badge        = ImageHelper::getImage('splcategories', $sCatId, 'badge');

		if ($badgeOptions === 'icon' && $badge)
		{
			$item->spl_badge = $badge->getUrl();
		}
		elseif ($badgeOptions === 'text' && $badgeText)
		{
			$item->spl_badge_text       = $badgeText;
			$item->spl_badge_text_style = '';

			$color = $splCatParams->get('badge.styles.color');

			if ($color)
			{
				$item->spl_badge_text_style = 'color: ' . $color . ';';
			}
		}
	}

	$pObj   = new Product($item->product_id, $item->variant_id, $item->seller_uid);
	$images = $pObj->getProductImages();

	if (!$images)
	{
		$images[] = ImageHelper::getBlank('products', 'images');
	}

	foreach ($images as $image)
	{
		$item->orImages[] = $image->getUrl();
		$item->images[]   = $image->getResized(250, 250, 100, ResizeImage::RESIZE_EXACT_HEIGHT)->getUrl();
		$item->thumbs[]   = $image->getResized(50, 50, 100, ResizeImage::RESIZE_EXACT_HEIGHT)->getUrl();
	}

	$item->product_features = (array) $item->product_features;

	$categoryId = $app->input->get('category_id', 0);

	$item->url            = JRoute::_('index.php?option=com_sellacious&view=product&p=' . $item->code, false);
	$item->nofollow       = $helper->category->noFollowProducts($categoryId) ? 'nofollow' : null;
	$item->b64text_mobile = $helper->media->writeText($item->seller_mobile, 2, true);
	$item->b64text_email  = $helper->media->writeText($item->seller_email, 2, true);
	$item->compare_allow  = $helper->product->isComparable($item->id);

	$priceHandler  = PriceHelper::getHandler($item->pricing_type);

	$priceHandler->renderVueLayout();

	if ($item->pricing_type === 'queryform')
	{
		JHtml::_('stylesheet', 'sellacious/product.price-queryform.css', array('relative' => true, 'version' => S_VERSION_CORE));
	}

	$stock  = $item->stock_capacity;
	$minQty = $item->quantity_min;

	$checkoutForm = $helper->cart->getCheckoutForm(false, 'products', $item->code);

	$item->checkout_form = $checkoutForm ? 1 : 0;

	$quantityTitle   = $helper->product->getQuantityTitle($item->product_id, array(), $pObj->get('params'), JText::_('COM_SELLACIOUS_PRODUCTS_QUANTITY'));
	$item->qty_title = $quantityTitle . ': ';

	if (isset($item->display_price) && $config->getInt('product_price_display_qty_label_list') === 1)
	{
		$item->display_price .= '/' . $quantityTitle;
	}

	$products[] = $item;
}
