<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Subhas Chandra Show <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;

/* @var  SellaciousViewManufacturer  $this */
JHtml::_('jquery.framework');
JHtml::_('ctech.bootstrap');

JHtml::_('script', 'com_sellacious/fe.view.sellacious.js', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.categories.css', array('version' => S_VERSION_CORE, 'relative' => true));

$input      = JFactory::getApplication()->input;
$config     = ConfigHelper::getInstance('com_sellacious');
$catLayout  = $config->get('select_category_layout');
$mfgUserId  = $input->get('id');
$categories = $this->helper->manufacturer->getVisibleMfrCategories($mfgUserId);
?>
<div class="ctech-wrapper">
	<?php
	if (count($categories) > 0)
	{
		?><h3 class="category-heading"><?php echo Jtext::_('COM_SELLACIOUS_PRODUCT_CATEGORIES_TITLE');?></h3><?php
	}
	if (!empty($this->current->id) && !empty($this->items)): ?>
		<div class="categories_innerheading">
			<h3 id="subcat-heading"><?php echo JText::_('COM_SELLACIOUS_CATEGORY_SUB_CATEGORIES'); ?></h3>
			<div class="clearfix"></div>
		</div>
	<?php endif; ?>

    <div class="sell-cols-row">
		<?php
		$opts = array(
			'items'          => $categories,
			'id'             => 'categoriesList',
			'context'        => array('categories'),
			'layout'         => 'grid',
			'manufacturerId' => $mfgUserId,
			'options'        => array()
		);

		echo JLayoutHelper::render('sellacious.categories.default', $opts);
		?>
    </div>
    <div class="clearfix"></div>

</div>
