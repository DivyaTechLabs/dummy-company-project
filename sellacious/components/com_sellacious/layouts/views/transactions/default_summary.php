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

/** @var  SellaciousViewTransactions $this */
?>
<script>
	jQuery(function ($) {
		$(document).ready(function () {
			var tState = 0;
			var $sparks = $('#sparks');
			$sparks.click(function () {
				$sparks.find('.sparks-info').addClass('hidden').filter('.span-' + tState).removeClass('hidden');
				tState = ++tState % 3;
			}).trigger('click');
		});
	});
</script>
<hr class="thin-line">
<?php
$c_state    = $this->state->get('list.currency', 'current');
$g_currency = $this->helper->currency->getGlobal('code_3');
$c_currency = $c_state == 'current' ? '' : ($c_state == 'original' ? null : $g_currency);

$cr_amount   = 0;
$dr_amount   = 0;
$diff_amount = 0;
$locked_bal  = 0;

foreach ($this->balances as $balance)
{
	if (isset($balance->locked_balance))
	{
		$locked_bal += $balance->locked_balance;
	}
	else
	{
		$cr_amount   += $this->helper->currency->convert($balance->cr_amount, $balance->currency, $g_currency, 5);
		$dr_amount   += $this->helper->currency->convert($balance->dr_amount, $balance->currency, $g_currency, 5);
		$diff_amount += $this->helper->currency->convert($balance->diff_amount, $balance->currency, $g_currency, 5);
	}
}
?>
<ul id="sparks" class="pull-right transaction-summary">
	<li></li>
	<li class="sparks-info span-0">
		<h5> <?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_REVENUE'); ?><span class="txt-color-greenDark">
				<i class="fa fa-arrow-circle-up"></i>&nbsp;<?php
				echo $this->helper->currency->display($cr_amount, $g_currency, null, null, 2); ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-0">
		<h5> <?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_WITHDRAWAL'); ?> <span class="txt-color-red">
				<i class="fa fa-arrow-circle-down"></i>&nbsp;<?php
				echo $this->helper->currency->display($dr_amount, $g_currency, null, null, 2); ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-0">
		<h5> <?php echo JText::_( 'COM_SELLACIOUS_TRANSACTION_TOTAL_LOCKED_BALANCE'); ?><span style="color: red;">
				<i class="fa fa-money"></i>&nbsp;<?php
				echo $this->helper->currency->display($locked_bal, $g_currency, null, null, 2); ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-0">
		<h5> <?php echo JText::_( 'COM_SELLACIOUS_TRANSACTION_TOTAL_BALANCE'); ?><span class="txt-color-blue">
				<i class="fa fa-money"></i>&nbsp;<?php
				echo $this->helper->currency->display($diff_amount, $g_currency, null, null, 2); ?>
			</span>
		</h5>
	</li>
	<?php
	$cr_amount   = 0;
	$dr_amount   = 0;
	$diff_amount = 0;
	$locked_bal  = 0;

	foreach ($this->balances as $balance)
	{
		if (isset($balance->locked_balance))
		{
			$locked_bal += $balance->locked_balance;
		}
		else
		{
			$cr_amount   += $this->helper->currency->convert($balance->cr_amount, $balance->currency, '', 5);
			$dr_amount   += $this->helper->currency->convert($balance->dr_amount, $balance->currency, '', 5);
			$diff_amount += $this->helper->currency->convert($balance->diff_amount, $balance->currency, '', 5);
		}
	}
	?>
	<li class="sparks-info span-1">
		<h5> <?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_REVENUE'); ?> </php><span class="txt-color-greenDark">
				<i class="fa fa-arrow-circle-up"></i>&nbsp;<?php
				echo $this->helper->currency->display($cr_amount, '', null, null, 2); ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-1">
		<h5> <?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_WITHDRAWAL'); ?> <span class="txt-color-red">
				<i class="fa fa-arrow-circle-down"></i>&nbsp;<?php
				echo $this->helper->currency->display($dr_amount, '', null, null, 2); ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-1">
		<h5> <?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_LOCKED_BALANCE'); ?> <span style="color: red;">
				<i class="fa fa-money"></i>&nbsp;<?php
				echo $this->helper->currency->display($locked_bal, '', null, null, 2); ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-1">
		<h5> <?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_BALANCE'); ?> <span class="txt-color-blue">
				<i class="fa fa-money"></i>&nbsp;<?php
				echo $this->helper->currency->display($diff_amount, '', null, null, 2); ?>
			</span>
		</h5>
	</li>

	<li class="sparks-info span-2">
		<h5> <?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_REVENUE'); ?> <span class="txt-color-greenDark">
		<i class="fa fa-arrow-circle-up"></i>&nbsp;<?php
				$values = array();
				reset($this->balances);
				foreach ($this->balances as $balance)
				{
					if (!isset($balance->locked_balance))
					{
						$values[] = $this->helper->currency->display($balance->cr_amount, $balance->currency, null, null, 2);
					}
				}
				echo implode(', ', $values);
				?></span>
		</h5>
	</li>
	<li class="sparks-info span-2">
		<h5> <?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_WITHDRAWAL'); ?> <span class="txt-color-red">
		<i class="fa fa-arrow-circle-down"></i>&nbsp;<?php
				$values = array();
				reset($this->balances);
				foreach ($this->balances as $balance)
				{
					if (!isset($balance->locked_balance))
					{
						$values[] = $this->helper->currency->display($balance->dr_amount, $balance->currency, null, null, 2);
					}
				}
				echo implode(', ', $values);
				?></span>
		</h5>
	</li>
	<li class="sparks-info span-2">
		<h5> <?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_LOCKED_BALANCE'); ?> <span style="color: red;">
		<i class="fa fa-money"></i>&nbsp;<?php
				$values = array();
				reset($this->balances);
				foreach ($this->balances as $balance)
				{
					if (isset($balance->locked_balance))
					{
						$values[] = $this->helper->currency->display($balance->locked_balance, $balance->currency, null, null, 2);
					}
				}
				echo implode(', ', $values);
				?></span>
		</h5>
	</li>
	<li class="sparks-info span-2">
		<h5> <?php echo JText::_('COM_SELLACIOUS_TRANSACTION_TOTAL_BALANCE'); ?> <span class="txt-color-blue">
		<i class="fa fa-money"></i>&nbsp;<?php
				$values = array();
				reset($this->balances);
				foreach ($this->balances as $balance)
				{
					if (!isset($balance->locked_balance))
					{
						$values[] = $this->helper->currency->display($balance->diff_amount, $balance->currency, null, null, 2);
					}
				}
				echo implode(', ', $values);
				?></span>
		</h5>
	</li>
	<li class="currency-toggle">
		<i class="fa fa-sort fa-lg"></i>
	</li>
</ul>

<div class="clearfix"></div>
<hr class="thin-line">
