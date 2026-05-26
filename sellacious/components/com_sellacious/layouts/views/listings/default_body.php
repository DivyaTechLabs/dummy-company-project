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

use Joomla\String\StringHelper;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Image\ImageHelper;
use Sellacious\Media\Image\ResizeImage;
use Sellacious\Price\PriceHelper;
use Sellacious\Product;

/** @var  SellaciousViewListings $this */
JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('ctech.clipboardjs');

JHtml::_('stylesheet', 'com_sellacious/view.products.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/view.products.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/plugin/jquery.iframe-drawer.js', array('version' => S_VERSION_CORE, 'relative' => true));

$listOrder  = $this->escape($this->state->get('list.ordering'));
$listDirn   = $this->escape($this->state->get('list.direction'));
$ordering   = ($listOrder == 'a.ordering');
$saveOrder  = ($listOrder == 'a.ordering' && strtolower($listDirn) == 'asc');
$c_currency = $this->helper->currency->current('code_3');
$g_currency = $this->helper->currency->getGlobal('code_3');

$config = ConfigHelper::getInstance('com_sellacious');

$multi_seller         = $config->get('multi_seller', 0);
$multi_variant        = $config->get('multi_variant', 0);
$free_listing         = $config->get('free_listing');
$stock_in_catalogue   = $config->get('show_stock_in_catalogue', 1);
$ratings_in_catalogue = $config->get('show_ratings_in_catalogue', 1);
$orders_in_catalogue  = $config->get('show_orders_in_catalogue', 1);
$show_button_code     = $config->get('show_btn_code_in_catalogue', 1);
$show_product_detail  = $config->get('product_detail_page', 0);

$uniqueFields = $this->helper->product->getAllowedUniqueFields(true);

$me    = JFactory::getUser();
$icons = array(
	'physical'   => 'fa fa-cube',
	'electronic' => 'fa fa-download',
	'package'    => 'fa fa-cubes',
);

$canDo = AccessHelper::getAllowed('com_sellacious');

$e4all = $canDo->get('listing.edit');
$e4own = $canDo->get('listing.edit.product.own');
$e4slr = $canDo->get('listing.edit.own');

$c4all = $canDo->get('listing.edit.state');
$c4own = $canDo->get('listing.edit.state.product.own');
$c4slr = $canDo->get('listing.edit.state.own');

$d4all = $canDo->get('listing.delete');
$d4own = $canDo->get('listing.delete.product.own');
$d4slr = $canDo->get('listing.delete.own');

$canApprove = $canDo->get('listing.approve') && $config->getBool('seller_listing_approve');

