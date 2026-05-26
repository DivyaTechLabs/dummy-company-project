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
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Media\Image\ImageHelper;

/** @var  stdClass  $displayData */
$helper = SellaciousHelper::getInstance();
$data   = new Registry($displayData);
$me     = JFactory::getUser();

$variants  = $data->get('variants', array());
$productId = $data->get('product_id', 0);
$sellerUid = $data->get('seller_uid', 0);

if (!empty($variants))
{
	$allowed      = AccessHelper::getAllowed('com_sellacious', $me->id);
	$prices       = $data->get('prices', array());
	$price_mods   = is_array($prices) ? ArrayHelper::getColumn($prices, 'variant_id', 'price_mod') : array();
	$mod_percents = is_array($prices) ? ArrayHelper::getColumn($prices, 'variant_id', 'price_mod_perc') : array();
	$product      = $helper->product->getItem($productId);

	foreach ($variants as $i => $variant)
	{
		$image = ImageHelper::getImage('variants', $variant['id']);

		$variant['image']    = $image ? $image->getUrl() : ImageHelper::getBlank('variants')->getUrl();
		$variant['price']    = ArrayHelper::getValue($price_mods, $variant['id'], 0);
		$variant['price_pc'] = ArrayHelper::getValue($mod_percents, $variant['id'], 0);

		// todo: Decouple this access check from layout, probably move to a helper function
		$isOwner        = $helper->variant->isOwner($me->id, $variant['id']);
		$allowCreate    = $allowed->get('variant.create');
		$allowEdit      = $allowed->get('variant.edit') || ($isOwner && $allowed->get('variant.edit.own'));
		$allowDelete    = $allowed->get('variant.delete') || ($isOwner && $allowed->get('variant.delete.own'));
		$allowEditState = $allowed->get('variant.edit.state');

		$data = new stdClass;

		$variant['product_title'] = $product->title;
		$variant['product_sku']   = $product->local_sku;
		$data->variant            = $variant;
		$data->seller_uid         = $sellerUid;
		$data->allow_edit         = $allowEdit;
		$data->allow_create       = $allowCreate;
		$data->allow_delete       = $allowDelete;
		$data->allow_edit_state   = $allowEditState;

		echo JLayoutHelper::render('com_sellacious.product.variant.row', $data);
	}
}
