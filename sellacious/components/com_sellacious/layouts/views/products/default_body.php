<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Image\ImageHelper;
use Sellacious\Media\Image\ResizeImage;
use Sellacious\Product;

/** @var  SellaciousViewProducts  $this */
JHtml::_('behavior.framework');
JHtml::_('jquery.framework');

JHtml::_('stylesheet', 'com_sellacious/view.products.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/view.products.js', array('version' => S_VERSION_CORE, 'relative' => true));

JText::script('COM_SELLACIOUS_PRODUCTS_TRASH_CLEANUP_WARNING_MSG');
JText::script('COM_SELLACIOUS_PRODUCTS_UNPUBLISHED_TO_TRASH_WARNING_MSG');

$listOrder  = $this->escape($this->state->get('list.ordering'));
$listDirn   = $this->escape($this->state->get('list.direction'));
$ordering   = $listOrder === 'a.ordering';
$saveOrder  = $listOrder === 'a.ordering' && strtolower($listDirn) === 'asc';
$c_currency = $this->helper->currency->current('code_3');
$g_currency = $this->helper->currency->getGlobal('code_3');

$config = ConfigHelper::getInstance('com_sellacious');

$multi_seller         = $config->get('multi_seller', 0);
$multi_variant        = $config->get('multi_variant', 0);
$free_listing         = $config->get('free_listing');
$stock_in_catalogue   = $config->get('show_stock_in_catalogue', 1);
$ratings_in_catalogue = $config->get('show_ratings_in_catalogue', 1);
$orders_in_catalogue  = $config->get('show_orders_in_catalogue', 1);
$show_product_detail  = $config->get('product_detail_page', 0);

$uniqueFields = $this->helper->product->getAllowedUniqueFields(true);

$me    = JFactory::getUser();
$icons = array(
	'physical'   => 'fa fa-cube',
	'electronic' => 'fa fa-download',
	'package'    => 'fa fa-cubes',
);

$isMfr = $this->helper->manufacturer->is();
$canDo = AccessHelper::getAllowed('com_sellacious');

$canCreate = $canDo->some(array('product.create', 'product.create.own'));

$e4all = $canDo->some(array('product.edit', 'product.edit.related', 'product.edit.seo', 'listing.create', 'listing.edit'));
$e4own = $canDo->some(array('product.edit.own', 'product.edit.related.own', 'product.edit.seo.own', 'listing.create.product.own', 'listing.edit.product.own'));
$e4slr = $canDo->some(array('listing.create.own', 'listing.edit.own'));

$c4all = $canDo->get('product.edit.state');
$c4own = $canDo->get('product.edit.state.own');

$d4all = $canDo->get('product.delete');
$d4own = $canDo->get('product.delete.own');

$canApprove = $canDo->get('product.approve') && $config->getBool('seller_product_approve');

