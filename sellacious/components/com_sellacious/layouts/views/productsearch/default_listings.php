<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Joomla\String\StringHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Price\PriceHelper;

// no direct access.
defined('_JEXEC') or die;

/** @var  SellaciousViewProductSearch $this */
$config = ConfigHelper::getInstance('com_sellacious');

/** @var  array $tplData */
$items               = $tplData['items'];
$show_spl_category   = $tplData['show_spl_category'];
$stock_in_catalogue  = $config->get('show_stock_in_catalogue', 1);
$show_product_detail = $config->get('product_detail_page', 0);
?>
<table class="table table-responsive table-bordered table-striped">
		<tr>
			<th><b><?php echo JText::_('COM_SELLACIOUS_PRODUCTSEARCH_SELLER_HEADING_SELLER_COMPANY'); ?></b></th>
			<th><b><?php echo JText::_('COM_SELLACIOUS_PRODUCTSEARCH_SELLER_HEADING_SALES_PRICE'); ?></b></th>
			<?php if ($stock_in_catalogue): ?>
				<th><b><?php echo JText::_('COM_SELLACIOUS_PRODUCTSEARCH_SELLER_HEADING_STOCK'); ?></b></th>
			<?php endif; ?>
			<?php if ($show_spl_category): ?>
				<th><b><?php echo JText::_('COM_SELLACIOUS_PRODUCTSEARCH_SELLER_HEADING_SPECIAL_CATEGORIES'); ?></b></th>
			<?php endif; ?>
		</tr>
	<?php foreach ($items as $item):
		$sellerName = $this->escape($item->seller_store ?: $item->seller_name ?: $item->seller_company ?: $item->seller_username ?: $item->seller_uid);
		$site_url   = '../index.php?option=com_sellacious&view=product&p=' . $item->code;
	?>
		<tr>
			<td>
				<?php echo ($show_product_detail == 0) ? $sellerName : JHtml::link($site_url, $sellerName, array('target' => '_blank', 'class' => 'hasTooltip', 'data-placement' => 'right', 'title' => JText::_('COM_SELLACIOUS_PRODUCT_LINK_FRONTEND_TIP')));?>
			</td>
			<td>
				<?php
				if ($item->seller_uid)
				{
					try
					{
						$handler = PriceHelper::getHandler($item->pricing_type ?: 'hidden');

						echo $handler->renderLayout('price.cached', $item);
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
		<?php if ($stock_in_catalogue): ?>
			<td>
				<?php
				if ($item->seller_uid)
				{
					list($allowP) = $this->helper->product->getStockHandling($item->product_id);
					list($allowS) = $this->helper->product->getStockHandling($item->product_id, $item->seller_uid);

					if ($allowP && !$allowS)
					{
						echo '<span>' . JText::_('COM_SELLACIOUS_PRODUCT_STOCK_DISABLED') . '</span>';
					}
					elseif ($item->stock_capacity > 0)
					{
						echo '<span>' . JText::_('COM_SELLACIOUS_PRODUCT_STOCK_IN_CART') . '</span>';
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
		<?php if ($show_spl_category): ?>
			<td>
				<div class="btn-group btn-spl-listing" style="width: 70px; white-space: nowrap;"><?php
					foreach ($item->spl_categories as $spl_category):
						if (isset($this->splCategories[$spl_category]))
						{
							$title = $this->splCategories[$spl_category];
							?>
							<button type="button" class="btn btn-xs hasTooltip active btn-danger"
							        title="<?php echo $this->escape($title) ?>"><?php
							echo StringHelper::strtoupper(StringHelper::substr($title, 0, 1)) ?></button><?php
						}
					endforeach; ?>
				</div>
			</td>
		<?php endif; ?>
		</tr>
	<?php endforeach;?>
</table>
<div class="margin-top-10"><?php echo JText::_('COM_SELLACIOUS_PRODUCTSEARCH_GUIDE_LISTINGS'); ?></div>
