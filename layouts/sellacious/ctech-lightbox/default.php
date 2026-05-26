<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

extract($displayData);

/**
 * Layout variables
 * -----------------
 * @var   string $id         Popup id attribute.
 * @var   string $title      Popup Title.
 * @var   string $body       HTML body inside popup dialog.
 * @var   bool   $showFooter Whether to show footer on the dialog.
 * @var   bool   $posFixed   Whether to keep lighbox position fixed or absolute.
 */

$id      = isset($id) ? $id : 'ctech-lightbox';
$classes = ['ctech-lightbox'];

if ($posFixed)
{
	$classes[] = 'lb-fixed';
}
?>
<div id="<?php echo $id; ?>" class="<?php echo implode(' ', $classes); ?>" data-ctech-lightbox="true">
	<div class="cpd-content">
		<div class="cpd-header">
			<h5 class="cpd-title"><?php echo $title; ?></h5>
			<button type="button" class="cpd-close" data-dismiss="ctech-lightbox">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>
		<div class="cpd-body">
			<?php echo $body; ?>
		</div>
		<?php if ($showFooter): ?>
			<div class="cpd-footer">
				<button type="button" class="ctech-btn ctech-btn-danger cpd-close" data-dismiss="ctech-lightbox">
					<?php echo JText::_('COM_SELLACIOUS_CTECH_LIGHTBOX_CLOSE'); ?>
				</button>
			</div>
		<?php endif; ?>
	</div>
</div>