foreach ($this->items as $i => $item)
{
	$isOwner = $this->helper->product->isOwner($me->id, $item->product_id);

	// We need to allow editing (without matching seller) until we have separate listing edit form
	$canEdit   = $e4all || ($e4own && $isOwner) || $e4slr;
	$canChange = $c4all || ($c4own && $isOwner);
	$canDelete = $d4all || ($d4own && $isOwner);

	$product = new Product($item->product_id);
	$images  = $product->getProductImages();

	$thumb_urls = array();
	$big_urls   = array();

	if ($item->manufacturer_company)
	{
		if (!$item->manufacturer_state)
		{
			$icon = '<span><i class="fa fa-times txt-color-orange hasTooltip" title="' . JText::_('COM_SELLACIOUS_PRODUCT_MANUFACTURER_HIDDEN_TIP') . '"></i></span>';
		}
		else
		{
			$icon = '<span><i class="fa fa-check txt-color-blue hasTooltip" title="' . JText::_('COM_SELLACIOUS_PRODUCT_MANUFACTURER_VISIBLE_TIP') . '"></i></span>';
		}

		$manufacturer_company = $icon . $item->manufacturer_company;
	}
	else
	{
		$manufacturer_company = '<span class="light-text">&ndash;</span>';
	}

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
	$site_url = trim(JUri::root(), '/') . '/index.php?option=com_sellacious&view=product&id=' . $item->product_id;
	$language = $this->helper->product->getLanguage($item->language);
	?>
	<tr role="row">
		<td class="nowrap center hidden-phone">
			<?php /* Any method using product_id:seller_uid can use this value. This is temporary workaround and should be improved */ ?>
			<label>
				<input type="checkbox" name="cid[]" id="cb<?php echo $i ?>"
					   class="checkbox style-0" value="<?php echo $item->product_id ?>" onclick="Joomla.isChecked(this.checked);"
					<?php echo $canCreate || $canChange || $canDelete || $canApprove ? '' : ' disabled="disabled"' ?>/>
				<span></span>
			</label>
		</td>
		<td class="nowrap center">
			<span class="btn-round"><?php echo JHtml::_('products.status', $item->product_active, $i, $canChange || $canApprove); ?></span>
		</td>
		<td style="width:50px; padding:1px;" class="image-box" data-rollover="container">
			<span class="image-large bgrollover"
				  style="background-image: url('<?php echo reset($big_urls); ?>')"
				  data-rollover="<?php echo htmlspecialchars(json_encode($big_urls)); ?>"></span>
			<span class="image-small bgrollover"
				  style="background-image: url('<?php echo reset($thumb_urls); ?>')"
				  data-rollover="<?php echo htmlspecialchars(json_encode($thumb_urls)); ?>"></span>
		</td>
		<td class="product-editable">
			<span class="txt-color-red">&nbsp;<i class="<?php echo ArrayHelper::getValue($icons, $item->product_type, 'fa fa-cube') ?>"></i>&nbsp;</span>
			<?php
			if ($canEdit)
			{
				$edit_url = JRoute::_('index.php?option=com_sellacious&task=product.edit&id=' . $item->product_id);

				echo JHtml::_('link', $edit_url, $this->escape($item->product_title), array('title' => $this->escape($item->product_title), 'class' => 'hasTooltip'));
			}
			else
			{
				echo $this->escape($item->product_title);
			}
			?>
			<?php if ($show_product_detail == 1): ?>
			<span class="txt-color-red">&nbsp;
				<a target="_blank" class="hasTooltip" data-placement="right"
					 title="<?php echo JText::_('COM_SELLACIOUS_PRODUCT_LINK_FRONTEND_TIP'); ?>"
					 href="<?php echo $site_url; ?>"><i class="fa fa-external-link-square"></i></a>&nbsp;
			</span>
			<?php endif; ?>
			<br/>
			<span>
				<?php
				foreach ($uniqueFields as $key => $fieldName):
					if (isset($item->$fieldName) && $item->$fieldName):
						echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_BARCODE_' . strtoupper($key));
						echo JText::sprintf(': <b>%s</b>', $this->escape($item->$fieldName));
						echo '<br>';
					endif;
				endforeach;

				if (trim($item->local_sku) !== ''):
					echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_SKU');
					echo JText::sprintf(': <b>%s</b>', $this->escape($item->local_sku));
					echo '<br>';
				endif;
				?>
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_CATEGORY') ?>:
				<?php
				if ($item->categories)
				{
					foreach ($item->categories as $categoryId => $parts)
					{
						if ($parts):
							if (in_array($categoryId, $item->category_ids)):
							?><label class="label capsule text-normal"><?php echo implode(' / ', $parts); ?> </label><wbr><?php
							else:
								?><label class="label capsule text-danger"><strike><?php echo implode(' / ', $parts); ?></strike></label><wbr><?php
							endif;
						endif;
					}
				}
				else
				{
					?><label class="label capsule text-normal label-info"><?php
						echo JText::_('COM_SELLACIOUS_PRODUCTS_CATEGORY_NONE') ?> </label><?php
				}
				?>
				<?php
				if (isset($item->seller_part_number) && $item->seller_part_number !== '')
				{
					?>
					<br>
					<div class="seller-part-no-capsule">
						<?php  echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_SELLER_PART_NUMBER'); ?>
						<span><?php echo $item->seller_part_number ?></span>
					</div>
					<?php
				}
				?>
			</span>
			<?php if (count($item->invalid_reasons)): ?>
				<br />
				<span class="text-danger hasTooltip" title="<?php echo implode('<br>', $item->invalid_reasons); ?>"><i class="fa fa-warning"></i><?php echo $item->invalid_reasons[0]; ?></span>
			<?php endif; ?>
		</td>

		<td class="text-center nowrap"><?php echo $manufacturer_company ?></td>

		<?php if ($multi_variant > 0): ?>
		<td class="text-center nowrap"><?php echo $item->variant_count ?: '<span class="light-text">&ndash;</span>'; ?></td>
		<?php endif; ?>

		<?php if ($multi_seller > 0): ?>
		<td class="text-center nowrap">
			<?php if ($item->seller_count): ?>
				<strong><?php echo $item->seller_count; ?> &nbsp; </strong>
				<a href="<?php echo JRoute::_('index.php?option=com_sellacious&view=listings&product_id=' . $item->product_id) ?>"><span class="fa fa-xs fa-external-link-square"></span></a>
			<?php else: ?>
				<span class="light-text">&ndash;</span>
			<?php endif; ?>
		</td>
		<?php endif; ?>

		<td class="text-center nowrap">
			<?php echo JHtml::_('date', $item->product_created, 'M d, Y H:i'); ?>
		</td>

		<?php if ($stock_in_catalogue): ?>
		<td class="nowrap text-center">
			<?php echo (int) $item->total_stock_capacity ?>
		</td>
		<?php endif; ?>

		<?php if ($orders_in_catalogue): ?>
		<td class="text-center nowrap">
			<?php echo $item->total_order_count ? sprintf('%d (%d)', $item->total_order_count, $item->total_order_units) : '<span class="light-text">&ndash;</span>'; ?>
		</td>
		<?php endif; ?>

		<td class="nowrap text-center">
			<?php
			$min = $item->product_min_price_fx;
			$max = $item->product_max_price_fx;

			if (is_numeric($min) && is_numeric($max) && $min && $max)
			{
				$minFx = $this->helper->currency->display($min, 'global', 'current', null, 4, 2);

				if (abs($min - $max) >= CURRENCY_PRECISION)
				{
					$maxFx = $this->helper->currency->display($max, 'global', 'current', null, 4, 2);

					echo sprintf('%s - %s', $minFx, $maxFx);
				}
				else
				{
					echo $minFx;
				}
			}
			else
			{
				echo '<span class="light-text">&ndash;</span>';
			}
			?>
		</td>

		<?php if ($canDo->get('product.list') || $isMfr): ?>
		<td class="nowrap text-center">
			<?php echo $item->owner_name ?: '<span class="light-text">&ndash;</span>' ?>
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

		<td class="center hidden-phone">
			<span><?php echo (int) $item->product_id; ?></span>
		</td>
	</tr>
	<?php
}
