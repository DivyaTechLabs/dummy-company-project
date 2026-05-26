<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;

/**
 * Money form field class for the Sellacious.
 *
 */
class JFormFieldWalletMoney extends JFormField
{
	/**
	 * The field type.
	 *
	 * @var  string
	 */
	protected $type = 'WalletMoney';

	/**
	 * Method to get the field options.
	 *
	 * @return  string  The field option objects.
	 * @since   1.6
	 */
	protected function getInput()
	{
		$helper   = SellaciousHelper::getInstance();
		$required = $this->required ? 'required ' : '';
		$value    = $this->value;

		$value  = is_array($value) ? $value : array();
		$value  = array_merge($value, array('amount' => 0, 'currency' => ''));
		$userId = $this->form->getValue('user_id');

		$config     = ConfigHelper::getInstance('com_sellacious');
		$currency   = $helper->currency->getGlobal();
		$denotation = $config->get('currency_denotation', 'symbol');
		$balances   = array();

		if ($userId)
		{
			$balances = $helper->transaction->getBalance($userId);
			$currency = $helper->currency->forUser($userId);
		}

		JHtml::_('jquery.framework');
		JHtml::_('script', 'com_sellacious/util.float-val.js', array('version' => S_VERSION_CORE, 'relative' => true));
		JHtml::_('script', 'com_sellacious/util.truncate_decimal.js', array('version' => S_VERSION_CORE, 'relative' => true));

		$bal_assoc = ArrayHelper::pivot($balances, 'currency');
		$bal_json  = json_encode($bal_assoc);

		$balance_limited_msg    = JText::_('COM_SELLACIOUS_WALLET_BALANCE_LOW_VALUE_UPDATED');
		$placeholder            = JText::_('COM_SELLACIOUS_INPUT_PLACEHOLDER_AMOUNT', true);
		$currentBalance         = JText::_('COM_SELLACIOUS_WALLET_CURRENT_BALANCE');
		$balanceAfterWithdrawal = JText::_('COM_SELLACIOUS_WALLET_BALANCE_REMAINING_AFTER_WITHDRAWAL');
		$decimalPlaces          = $currency->decimal_places;

		$html = <<<HTML
			<div class="input-group">
				<input type="text" name="{$this->name}[amount]" value="{$value['amount']}" id="{$this->id}_amount"
						class="form-control w100px {$required}" data-float="{$decimalPlaces}" placeholder="{$placeholder}"/>
				<label class="btn btn-default disabled"><span class="">{$currency->code_3}</span></label>
			</div>
			<div class="btn btn-default strong" id="{$this->id}_balance">{$currentBalance}</div>
			<div class="strong w100p" id="{$this->id}_after" 
						style="padding-top: 6px;">{$balanceAfterWithdrawal}</div>
			<input type="hidden" name="{$this->name}[currency]" id="{$this->id}_currency" value="{$currency->code_3}">
			<input type="hidden" name="{$this->name}[currency_symbol]" id="{$this->id}_currency_symbol" value="{$currency->symbol}">
			<input type="hidden" name="{$this->name}[currency_denotation]" id="{$this->id}_currency_denotation" value="{$denotation}">
			<script>
				jQuery(document).ready(function($) {
					var balances = {$bal_json};
					balances.length || $('#{$this->id}_balance,#{$this->id}_after').addClass('hidden');
					$('#{$this->id}_currency,#{$this->id}_amount').on('change keyup', function(e) {
						var ela = $('#{$this->id}_amount');
						var elc = $('#{$this->id}_currency');
						var els = $('#{$this->id}_currency_symbol');
						var eld = $('#{$this->id}_currency_denotation');
						var elb = $('#{$this->id}_balance');
						var elr = $('#{$this->id}_after');
						var decimalPlaces = {$decimalPlaces};
						var defaultVal = 0.00.toFixed(decimalPlaces);

						balances.length ? elr.addClass('hidden') && elb.addClass('hidden') : elr.removeClass('hidden') && elb.removeClass('hidden');

						var currency = elc.val() || '';
						var currency_symbol = els.val() || '';
						var currency_denotation = eld.val() || 'symbol';
						var amount = ela.val();
						
						var balance = balances[currency] ? balances[currency]['display'] || defaultVal : defaultVal;
						var bal_v = balances[currency] ? balances[currency]['amount'] || 0 : 0;
						var c_bal = Math.max(0, bal_v);

						if (e.type === 'change' && (amount > c_bal)) {
							ela.val(amount = c_bal).trigger('change');
							Joomla.renderMessages({info: ['{$balance_limited_msg}']});
						}

						var rem = bal_v - amount;
						rem = rem.truncateDecimal(decimalPlaces, 2);
						rem = currency_denotation === 'symbol' ? currency_symbol + rem : rem + ' ' + currency;
						elb.find('span').text(balance);
						elr.find('span').text(rem);
					}).triggerHandler('change');                  

					$('#jform_user_id').change(function() { 
						let userId = $('#jform_user_id').val()
						let paths = Joomla.getOptions('system.paths', {});
						let baseUrl = (paths.base || paths.root || '') + '/index.php';
						
						$.ajax({
							url: baseUrl + '?option=com_sellacious&task=transaction.getWalletBalanceAjax',
							type: 'POST',
							dataType: 'json',
							cache: false,
							data: {user_id: userId}
						}).done(function (response) {
							$.each(response.data, function (index, value) {
								balances[value.currency] = value
							})

							let newCurrency = response.data[0].convert_currency;
							$('#{$this->id}_currency').val(newCurrency).trigger('change');
						})
					})
				});
			</script>
HTML;

		return $html;
	}
}
