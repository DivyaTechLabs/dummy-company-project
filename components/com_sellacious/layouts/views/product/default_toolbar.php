<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var  SellaciousViewProduct  $this */
$user   = JFactory::getUser();
$config = ConfigHelper::getInstance('com_sellacious');
$code   = $this->state->get('product.code');

$page_id = $this->getLayout() == 'modal' ? 'product_modal' : 'product';
?>
<div class="product-toolbar">
	<?php if ($config->get('product_compare') && in_array($page_id, $config->getArray('product_compare_display'))): ?>
	<button type="button" class="btn-compare" data-item="<?php echo $code ?>">
		<i class="fa fa-copy"></i><span class="add-compare"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_ADD_TO_COMPARE'); ?></span>
		<span class="remove-compare"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_REMOVE_FROM_COMPARE'); ?></span></button>
	<?php endif; ?>

	<?php if ($config->get('product_rating') && $this->getReviewForm()):
		if ($page_id == 'product_modal'): ?>
			<button type="button" class="btn-review" onclick="location.href='<?php echo JRoute::_('index.php?option=com_sellacious&view=product&p=' . $code . '#reviewBox'); ?>'"
					data-item="<?php echo $code ?>"><i class="fa fa-edit"></i><span><?php echo JText::_('COM_SELLACIOUS_WRITE_A_REVIEW'); ?></span></button>
		<?php else: ?>
			<button type="button" class="btn-review" data-item="<?php echo $code ?>">
				<i class="fa fa-edit"></i><span><?php echo JText::_('COM_SELLACIOUS_WRITE_A_REVIEW'); ?></span></button>
		<?php endif; ?>
	<?php endif; ?>
</div>
<div class="ctech-clearfix"></div>
