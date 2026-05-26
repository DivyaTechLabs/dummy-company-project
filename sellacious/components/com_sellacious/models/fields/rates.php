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

/**
 * Form Field class for rates.
 *
 */
class JFormFieldRates extends JFormField
{
	/**
	 * The field type.
	 *
	 * @var  string
	 */
	protected $type = 'Rates';

	/**
	 * Method to get the field options.
	 *
	 * @return  string  The field option objects.
	 * @since   1.6
	 */
	protected function getInput()
	{
		JHtml::_('jquery.framework');

		$helper = SellaciousHelper::getInstance();
		$doc    = JFactory::getDocument();

		if (!is_scalar($this->value))
		{
			$this->value = null;
		}

		$data   = (object)get_object_vars($this);
		$scope  = (string)$this->element['currency'];

		if ($scope == 'global' || $scope == '')
		{
			$data->currency = $helper->currency->getGlobal('code_3');
			$data->currencyClass = 'g-currency';

			$decimals = (int) $helper->currency->getGlobal('decimal_places');
			$decimals = $decimals ?: 2;
		}
		elseif ($scope == 'current')
		{
			$data->currency = $helper->currency->current('code_3');
			$data->currencyClass = 'c-currency';

			$decimals = (int) $helper->currency->current('decimal_places');
			$decimals = $decimals ?: 2;
		}
		else
		{
			$user_id = $this->form->getValue($scope, null);
			$data->currency = $helper->currency->forUser($user_id, 'code_3');
			$data->currencyClass = 'u-currency';

			$decimals = (int) $helper->currency->forUser($user_id, 'decimal_places');
			$decimals = $decimals ?: 2;
		}

		$js = $this->getScript($decimals);
		$doc->addScriptDeclaration($js);

		return JLayoutHelper::render('joomla.formfield.rates.input', $data, '', array('debug' => 0));
	}

	/**
	 * @param    int     $decimals  Rounding off decimals
	 * @return   string
	 *
	 * @since    2.4.0
	 */
	protected function getScript($decimals = 2)
	{
		$js = <<<JS
			jQuery(function($) {
				$(document).ready(function() {
					var wrapper = $('#{$this->id}_wrap');

					var choices = wrapper.find('input[type="radio"]');

					var fractionDigits = {$decimals};
					
					wrapper.find('label,input[type="radio"]').click(function() {
						var input = $('#{$this->id}_ui');
						var inputH = $('#{$this->id}');
						var type = $(this).is('input') ? $(this).val() : $(this).find('input').val();
						var amt = input.val();
						amt = parseFloat(amt.replace(/%/g, ''));
						amt = isNaN(amt) ? '0.00' : amt.toFixed(type == '%' ? 2 : fractionDigits);
						input.val(amt + type);
						inputH.val(amt + type);
					});

					$('#{$this->id}_ui').change(function() {
						var amt = $(this).val();
						var type = /%$/.test(amt) ? '%' : '';
						amt = parseFloat(amt.replace(/%/g, ''));
						amt = isNaN(amt) ? '0.00' : amt.toFixed(type == '%' ? 2 : fractionDigits);
						$(this).val(amt);
						choices.filter('[value="'+type+'"]').click();
					}).trigger('change');
				});
			});
JS;

		return $js;
	}
}
