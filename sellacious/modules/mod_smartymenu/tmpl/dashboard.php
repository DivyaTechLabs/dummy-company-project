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

JLoader::register('ModSmartyMenuHelper', JPATH_BASE . '/modules/mod_smartymenu/helper.php');

$items = ModSmartyMenuHelper::getMenus(null, 'dashboard');
?>
<div class="quick-links-area w100p">
	<ul id="quick-links-ul" class="quick-links link-col-4">
		<?php foreach ($items as $link): ?>
			<?php $imageUrl = $link->params->get('menu_image', 'com_sellacious/dashboard/inventory.svg'); ?>
			<li>
				<a href="<?php echo JRoute::_($link->link); ?>">
					<?php if (isset($link->badge)): ?>
						<span class="badge"><?php echo $link->badge; ?></span>
					<?php endif; ?>
					<span class="quick-link-image">
						<?php
						if (file_exists(JPATH_ROOT . '/' . ltrim($imageUrl, '/')))
						{
							echo JHtml::_('image', $imageUrl, '');
						}
						else
						{
							echo JHtml::_('image', $imageUrl, '', null, true);
						}
						?>
					</span>
					<?php echo JText::_($link->title); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
