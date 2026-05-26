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
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Image\ImageHelper;
use Sellacious\Media\Image\ResizeImage;
use Sellacious\Product;

defined('_JEXEC') or die;

/** @var  SellaciousViewProductSearch $this */
$listOrder  = $this->escape($this->state->get('list.ordering'));
$listDirn   = $this->escape($this->state->get('list.direction'));
$ordering   = ($listOrder == 'a.ordering');
$saveOrder  = ($listOrder == 'a.ordering' && strtolower($listDirn) == 'asc');
$c_currency = $this->helper->currency->current('code_3');
$g_currency = $this->helper->currency->getGlobal('code_3');

$config = ConfigHelper::getInstance('com_sellacious');

$multi_seller        = $config->get('multi_seller', 0);
$free_listing        = $config->get('free_listing');
$show_product_detail = $config->get('product_detail_page', 0);

$me    = JFactory::getUser();
$canDo = AccessHelper::getAllowed('com_sellacious');
$icons = array(
	'physical'   => 'fa fa-cube',
	'electronic' => 'fa fa-download',
	'package'    => 'fa fa-cubes',
);

$e4all = $canDo->some(array('listing.create', 'listing.edit'));
$e4own = $canDo->some(array('listing.create.product.own', 'listing.edit.product.own'));
$e4slr = $canDo->some(array('listing.create.own', 'listing.edit.own'));

$popoverTemplate = '<div class="popover popover-seller-listing"><div class="arrow"></div><div class="popover-content"></div></div>';

foreach ($this->items as $i => $item)
{
	/** @var  mixed  $item */
	$isOwner    = $this->helper->product->isOwner($me->id, $item->product_id, (int) $item->owned_by, (int) $item->manufacturer_id);
	$canEdit    = $e4all || ($e4own && $isOwner) || ($e4slr && $item->seller_uid == $me->id);
	$listedByMe = in_array($me->id, explode(',', $item->seller_uids));

	$product    = new Product($item->product_id, null, $item->seller_uid);
	$images     = $product->getProductImages();
	$s_currency = $this->helper->currency->forSeller($item->seller_uid, 'code_3');

	$thumb_urls = array();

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
		}
	}
	else
	{
		$blank = ImageHelper::getBlank('com_sellacious/products');

		try
		{
			$thumb = $blank->getResized(50, 50, 85, ResizeImage::RESIZE_FIT);
		}
		catch (Exception $e)
		{
			$thumb = $blank;
		}

		$thumb_urls[] = $thumb->getUrl();
	}

	$edit_url = 'index.php?option=com_sellacious&task=product.edit&id=' . $item->product_id . ':' . $me->id . '#tab-seller';
	$site_url = '../index.php?option=com_sellacious&view=product&p=' . $item->code;
	?>
	<tr role="row" <?php echo $item->full_match ? 'class="full_match"' : ''; ?>>
		<td style="width:50px; padding:1px;" class="image-box">
			<span class="image-small" style="background-image: url('<?php echo reset($thumb_urls); ?>')"></span>
		</td>
		<td class="product-editable">
			<span class="txt-color-red">&nbsp;<i class="<?php echo ArrayHelper::getValue($icons, $item->type, 'fa fa-cube') ?>"></i>&nbsp;</span>
			<?php echo $canEdit ? JHtml::link($edit_url, $this->escape($item->title), array('title' => $this->escape($item->title), 'class' => 'hasTooltip', 'target' => '_blank')) : $this->escape($item->title); ?>
			<?php if ($show_product_detail == 1): ?>
			<span class="txt-color-red">&nbsp;
				<?php echo JHtml::link($site_url, '<i class="fa fa-external-link-square"></i></a>', array('target' => '_blank', 'class' => 'hasTooltip', 'data-placement' => 'right', 'title' => JText::_('COM_SELLACIOUS_PRODUCT_LINK_FRONTEND_TIP'))); ?>&nbsp;
			</span>
			<?php endif; ?>
			<br/>
			<span>
				<?php
				if ($sku = trim($item->local_sku)):
					echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_SKU');
					echo JText::sprintf(': <b>%s</b>', $this->escape($sku));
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
		<?php if ($multi_seller):
			$sellersHtml = $this->loadTemplate('listings', array('items' => $item->seller_listings, 'show_spl_category' => $item->listing_show_spl_category)); ?>
			<td class="nowrap text-center">
				<div class="seller_listing">
					<span class="hasPopover popup-listings"
					      data-content="<?php echo htmlspecialchars($sellersHtml) ?>"
					      data-template="<?php echo htmlspecialchars($popoverTemplate); ?>">
						<?php echo JText::plural('COM_SELLACIOUS_PRODUCT_SELLER_COUNT_N', $item->seller_count_all); ?>
						<i class="fa fa-info-circle"></i>
					</span>
				</div>
			</td>
			<td class="nowrap text-center">
				<?php
				$range_min_price = (float) $item->range_min_price_all;
				$range_max_price = (float) $item->range_max_price_all;

				echo $this->helper->currency->display($range_min_price, $s_currency, $c_currency);

				if ($range_min_price < $range_max_price):
					echo ' - ' . $this->helper->currency->display($range_max_price, $s_currency, $c_currency);
				endif;?>
			</td>
		<?php endif; ?>
		<td class="nowrap text-center">
			<?php
			$text  = $listedByMe ? JText::_('COM_SELLACIOUS_PRODUCT_MANAGE_LISTING') : JText::_('COM_SELLACIOUS_PRODUCT_ADD_LISTING');
			$class = $listedByMe ? 'btn btn-primary btn-add-listing manage-listing' : 'btn btn-primary btn-add-listing';

			echo JHtml::link($edit_url, $text, array('class' => $class, 'target' => '_blank')); ?>
		</td>
	</tr>
	<?php
}
