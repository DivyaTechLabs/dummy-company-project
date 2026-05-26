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

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;

/** @var  \SellaciousViewListings $this */
JHtml::_('jquery.framework');

JHtml::_('stylesheet', 'com_sellacious/view.products.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/view.products.bulk.js', array('version' => S_VERSION_CORE, 'relative' => true));

JText::script('COM_SELLACIOUS_LABEL_KEYBOARD_SHORTCUTS', true);

$listOrder  = $this->escape($this->state->get('list.ordering'));
$listDirn   = $this->escape($this->state->get('list.direction'));
$ordering   = ($listOrder == 'a.ordering');
$saveOrder  = ($listOrder == 'a.ordering' && strtolower($listDirn) == 'asc');
$c_currency = $this->helper->currency->current('code_3');

$me            = JFactory::getUser();
$config        = ConfigHelper::getInstance('com_sellacious');
$filter        = array('list.select' => 'a.id, a.title', 'list.where' => array('a.state = 1', 'a.level > 0'), 'list.order' => 'a.lft');
$splCategories = $this->helper->splCategory->loadObjectList($filter);
$multi_seller  = $config->get('multi_seller', 0);

$icons = array(
	'physical'   => 'fa fa-cube',
	'electronic' => 'fa fa-download',
	'package'    => 'fa fa-cubes',
);

$canDo = AccessHelper::getAllowed('com_sellacious');
$e4all = $canDo->get('listing.edit');
$e4own = $canDo->get('listing.edit.product.own');
$e4slr = $canDo->get('listing.edit.own');

foreach ($this->items as $i => $item)
{
	/**	@var  mixed  $item */
	$isOwn = $this->helper->product->isOwner($me->id, $item->product_id, (int) $item->owned_by, (int) $item->manufacturer_id);
	$isSlr = $item->seller_uid == $me->id;

	$canEdit   = $e4all || ($e4own && $isOwn) || ($e4slr && $isSlr);
	$image_url = $this->helper->product->getImage($item->product_id);

	$form = $this->getRepeatableForm($i);
	?>
	<tr role="row" data-row="<?php echo $i ?>" class="product-row">
		<td class="nowrap center hidden-phone">
			<?php /* Any method using product_id:seller_uid can use this value. This is temporary workaround and should be fixed */ ?>
			<label><input type="checkbox" name="cid[]" id="cb<?php echo $i ?>" class="checkbox style-0"
			              value="<?php echo $item->product_id ?>:<?php echo $item->seller_uid ?>" onclick="Joomla.isChecked(this.checked);"
					<?php echo $canEdit ? '' : ' disabled="disabled"' ?>/>
				<span></span></label>
		</td>

		<td style="width:50px; padding:1px;" class="image-box">
			<img class="image-large" src="<?php echo $image_url; ?>" alt=""/>
			<img class="image-small" src="<?php echo $image_url; ?>" alt=""/>
		</td>

		<td style="max-width: 450px;">
			<span style="white-space: normal;"><?php echo $this->escape($item->title); ?></span>
			<span class="txt-color-red"> <i class="<?php echo ArrayHelper::getValue($icons, $item->type) ?>"></i></span>
			<br />
			<span class="small">
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_CATEGORY') ?>:
				<b><?php echo $this->escape(implode(', ', $item->category_titles)); ?></b>
				<?php
				if ($sku = trim($item->local_sku))
				{
					echo str_repeat('&nbsp;', 7);
					echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_SKU');
					echo JText::sprintf(': <b>%s</b>', $this->escape($sku));
				}
				?>
			</span>
		</td>

		<?php if ($multi_seller): ?>
			<td><?php echo $this->escape($item->seller_store ?: $item->seller_name ?: $item->seller_company ?: $item->seller_username); ?></td>
		<?php endif; ?>

		<td style="padding: 2px; width: 80px" class="center">
			<?php
			list($allowP) = $this->helper->product->getStockHandling($item->product_id);
			list($allowS) = $this->helper->product->getStockHandling($item->product_id, $item->seller_uid);
			?>
			<?php if ($allowP && !$allowS): ?>
				&infin;
			<?php else: // => if (!$allowP || $allowS): ?>
				<div class="controls"><?php echo $form->getInput('stock'); ?></div>
			<?php endif; ?>
		</td>

		<td class="center hidden-phone">
			<input type="hidden" name="jform[<?php echo $i ?>][product_id]" id="jform_<?php echo $i ?>_product_id" value="<?php echo $item->product_id ?>"/>
			<input type="hidden" name="jform[<?php echo $i ?>][seller_uid]" id="jform_<?php echo $i ?>_seller_uid" value="<?php echo $item->seller_uid ?>"/>
			<span><?php echo (int) $item->product_id; ?></span>
		</td>
	</tr>
	<?php
}
