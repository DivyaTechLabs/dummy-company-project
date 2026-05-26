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

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Image\ImageHelper;
use Sellacious\Media\Image\ResizeImage;
use Sellacious\Product;

/**
 * View class for a list of products
 *
 * @since  2.4.0
 */
class SellaciousViewProducts extends SellaciousView
{
	/**
	 * @var  JObject
	 *
	 * @since  2.4.0
	 */
	protected $state;

	/**
	 * @var  stdClass[]
	 *
	 * @since  2.4.0
	 */
	protected $items;

	/**
	 * @var  int
	 *
	 * @since  2.4.0
	 */
	protected $total;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  The sub-layout
	 *
	 * @return  mixed
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function display($tpl = null)
	{
		$this->state = $this->get('State');

		if ($this->getLayout() === 'total')
		{
			$this->total = (int) $this->get('Total');
		}
		else
		{
			$this->items = $this->get('Items');
		}

		if (count($errors = $this->get('Errors')))
		{
			foreach ($errors as $error)
			{
				$this->app->enqueueMessage($error, 'error');
			}

			echo new JResponseJson(null, 'Request failed', true);

			jexit();
		}

		if ($this->getLayout() === 'total')
		{
			$resp = array('total' => $this->total);
		}
		else
		{
			$resp = array('items' => $this->processList());
		}

		header('Content-Type: application/json');

		echo new JResponseJson($resp);

		jexit();
	}

	/**
	 * Process records to send
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function processList()
	{
		$helper    = SellaciousHelper::getInstance();
		$config    = ConfigHelper::getInstance('com_sellacious');
		$splCatId  = null;
		$showBadge = in_array('products', (array) $config->get('splcategory_badge_display'));
		$products  = array();

		foreach ($this->items as $item)
		{
			/** @var  mixed  $item */
			$item->css_class = array();
			$item->spl_badge = null;

			$sCatId = null;

			// If a fixed standout is needed, it should set the relevant standout category id
			// If NO standout is needed, it should set boolean 'false' value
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

			$categoryId = key($item->category);

			$item->url              = JRoute::_('index.php?option=com_sellacious&view=product&p=' . $item->code, false);
			$item->nofollow         = $helper->category->noFollowProducts($categoryId) ? 'nofollow' : null;
			$item->b64text_mobile   = $helper->media->writeText($item->seller_mobile, 2, true);
			$item->b64text_email    = $helper->media->writeText($item->seller_email, 2, true);
			$item->checkout_form    = (bool) $helper->cart->getCheckoutForm(false, 'products', $item->code);
			$item->compare_allow    = $helper->product->isComparable($item->id);
			$item->product_features = (array) $item->product_features;

			$quantityTitle   = $helper->product->getQuantityTitle($item->product_id, array(), $pObj->get('params'), JText::_('COM_SELLACIOUS_PRODUCTS_QUANTITY'));
			$item->qty_title = $quantityTitle . ': ';

			if (isset($item->display_price) && $config->getInt('product_price_display_qty_label_list') === 1)
			{
				$item->display_price .= '/' . $quantityTitle;
			}

			$products[] = $item;
		}

		return $products;
	}
}
