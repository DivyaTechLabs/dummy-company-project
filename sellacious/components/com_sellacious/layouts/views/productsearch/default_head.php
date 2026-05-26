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

use Sellacious\Config\ConfigHelper;

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));

$config = ConfigHelper::getInstance('com_sellacious');

$multi_seller = $config->get('multi_seller', 0);
?>
<tr role="row">
	<th class="nowrap" style="width: 50px;">
		<?php echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_IMAGE'); ?>
	</th>
	<th class="nowrap">
		<?php echo JHtml::_('searchtools.sort', 'JGLOBAL_TITLE', 'product_title', $listDirn, $listOrder); ?>
	</th>
	<?php if ($multi_seller): ?>
		<th class="text-center nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PRODUCT_HEADING_SELLER_COMPANY', 'seller_count', $listDirn, $listOrder); ?>
		</th>
		<th class="text-center nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PRODUCT_HEADING_SELLER_PRICE_RANGE', 'range_min_price', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<th class="nowrap">
	</th>
</tr>