foreach ($this->items as $i => $item)
{
	$isOwner = $this->helper->product->isOwner($me->id, $item->product_id);
	$isSlr   = $me->id == $item->seller_uid;

	$canEdit   = $e4all || ($e4own && $isOwner) || ($e4slr && $isSlr);
	$canChange = $c4all || ($c4own && $isOwner) || ($c4slr && $isSlr);
	$canDelete = $d4all || ($d4own && $isOwner) || ($d4slr && $isSlr);

	$product = new Product($item->product_id, null, $item->seller_uid);
	$images  = $product->getProductImages();

	$thumb_urls = array();
	$big_urls   = array();

	if ($images)
	{
		foreach ($images as $image)
		{
			try
			{
				$thumb = $image->getResized(50, 50, 85, ResizeImage::RESIZE_FIT);
			}
			catch (Exception $e)
			{
				$thumb = $image;
			}
			array_push($thumb_urls, $thumb->getUrl());

			try
			{
				$big_image = $image->getResized(300, 300, 100, ResizeImage::RESIZE_EXACT_WIDTH);
			}
			catch (Exception $e)
			{
				$big_image = $image;
			}
			array_push($big_urls, $big_image->getUrl());
		}
	}
	else
	{
		$blank = ImageHelper::getBlank('com_sellacious/products', 'images');

		try
		{
			$thumb = $blank->getResized(50, 50, 85, ResizeImage::RESIZE_FIT);
		}
		catch (Exception $e)
		{
			$thumb = $blank;
		}

		$thumb_urls[] = $thumb->getUrl();

		try
		{
			$big_image = $blank->getResized(300, 300, 100, ResizeImage::RESIZE_EXACT_WIDTH);
		}
		catch (Exception $e)
		{
			$big_image = $blank;
		}

		$big_urls[] = $big_image->getUrl();
	}

	/** @note  JRoute::link() is not available until Joomla 3.9 or later */
	$site_url = trim(JUri::root(), '/') . '/index.php?option=com_sellacious&view=product&p=' . $item->code;
	$language = $this->helper->product->getLanguage($item->language);
	?>
	<tr role="row">
		<td class="nowrap center hidden-phone">
			<?php /* Any method using product_id:seller_uid can use this value. This is temporary workaround and should be improved */ ?>
			<label><input type="checkbox" name="cid[]" id="cb<?php echo $i ?>" class="checkbox style-0"
						  value="<?php echo $item->product_id ?>:<?php echo $item->seller_uid ?>" onclick="Joomla.isChecked(this.checked);"
					<?php echo $canChange || $canDelete || $canApprove ? '' : ' disabled="disabled"' ?>/>
				<span></span></label>
		</td>

		<td style="width:50px; padding:1px;" class="image-box" data-rollover="container">
			<span class="image-large bgrollover" style="background-image: url('<?php echo reset($big_urls); ?>')" data-rollover="<?php echo htmlspecialchars(json_encode($big_urls)); ?>"></span>
			<span class="image-small bgrollover" style="background-image: url('<?php echo reset($thumb_urls); ?>')" data-rollover="<?php echo htmlspecialchars(json_encode($thumb_urls)); ?>"></span>
		</td>

		<td class="product-editable">
			<span class="txt-color-red">&nbsp;<i class="<?php echo ArrayHelper::getValue($icons, $item->type, 'fa fa-cube') ?>"></i>&nbsp;</span>
			<?php
			if ($canEdit)
			{
				$edit_url = JRoute::_('index.php?option=com_sellacious&task=product.edit&id=' . $item->product_id . ':' . $item->seller_uid);

				echo JHtml::_('link', $edit_url, $this->escape($item->product_title), array('title' => $this->escape($item->product_title), 'class' => 'hasTooltip'));
			}
			else
			{
				echo $this->escape($item->product_title);
			}
			?>
			(<?php echo $item->code; ?>)
			<?php if ($show_product_detail == 1): ?>
				<span class="txt-color-red">&nbsp;
					<a target="_blank" class="hasTooltip" data-placement="right"
					   title="<?php echo JText::_('COM_SELLACIOUS_PRODUCT_LINK_FRONTEND_TIP'); ?>"
					   href="<?php echo isset($siteRoute) ? $siteRoute : $site_url; ?>"><i class="fa fa-external-link-square"></i></a>&nbsp;
				</span>
			<?php endif; ?>
			<br/>
			<span>
				<?php
				foreach ($uniqueFields as $key => $uniqueField):
					if (isset($item->$uniqueField) && $item->$uniqueField):
						echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_BARCODE_' . strtoupper($key));
						echo JText::sprintf(': <b>%s</b>', $this->escape($item->$uniqueField));
						echo '<br>';
					endif;
				endforeach;

				if (trim($item->local_sku) && !array_key_exists('local_sku', $uniqueFields)):
					echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_SKU');
					echo JText::sprintf(': <b>%s</b>', $this->escape(trim($item->local_sku)));
					echo '<br>';
				endif;
				?>
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_CATEGORY') ?>:
				<?php if ($pks = array_filter(explode(',', $item->category_ids))): ?>
					<?php
					try
					{
						$trees  = $this->helper->category->getTreeLevels($pks, true, 'b.title', $item->language);
						$states = $this->helper->category->getTreeLevels($pks, true, 'b.state');

						foreach ($trees as $key => $tree):
							$active      = array_pop($states[$key]);
							$activeClass = $active ? '' : 'text-inactive';
							?><label class="label capsule text-normal <?php echo $activeClass?>"><?php echo implode(' / ', $tree); ?> </label><wbr><?php
						endforeach;
					}
					catch (Exception $e)
					{
						foreach ($item->category_titles as $categoryTitle):
							?><label class="label capsule text-normal">.../ <?php echo $categoryTitle; ?> </label><wbr><?php
						endforeach;
					}
					?>
				<?php else: ?>
					<label class="label capsule text-normal label-info"><?php echo JText::_('COM_SELLACIOUS_PRODUCTS_CATEGORY_NONE') ?> </label>
				<?php endif; ?>
			</span>
		</td>

		<?php if ($multi_variant > 0): ?>
			<td class="text-center nowrap"><?php echo $item->variant_count ?: '<span class="light-text">&ndash;</span>'; ?></td>
		<?php endif; ?>

		<?php if ($this->hasSplCategories): ?>
		<td class="text-center nowrap" style="width: 60px; white-space: nowrap;">
				<div class="btn-group btn-spl-listing" style="width: 70px; white-space: nowrap;">
					<?php
					foreach ($item->availableSplCategories as $splCategory)
					{
						$this->helper->translation->translateRecord($splCategory, 'sellacious_splcategory');
						$active = in_array($splCategory->id, $item->spl_categories);
						$enable = $item->product_id && $splCategory->id && $item->seller_uid && !$splCategory->isDisabled ? '' : ' disabled ';
						?>
						<button type="button" class="btn btn-xs hasTooltip <?php echo $active ? 'active btn-danger' : 'btn-default' ?>"
								title="<?php echo $this->escape($splCategory->title) ?>"
								data-id="<?php echo $item->product_id ?>"
								data-catid="<?php echo $splCategory->id ?>"
								data-seller_uid="<?php echo $item->seller_uid ?>" <?php echo $enable ?>><?php
						echo StringHelper::strtoupper(StringHelper::substr($splCategory->title, 0, 1)) ?></button><?php
					}
					?>
				</div>
		</td>
		<?php endif; ?>

		<td class="nowrap text-center">
		<?php
				$nullDt = JFactory::getDbo()->getNullDate();

				if (!$item->listing_active || $item->listing_publish_up == $nullDt || empty($item->listing_publish_up))
				{
					echo JText::_('COM_SELLACIOUS_PRODUCT_LISTING_INACTIVE_LABEL');
				}
				else
				{
					echo JHtml::_('date', $item->listing_publish_up, 'M d, Y H:i');
				}
		?>
		</td>

		<?php if ($multi_seller && !$free_listing): ?>
			<td class="nowrap text-center">
				<?php
					$nullDt = JFactory::getDbo()->getNullDate();

					if ($item->listing_publish_down == $nullDt || empty($item->listing_publish_down))
					{
						echo JText::_('COM_SELLACIOUS_PRODUCT_LISTING_INACTIVE_LABEL');
					}
					elseif (strtotime($item->listing_publish_down) < strtotime('last midnight'))
					{
						echo JText::_('COM_SELLACIOUS_PRODUCT_LISTING_INACTIVE_LABEL');
					}
					else
					{
						echo JHtml::_('date', $item->listing_publish_down, 'M d, Y H:i');
					}
				?>
			</td>
		<?php endif; ?>

		<?php if ($stock_in_catalogue): ?>
		<td class="nowrap text-center">
			<?php
			if ($item->seller_uid)
			{
				list($allowP) = $this->helper->product->getStockHandling($item->product_id);
				list($allowS) = $this->helper->product->getStockHandling($item->product_id, $item->seller_uid);

				if ($allowP && !$allowS)
				{
					echo '<span>' . JText::_('COM_SELLACIOUS_PRODUCT_STOCK_DISABLED') . '</span>';
				}
				elseif ($item->stock_capacity >= max(1, $item->quantity_min))
				{
					echo sprintf($item->over_stock ? '%d (+%d)' : '%d', $item->stock, $item->over_stock);
				}
				elseif ($item->stock_capacity > 0)
				{
					echo '<span class="text-warning hasTooltip" title="' .  JText::plural('COM_SELLACIOUS_PRODUCT_NOT_ENOUGH_STOCK_TOOLTIP', $item->stock_capacity, $item->quantity_min) . '">' . JText::_('COM_SELLACIOUS_PRODUCT_NOT_ENOUGH_STOCK') . '</span>';
				}
				else
				{
					echo '<span class="red">' . JText::_('COM_SELLACIOUS_PRODUCT_OUT_OF_STOCK') . '</span>';
				}
			}
			else
			{
				echo '&mdash;';
			}
			?>
		</td>
		<?php endif; ?>

		<?php if ($ratings_in_catalogue): ?>
		<td class="center">
			<?php
				$rate_url = JRoute::_('index.php?option=com_sellacious&view=ratings&filter[search]=' . $item->code);
				$rating   = $this->helper->rating->getProductRating($item->product_id);
				?>
				<a class="rating-stars" target="_blank" href="<?php echo $rate_url; ?>">
				<?php echo $item->seller_uid && $rating ? $this->helper->core->getStars($rating->rating, true) : '&mdash;' ?>
			</a>
		</td>
		<?php endif; ?>

		<?php if ($orders_in_catalogue): ?>
		<td class="center">
			<?php echo $item->seller_uid && $item->order_count ? sprintf('%d (%d)', $item->order_count, $item->order_units) : '&mdash;'; ?>
		</td>
		<?php endif; ?>

		<td class="nowrap text-center">
			<?php
			if ($item->seller_uid)
			{
				try
				{
					$handler = PriceHelper::getHandler($item->pricing_type ?: 'hidden');

					echo $handler->renderLayout('price.cached', $item);

					echo "<div><label class='label label-default'>{$handler->getTitle()}</label></div>";
				}
				catch (Exception $e)
				{
					echo '&mdash;';
				}
			}
			else
			{
				echo '&mdash;';
			}
			?>
		</td>

		<?php if ($multi_seller): ?>
			<td class="nowrap text-center">
				<?php
				if ($item->seller_uid)
				{
					if ($item->seller_active)
					{
						?><span><i class="fa fa-check txt-color-blue hasTooltip" title="<?php
							echo JText::sprintf('COM_SELLACIOUS_PRODUCT_SELLER_ACTIVE_TIP') ?>"></i></span><?php
					}
					else
					{
						?><span><i class="fa fa-times txt-color-orange hasTooltip" title="<?php
							echo JText::sprintf('COM_SELLACIOUS_PRODUCT_SELLER_INACTIVE_TIP') ?>"></i></span><?php
					}

					echo $this->escape($item->seller_store ?: $item->seller_name ?: $item->seller_company ?: $item->seller_username ?: $item->seller_uid);
				}
				else
				{
					echo '&mdash;';
				}
				?>
			</td>
			<td class="text-center">
				<?php if ($item->seller_uid): ?>
				<?php if ($item->is_listed): ?>
				<span class="input-group">
					<span class="onoffswitch onoffswitch-selling">
						<input type="checkbox" class="onoffswitch-checkbox" id="st<?php echo $i ?>"
							<?php echo $item->is_selling ? ' checked ' : ' ' ?>
							<?php echo $canChange ? '' : 'disabled' ?>
							   onclick="return listItemTask2('<?php echo $i ?>', 'listings.<?php echo $item->is_selling ? 'setNotSelling' : 'setSelling' ?>', 'cb', this.form);">
						<label class="onoffswitch-label" for="st<?php echo $i ?>">
							<span class="onoffswitch-inner" data-swchon-text="Active" data-swchoff-text="Inactive"></span>
							<span class="onoffswitch-switch"></span>
						</label>
					</span>
				</span>
				<?php else: ?>
					<label class='label label-danger'><?php echo JText::sprintf('COM_SELLACIOUS_PRODUCT_SELLER_UNLISTED_LISTING_LABEL') ?></label>
				<?php endif; ?>
				<?php else: ?>
					&mdash;
				<?php endif; ?>
			</td>
		<?php endif; ?>

		<?php if (!empty($this->languages)): ?>
		<td class="center">
			<?php
			if (isset($item->language) && !empty($item->language))
			{
				echo $language[$item->language];
			}
			else
			{
				echo JText::_('COM_SELLACIOUS_OPTION_PRODUCT_LISTING_SELECT_LANGUAGE_ALL');
			}
			?>
		</td>
		<?php endif; ?>

		<?php if ($show_button_code): ?>
		<td class="center nowrap">
			<?php $label = JText::_('COM_SELLACIOUS_PRODUCT_BUTTON_CHECKOUT_OPTION_BUY_NOW'); ?>
			<button type="button" class="btn btn-primary btn-xs hasTooltip" data-clipboardjs="text"
					data-copy-text="[sellacious.cart.buy=<?php echo $item->code . ';btn btn-success;' . $label ?>]"
					title="<?php echo $label ?>"> &nbsp; <i class="fa fa-bolt"></i> &nbsp; </button>

			<?php $label = JText::_('COM_SELLACIOUS_PRODUCT_BUTTON_CHECKOUT_OPTION_ADD_TO_CART'); ?>
			<button type="button" class="btn btn-primary btn-xs hasTooltip" data-clipboardjs="text"
					data-copy-text="[sellacious.cart.add=<?php echo $item->code . ';btn btn-success;' . $label ?>]"
					title="<?php echo $label ?>">&nbsp;<i class="fa fa-shopping-cart"></i>&nbsp;</button>
		</td>
		<?php endif; ?>

		<td class="center hidden-phone">
			<span><?php echo (int) $item->product_id; ?></span>
		</td>
	</tr>
	<?php
}
