<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;

/** @var  SellaciousViewStore  $this */
JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('ctech.bootstrap');

JHtml::_('script', 'com_sellacious/fe.view.store.js', array('relative' => true, 'version' => S_VERSION_CORE));

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/fe.view.store.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/fe.view.products.list.css', array('relative' => true, 'version' => S_VERSION_CORE));

JText::script('COM_SELLACIOUS_USER_FAVORITE_STORE_LOGIN_FIRST');

$pos    = null;
$config = ConfigHelper::getInstance('com_sellacious');

if ($config->get('show_store_filters', 1))
{
	$pos = $config->get('filters_position_store_page', 'left');
	$pos = $pos === 'right' ? 'right' : 'left';
}
?>
<div class="ctech-wrapper">
	<div class="store-wrapper">
		<?php
		echo $this->loadTemplate('header');

		if ($config->get('show_store_reviews') == '1')
		{
			echo $this->loadTemplate('reviews');
		}

		// echo $this->loadTemplate('applied_filters');
		?>
		<div class="ctech-container-fluid">
			<div class="ctech-row">
				<?php
				if ($pos === 'left')
				{
					echo $this->loadTemplate('filters');
				}
				?>
				<div class="<?php echo $pos ? 'ctech-col-lg-9' : 'ctech-col-lg-12'; ?>">
					<?php
					echo $this->loadTemplate('bar');

					echo $this->loadTemplate('switcher');

					echo $this->loadTemplate('items');
					?>
				</div>
				<?php
				if ($pos === 'right')
				{
					echo $this->loadTemplate('filters');
				}
				?>
			</div>
		</div>
	</div>
</div>
