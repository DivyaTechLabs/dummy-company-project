<?php
/**
 * @version     2.6.2
 * @package     com_sellaciousreporting
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Image\ImageHelper;
use Sellacious\Media\Image\ResizeImage;

JHtml::_('stylesheet', 'com_sellaciousreporting/view.report.css', array('version' => S_VERSION_CORE, 'relative' => true));

$config = ConfigHelper::getInstance('com_sellacious');

$items               = $this->app->getUserState('com_sellaciousreporting.all_products');
$show_product_detail = $config->get('product_detail_page', 0);
?>
<div class="table-responsive">
	<table class="w100p table table-striped table-bordered">
		<thead>
			<tr>
				<th colspan="10" class="left"><h1 class="page-title"><?php echo JText::_('COM_SELLACIOUSREPORTING_REPORT_ALL_PRODUCTS'); ?></h1></th>
			</tr>
			<tr>
				<th class="text-center" style="width: 30px;"><?php echo JText::_('COM_SELLACIOUSREPORTING_REPORT_PRODUCT_IMAGE') ?></th>
				<th class="text-left nowrap"><?php echo JText::_('COM_SELLACIOUSREPORTING_REPORT_PRODUCT_TITLE') ?></th>
				<th class="text-left nowrap"><?php echo JText::_('COM_SELLACIOUSREPORTING_REPORT_PRODUCT_SKU') ?></th>
				<th class="text-left nowrap"><?php echo JText::_('COM_SELLACIOUSREPORTING_REPORT_PRODUCT_SOLD_BY') ?></th>
				<th class="text-center nowrap"><?php echo JText::_('COM_SELLACIOUSREPORTING_REPORT_PRODUCT_QUANTITY') ?></th>
				<th class="text-center nowrap"><?php echo JText::_('COM_SELLACIOUSREPORTING_REPORT_PRODUCT_PRICE') ?></th>
			</tr>
		</thead>
		<tbody>
		<?php
		if (!empty($items))
		{
			foreach ($items as $item)
			{
				$edit_url = JRoute::_('../index.php?option=com_sellacious&view=product&p=' . $item->uId);
				$images   = $item->images;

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
					array_push($thumb_urls, $thumb->getUrl());
				}
				?>
				<tr>
				    <td style="width:50px; padding:1px;">
					<div class="image-box" style="background-image: url('<?php echo reset($thumb_urls); ?>')"></div>
				    </td>
				    <td>
					<?php echo ($show_product_detail == 0) ? $this->escape($item->title) : JHtml::link($edit_url, $this->escape($item->title), array('title' => $this->escape($item->product_title), 'class' => 'hasTooltip', 'target' =>'blank')) ?> (<?php echo $item->uId; ?>)
				    </td>
				    <td><?php echo $item->sku; ?></td>
				    <td><?php echo $item->seller_name; ?></td>
				    <td class="text-center"><?php echo $item->quantity; ?></td>
				    <td class="text-center"><?php echo $item->price; ?></td>
				</tr>
				<?php
				}
			}
			?>
		</tbody>
	</table>
</div>
<?php

// Remove from session as already used
$this->app->setUserState($this->_option . '.all_products', null);
