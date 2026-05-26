<?php
/**
 * @version     2.6.2
 * @package     Sellacious Filters Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

JHtml::_('script', 'sellacious/vue.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'sellacious/vue-slider-component.umd.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'sellacious/vue-slider-component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'mod_sellacious_filters/filters.css', array('version' => S_VERSION_CORE, 'relative' => true));

/** @var  ModSellaciousFilters  $this */
$view    = $this->app->input->get('view');
$storeId = $this->app->input->getInt('id');
$url     = JUri::getInstance()->toString(array('path', 'query', 'fragment'));

$this->renderTemplates();

$pageParams = $this->getPageParams();

JHtml::_('script', 'mod_sellacious_filters/filters.js', array('version' => S_VERSION_CORE, 'relative' => true));
?>
<script type="text/x-params" id="mod-filters-<?php echo $this->module->id ?>-params"><?php echo json_encode($pageParams) ?></script>

<div class="ctech-wrapper mod-filters-wrapper" id="mod-filters-<?php echo $this->module->id ?>">
	<div class="mod-sellacious-filters w100p closed-on-phone toolbar-push-down <?php echo $this->module->params->get('moduleclass_sfx'); ?>">
		<div class="sellacious-filters-wrapper">
			<div class="filter-head">
				<div class="close-filters">
					<a id="filters-close" class="ctech-text-dark" href="#" rel="nofollow"><i class="fa fa-times"></i></a>
				</div>
			</div>
			<form method="post" action="<?php echo JUri::root(true) ?>/index.php?option=com_sellacious&task=products.filter" class="<?php echo $this->module->module; ?>" id="mod-filter-<?php echo $this->module->id; ?>">
				<?php
				if ($view === 'store' && $storeId)
				{
					$link = JRoute::_('index.php?option=com_sellacious&view=store&id=' . $storeId, false);
				}
				else
				{
					$link = JRoute::_('index.php?option=com_sellacious&view=categories', false);
				}
				?>
				<a href="<?php echo $link ?>" class="clear-filters">
					<?php echo JText::_('MOD_SELLACIOUS_FILTERS_ACTION_CLEAR_FILTER'); ?>
				</a>

				<div class="clearfix"></div>

				<div v-for="(filter, name) in filters" :key="name" :is="`mod-filter-section-${name}`"
					 :filter="filter" :state="state" :module="module" class="mod-filter-section" @filter_change="setFilter"></div>

				<?php if ($view === 'store' && $storeId): ?>
					<input type="hidden" name="id" value="<?php echo $storeId ?>"/>
				<?php endif; ?>

				<input type="hidden" name="layout" value="<?php echo $this->app->input->get('layout'); ?>"/>
				<input type="hidden" name="tmpl" value="<?php echo $this->app->input->get('tmpl', 'index'); ?>"/>
				<input type="hidden" name="target" value="<?php echo htmlspecialchars($url); ?>">

				<?php echo JHtml::_('form.token'); ?>
			</form>
		</div>
	</div>
</div>
