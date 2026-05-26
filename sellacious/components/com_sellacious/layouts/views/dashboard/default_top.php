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
defined('_JEXEC') or die;

/** @var $this SellaciousViewDashboard */
?>
<div class="body-background dashboard-header">

	<?php
	$c_state    = 'original'; // Choices are: 'original', 'current', null
	$g_currency = $this->helper->currency->getGlobal('code_3');
	$c_currency = $c_state == 'current' ? '' : ($c_state == 'original' ? null : $g_currency);

	$cr_amount   = 0;
	$dr_amount   = 0;
	$diff_amount = 0;

	$showRevenue    = $this->dashboard_widgets->get('show_total_revenue', 1) || !$this->helper->access->isSubscribed();
	$showWithdrawal = $this->dashboard_widgets->get('show_total_withdrawal', 1) || !$this->helper->access->isSubscribed();
	$showBalance    = $this->dashboard_widgets->get('show_available_balance', 1) || !$this->helper->access->isSubscribed();

	foreach ($this->balances as $balance)
	{
		$cr_amount   += $this->helper->currency->convert($balance->cr_amount, $balance->currency, $g_currency, 5);
		$dr_amount   += $this->helper->currency->convert($balance->dr_amount, $balance->currency, $g_currency, 5);
		$diff_amount += $this->helper->currency->convert($balance->diff_amount, $balance->currency, $g_currency, 5);
	}
	?>
	<ul id="sparks" class="pull-right transaction-summary">
		<li></li>
		<?php if ($showRevenue): ?>
			<li class="sparks-info span-0">
				<h5>
					<?php echo JText::_( 'COM_SELLACIOUS_TRANSACTION_TOTAL_REVENUE'); ?>
					<span class="txt-color-greenDark">
						<i class="fa fa-arrow-circle-up"></i>&nbsp;
						<?php echo $this->helper->currency->display($cr_amount, $g_currency, null, null, 0); ?>
					</span>
				</h5>
			</li>
		<?php endif; ?>

		<?php if ($showWithdrawal): ?>
			<li class="sparks-info span-0">
				<h5>
					<?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_WITHDRAWAL'); ?>
					<span class="txt-color-red">
						<i class="fa fa-arrow-circle-down"></i>&nbsp;
						<?php echo $this->helper->currency->display($dr_amount, $g_currency, null, null, 0); ?>
					</span>
				</h5>
			</li>
		<?php endif; ?>

		<?php if ($showBalance): ?>
			<li class="sparks-info span-0">
				<h5>
					<?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_BALANCE'); ?>
					<span class="txt-color-blue">
						<i class="fa fa-money"></i>&nbsp;
						<?php echo $this->helper->currency->display($diff_amount, $g_currency, null, null, 0); ?>
					</span>
				</h5>
			</li>
		<?php endif; ?>

		<?php
		$cr_amount   = 0;
		$dr_amount   = 0;
		$diff_amount = 0;

		foreach ($this->balances as $balance)
		{
			$cr_amount   += $this->helper->currency->convert($balance->cr_amount, $balance->currency, '', 5);
			$dr_amount   += $this->helper->currency->convert($balance->dr_amount, $balance->currency, '', 5);
			$diff_amount += $this->helper->currency->convert($balance->diff_amount, $balance->currency, '', 5);
		}
		?>
		<?php if ($showRevenue): ?>
			<li class="sparks-info span-1">
				<h5>
					<?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_REVENUE'); ?>
					<span class="txt-color-greenDark">
						<i class="fa fa-arrow-circle-up"></i>&nbsp;
						<?php echo $this->helper->currency->display($cr_amount, '', null, null, 0); ?>
					</span>
				</h5>
			</li>
		<?php endif; ?>

		<?php if ($showWithdrawal): ?>
			<li class="sparks-info span-1">
				<h5>
					<?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_WITHDRAWAL'); ?>
					<span class="txt-color-red">
						<i class="fa fa-arrow-circle-down"></i>&nbsp;
						<?php echo $this->helper->currency->display($dr_amount, '', null, null, 0); ?>
					</span>
				</h5>
			</li>
		<?php endif; ?>

		<?php if ($showBalance): ?>
			<li class="sparks-info span-1">
				<h5>
					<?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_BALANCE'); ?>
					<span class="txt-color-blue">
						<i class="fa fa-money"></i>&nbsp;
						<?php echo $this->helper->currency->display($diff_amount, '', null, null, 0); ?>
					</span>
				</h5>
			</li>
		<?php endif; ?>

		<?php if ($showRevenue): ?>
			<li class="sparks-info span-2">
				<h5>
					<?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_REVENUE'); ?>
					<span class="txt-color-greenDark">
						<i class="fa fa-arrow-circle-up"></i>&nbsp;
						<?php
							$values = array();

							reset($this->balances);

							foreach ($this->balances as $balance)
							{
								$values[] = $this->helper->currency->display($balance->cr_amount, $balance->currency, null, null, 0);
							}

							echo implode(', ', $values);
						?>
					</span>
				</h5>
			</li>
		<?php endif; ?>

		<?php if ($showWithdrawal): ?>
			<li class="sparks-info span-2">
				<h5>
					<?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_WITHDRAWAL'); ?>
					<span class="txt-color-red">
						<i class="fa fa-arrow-circle-down"></i>&nbsp;
						<?php
							$values = array();

							reset($this->balances);

							foreach ($this->balances as $balance)
							{
								$values[] = $this->helper->currency->display($balance->dr_amount, $balance->currency, null, null, 0);
							}

							echo implode(', ', $values);
						?>
					</span>
				</h5>
			</li>
		<?php endif; ?>

		<?php if ($showBalance): ?>
			<li class="sparks-info span-2">
				<h5>
					<?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_BALANCE'); ?>
					<span class="txt-color-blue">
						<i class="fa fa-money"></i>&nbsp;
						<?php
							$values = array();

							reset($this->balances);

							foreach ($this->balances as $balance)
							{
								$values[] = $this->helper->currency->display($balance->diff_amount, $balance->currency, null, null, 0);
							}

							echo implode(', ', $values);
						?>
					</span>
				</h5>
			</li>
		<?php endif; ?>
		<li class="currency-toggle">
			<i class="fa fa-sort fa-lg"></i>
		</li>
	</ul>
	<div class="clearfix"></div>
</div>
