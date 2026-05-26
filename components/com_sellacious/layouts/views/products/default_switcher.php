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
defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;

$config              = ConfigHelper::getInstance('com_sellacious');
$switcher_display    = $config->getArray('list_switcher_display');
$active_layout       = $config->get('list_style', 'grid');
$list_style_switcher = $config->get('list_style_switcher', 1);
$catId               = $this->state->get('filter.category_id');
?>
<?php if ($list_style_switcher): ?>

	<div class="layout-switcher ctech-btn-group ctech-btn-group-toggle ctech-float-left" data-toggle="ctech-buttons">

		<?php if (count($switcher_display)):

			$active_layout = in_array($active_layout, $switcher_display) ? $active_layout : $switcher_display[0];

			if (count($switcher_display) > 1): ?>

				<?php if (in_array('masonry', $switcher_display)): ?>
					<label data-style="masonry" class="ctech-btn ctech-btn-primary ctech-btn-sm switch-style-vue <?php
						echo $active_layout == 'masonry' ? 'ctech-active' : '' ?>">
						<input type="radio" name="layout" value="masonry"
							   autocomplete="off" <?php echo $active_layout == 'masonry' ? 'checked' : '' ?>>
						<i class="fa fa-indent"></i>
					</label>
				<?php endif; ?>

				<?php if (in_array('grid', $switcher_display)): ?>
					<label data-style="grid" class="ctech-btn ctech-btn-primary ctech-btn-sm switch-style-vue <?php
						echo $active_layout == 'grid' ? 'ctech-active' : '' ?>">
						<input type="radio" name="layout" value="grid"
							   autocomplete="off" <?php echo $active_layout == 'grid' ? 'checked' : '' ?>>
						<i class="fa fa-th"></i>
					</label>
				<?php endif; ?>

				<?php if (in_array('list', $switcher_display)): ?>
					<label data-style="list" class="ctech-btn ctech-btn-primary ctech-btn-sm switch-style-vue <?php
						echo $active_layout == 'list' ? 'ctech-active' : '' ?>">
						<input type="radio" name="layout" value="list"
							   autocomplete="off" <?php echo $active_layout == 'list' ? 'checked' : '' ?>>
						<i class="fa fa-list"></i>
					</label>
				<?php endif; ?>

			<?php else: ?>

				<?php if ($active_layout === 'masonry'): ?>
					<button data-style="masonry-layout" class="hidden switch-style-vue active"></button>
				<?php else: ?>
					<button data-style="<?php echo $active_layout ?>" class="hidden switch-style-vue ctech-active"></button>
				<?php endif; ?>

			<?php endif; ?>

		<?php else: ?>

			<label data-style="masonry" class="ctech-btn ctech-btn-primary ctech-btn-sm switch-style-vue <?php
				echo $active_layout == 'masonry' ? 'ctech-active' : '' ?>">
				<input type="radio" name="layout" value="masonry-layout"
					   autocomplete="off" <?php echo $active_layout == 'masonry' ? 'checked' : '' ?>>
				<i class="fa fa-indent"></i>
			</label>

			<label data-style="grid" class="ctech-btn ctech-btn-primary ctech-btn-sm switch-style-vue <?php
				echo $active_layout == 'grid' ? 'ctech-active' : '' ?>">
				<input type="radio" name="layout" value="grid-layout"
					   autocomplete="off" <?php echo $active_layout == 'grid' ? 'checked' : '' ?>>
				<i class="fa fa-th"></i>
			</label>

			<label data-style="list" class="ctech-btn ctech-btn-primary ctech-btn-sm switch-style-vue <?php
				echo $active_layout == 'list' ? 'ctech-active' : '' ?>">
				<input type="radio" name="layout" value="list-layout"
					   autocomplete="off" <?php echo $active_layout == 'list' ? 'checked' : '' ?>>
				<i class="fa fa-list"></i>
			</label>

		<?php endif; ?>

	</div>

<?php else: ?>

	<?php if ($active_layout === 'masonry'): ?>
		<button data-style="masonry-layout" class="hidden switch-style-vue active"></button>
	<?php else: ?>
		<button data-style="<?php echo $active_layout ?>" class="hidden switch-style-vue active"></button>
	<?php endif; ?>

<?php endif; ?>

<?php
$canDo    = AccessHelper::getAllowed('com_sellacious');
$action = array('category.edit');
?>

<?php if ($canDo->some($action) && $catId > 1): ?>
	<?php $editUrl = JUri::root() . JPATH_SELLACIOUS_DIR . '/index.php?option=com_sellacious&view=category&layout=edit&id=' . $catId; ?>
	<a target="_blank" class="ctech-btn ctech-btn-mini ctech-btn-default edit-category ctech-float-right hasTooltip"
	   href="<?php echo $editUrl; ?>" title="<?php echo JText::_('COM_SELLACIOUS_CATEGORY_BACKEND_EDIT'); ?>"><i class="fa fa-pen-square"></i> </a>&nbsp;
<?php endif; ?>

