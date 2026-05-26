<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;

/** @var  stdClass $tplData */
$item = $tplData;

/** @var  SellaciousViewStores $this */
$config     = ConfigHelper::getInstance('com_sellacious');
$logo       = $this->helper->media->getImage('sellers.logo', $item->id);
$url        = JRoute::_('index.php?option=com_sellacious&view=store&id=' . $item->user_id);
$store      = new Registry($item);
$rateable   = $config->getBool('show_store_rating') && $config->inList('seller', 'allow_ratings_for');
$reviewsUrl = JRoute::_('index.php?option=com_sellacious&view=reviews&seller_uid=' . $store->get('user_id'));
?>
<div class="store-wrap">
	<div class="store-box">
		<div class="image-box">
			<a href="<?php echo $url; ?>">
				<img src="<?php echo $logo; ?>" alt="<?php echo htmlspecialchars($store->get('title'), ENT_COMPAT, 'UTF-8'); ?>">
			</a>
		</div>
		<div class="store-info-box">
			<div class="store-title">
				<a href="<?php echo $url; ?>" title="<?php echo $store->get('title'); ?>">
					<?php echo $store->get('store_name') ?: $store->get('title') ?>
				</a>
			</div>
			<?php if ($config->getBool('show_store_product_count')): ?>
				<div class="store-product-count">
					<?php echo JText::plural('COM_SELLACIOUS_STORES_PRODUCT_COUNT_N', $store->get('product_count')); ?>
				</div>
			<?php endif; ?>
			<?php if ($rateable): ?>
				<?php $stars = round($store->get('rating.rating', 0) * 2); ?>
				<div class="rating-stars">
					<span class="product-rating star-<?php echo $stars ?> fa fa-star solid-icon"></span><span class="product-rating star-<?php echo 10 - $stars  ?> fa fa-star regular-icon"></span>
					<a href="<?php echo $reviewsUrl ?>">
						<?php echo number_format($store->get('rating.rating', 0), 1) ?>
						<?php echo '<span> – </span>';
						echo JText::plural('COM_SELLACIOUS_RATINGS_COUNT_N', $store->get('rating.count')); ?>
					</a>
				</div>
			<?php endif; ?>
			<div class="clearfix"></div>
		</div>
	</div>

    <div class="favorite-remove-store" data-seller-uid="<?php echo $item->user_id?>">
        <a href="#"><i class="fa fa-trash-alt ctech-text-danger"></i></a>
    </div>
</div>
