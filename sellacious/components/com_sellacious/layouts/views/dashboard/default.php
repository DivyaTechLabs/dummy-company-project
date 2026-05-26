<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/** @var $this SellaciousViewDashboard */
JHtml::_('jquery.framework');

JHtml::_('script', JPATH_SELLACIOUS_DIR . '/templates/sellacious/js/plugin/sparkline/jquery.sparkline.min.js', array('version' => S_VERSION_CORE));

JHtml::_('script', 'com_sellacious/view.dashboard.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.dashboard.css', array('version' => S_VERSION_CORE, 'relative' => true));

$this->orderStats = $this->helper->report->getOrderStats(30);
$this->balances   = $this->helper->report->getWalletStats();

$showRevenue    = $this->dashboard_widgets->get('show_total_revenue', 1) || !$this->helper->access->isSubscribed();
$showWithdrawal = $this->dashboard_widgets->get('show_total_withdrawal', 1) || !$this->helper->access->isSubscribed();
$showBalance    = $this->dashboard_widgets->get('show_available_balance', 1) || !$this->helper->access->isSubscribed();

if ($showRevenue || $showWithdrawal || $showBalance)
{
	echo $this->loadTemplate('top');
}

$isAdmin = AccessHelper::allow('app.manage');

if ($isAdmin)
{
	echo $this->loadTemplate('bottom');
}
elseif ($this->helper->seller->is() || $this->helper->manufacturer->is())
{
	echo $this->loadTemplate('bottom_seller');
}

$showAddProduct = $this->dashboard_widgets->get('show_add_product', 1) || !$this->helper->access->isSubscribed();
$canCreate      = AccessHelper::allow('product.create', 'com_sellacious') || AccessHelper::allow('product.create.own', 'com_sellacious');
?>
<div class="w100p">
	<div class="col-md-12 col-xs-12 col-lg-12 col-sm-12">
		<?php echo $this->loadTemplate('graphs'); ?>
	</div>
</div>
<?php
if ($showAddProduct && $canCreate):
	?>
	<div class="addproduct">
		<a href="<?php echo JRoute::_('index.php?option=com_sellacious&task=product.add'); ?>"
		   title="<?php echo JText::_('COM_SELLACIOUS_DASHBOARD_QUICK_LINKS_CREATE_NEW_PRODUCT'); ?>">
			<i class="fa fa-plus"></i>
		</a>
	</div>
	<?php
endif;
