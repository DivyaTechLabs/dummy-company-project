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
use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var  SellaciousViewProducts $this */
JHtml::_('jquery.framework');

JText::script('COM_SELLACIOUS_LABEL_KEYBOARD_SHORTCUTS', true);

JHtml::_('stylesheet', 'com_sellacious/view.variants.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/view.variants.prices.js', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('script', 'com_sellacious/util.number_format.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/util.float-val.js', array('version' => S_VERSION_CORE, 'relative' => true));

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$ordering  = ($listOrder == 'a.ordering');
$saveOrder = ($listOrder == 'a.ordering' && strtolower($listDirn) == 'asc');

$me           = JFactory::getUser();
$config       = ConfigHelper::getInstance('com_sellacious');
$canDo        = AccessHelper::getAllowed('com_sellacious');
$c_currency   = $this->helper->currency->current('code_3');
$multi_seller = $config->get('multi_seller', 0);
$isPremium    = $this->helper->access->isSubscribed();

foreach ($this->items as $i => $item)
{
	$isOwn    = $this->helper->product->isOwner($me->id, $item->product_id, (int) $item->owned_by, (int) $item->manufacturer_id);
	$isSlr    = $item->seller_uid == $me->id;
	$canEditP = $isPremium && ($canDo->get('listing.edit') || ($canDo->get('listing.edit.product.own') && $isOwn) || ($canDo->get('listing.edit.own') && $isSlr));
	$imageUrl = $this->helper->product->getImage($item->product_id, $item->id);

	$editFields = $config->get('product_fields');
	$editFields = new Registry($editFields);
	$editCols   = $editFields->extract($item->type) ?: new Registry;
	?>
	<tr role="row" data-row="<?php echo $i ?>" class="product-row">
		<td style="width:50px; padding:1px;" class="image-box">
			<img class="image-large" src="<?php echo $imageUrl; ?>" alt=""/>
			<img class="image-small" src="<?php echo $imageUrl; ?>" alt=""/>
		</td>
		<td class="nowrap" style="width: 80px;">
			<?php echo $this->escape($item->local_sku); ?>
		</td>
		<td>
			<strong><?php echo $this->escape($item->title); ?></strong>
		</td>
		<td><?php echo $this->escape(implode(', ', $item->categories)); ?></td>

		<?php if ($multi_seller): ?>
			<td><?php echo $this->escape($item->seller->company); ?></td>
		<?php endif; ?>
        <?php if ($config->get('stock_management', 'product') != 'global'): ?>
			<td class="nowrap center" style="width:70px;">
				<?php
					list($allowP) = $this->helper->product->getStockHandling($item->product_id);
					list($allowS) = $this->helper->product->getStockHandling($item->product_id, $item->seller_uid);
				?>
				<?php if ($allowP && !$allowS): ?>
					&infin;
				<?php else: ?>
					<div class="controls">
						<input type="text" name="jform[<?php echo $i ?>][stock]" id="jform_<?php echo $i ?>_stock"
							   class="form-control tiny-input stock" data-float="0" data-field="stock" value="<?php echo $item->seller->stock ?>"
							   title="" <?php echo $canEditP ? '' : ' disabled="disabled"'; ?>/>
					</div>
				<?php endif; ?>
			</td>
			<?php if (isset($this->headings_display['over_stock'])): ?>
				<td class="nowrap center" style="width:70px;">
					<?php if ($editCols->get('over_stock')): ?>
						<?php if ($allowP && !$allowS): ?>
							&infin;
						<?php else: ?>
							<div class="controls">
								<input type="text" name="jform[<?php echo $i ?>][over_stock]" id="jform_<?php echo $i ?>_over_stock"
									   class="form-control tiny-input over-stock" data-float="0" data-field="over-stock" value="<?php echo $item->seller->over_stock ?: 0 ?>"
									   title="" <?php echo $canEditP ? '' : ' disabled="disabled"'; ?>/>
							</div>
						<?php endif; ?>
					<?php endif; ?>
				</td>
			<?php endif; ?>
		<?php endif; ?>
		<td class="center hidden-phone">
			<input type="hidden" name="jform[<?php echo $i ?>][product_id]"
				   id="jform_<?php echo $i ?>_product_id" value="<?php echo $item->product_id ?>"/>
			<input type="hidden" name="jform[<?php echo $i ?>][seller_uid]"
				   id="jform_<?php echo $i ?>_seller_uid" value="<?php echo $item->seller_uid ?>"/>
			<span><?php echo (int) $item->id; ?></span>
		</td>
	</tr>
	<?php
	if (count($item->variants))
	{
		echo $this->loadTemplate('variants', array($i, $item, $isOwn, $canEditP));
	}
	else
	{
		?><tr><td colspan="100" class="center"><?php echo JText::_('COM_SELLACIOUS_VARIANTS_PRODUCT_NO_VARIANT') ?></td></tr><?php
	}
	?>
	<tr class="separator"><td colspan="100"></td></tr>
	<?php
}
