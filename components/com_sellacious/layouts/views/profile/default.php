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
use Sellacious\TestMode\TestModeHelper;

/** @var  \SellaciousViewProfile $this */
JHtml::_('jquery.framework');
JHtml::_('ctech.bootstrap');
JHtml::_('ctech.select2');
JHtml::_('behavior.keepalive');

JText::script('COM_SELLACIOUS_VALIDATION_FORM_FAILED');

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.profile.css', array('version' => S_VERSION_CORE, 'relative' => true));

$fieldsets = $this->get('form')->getFieldsets();

$canDo   = AccessHelper::getAllowed('com_sellacious');
$canEdit = $canDo->some(array('user.edit', 'user.edit.own'));
?>
<div class="ctech-wrapper">
	<div class="profile profile-tabs">
		<div class="profile-buttons">
			<a href="<?php echo JRoute::_('index.php?option=com_sellacious&view=addresses'); ?>"
				class="ctech-btn ctech-btn-primary ctech-float-right ctech-btn-sm ctech-rounded-0 ctech-ml-1">
				<?php echo JText::_('COM_SELLACIOUS_ADDRESSES_MANAGE_LABEL') ?>
			</a>
			<?php if ($canEdit): ?>
				<button type="button"
						onclick="window.location.href='<?php echo JRoute::_('index.php?option=com_sellacious&task=profile.edit'); ?>'"
						class="ctech-btn ctech-btn-primary ctech-float-right ctech-btn-sm ctech-rounded-0 ctech-ml-1">
					<?php echo JText::_('COM_SELLACIOUS_PROFILE_EDIT_LABEL') ?>
				</button>
			<?php endif; ?>
			<div class="clearfix"></div>
		</div>
		<?php
		$tabs = array('active' => 'profile_tabs_basic', 'vertical' => true);

		echo JHtml::_('ctechBootstrap.startTabs', 'profile_tabs', $tabs);

		$sets          = array();
		$sets['basic'] = $this->loadTemplate('basic');

		if (TestModeHelper::isAllowed())
		{
			$sets['test_mode'] = $this->loadTemplate('test_mode');
		}

		$sets['client'] = $this->loadTemplate('client');

		if (!empty($this->get('registry')->get('seller.category_id')))
		{
			$sets['seller'] = $this->loadTemplate('seller');
		}

		if (!empty($this->get('registry')->get('manufacturer.category_id')))
		{
			$sets['manufacturer'] = $this->loadTemplate('manufacturer');
		}

		if ($this->get('registry')->get('address') && $this->getShowOption('address'))
		{
			$sets['address'] = $this->loadTemplate('address');
		}

		if ($this->get('registry')->get('custom_profile'))
		{
			$sets['custom'] = $this->loadTemplate('custom');
		}

		$sets['store_timings']    = $this->loadTemplate('store_timings');
		$sets['delivery_timings'] = $this->loadTemplate('delivery_timings');
		$sets['pickup_timings']   = $this->loadTemplate('pickup_timings');

		if ($this->get('registry')->get('seller.params.social_share_link'))
		{
			$sets['social'] = $this->loadTemplate('social');
		}

		// Get a list of configured segments
		$config   = ConfigHelper::getInstance('com_sellacious');
		$segments = $config->get('profile_fieldset_order');

		// Display configured segments
		if (is_array($segments))
		{
			foreach ($segments as $segment)
			{
				if (!empty($sets[$segment]))
				{
					echo $sets[$segment];

					$sets[$segment] = null;
				}
			}
		}

		// Display remaining segments
		foreach ($sets as $set)
		{
			if (!empty($set))
			{
				echo $set;
			}
		}

		echo JHtml::_('ctechBootstrap.endTabs');
		?>
	</div>
	<div class="clearfix"></div>
</div>
