<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

use Sellacious\Media\Image\ImageHelper;

/** @var  stdClass  $displayData */
/** @var  JForm     $form */
$method    = $displayData;
$form      = $method->form;
$fieldsets = $form->getFieldsets();
$helper    = SellaciousHelper::getInstance();
$image     = ImageHelper::getImage('paymentmethod', $method->id, 'logo');
?>
<div class="payment-method <?php echo $method->checked?>" id="payment-method-<?php echo $method->id;?>">
	<?php if ($image): ?>
		<p><img class="payment-method-logo pull-left" src="<?php echo $image->getUrl() ?>" alt="<?php echo htmlspecialchars($method->title) ?>"/></p>
	<?php endif; ?>

	<?php
	$fee_text   = array();
	$g_currency = $helper->currency->getGlobal('code_3');

	if (abs($method->percent_fee) >= 0.0001)
	{
		$fee_text[] = sprintf('%s%%', rtrim(number_format($method->percent_fee, 4), '.0'));
	}

	if (abs($method->flat_fee) >= CURRENCY_PRECISION)
	{
		$fee_text[] = $helper->currency->display($method->flat_fee, $g_currency, '');
	}
	?>

	<?php if ($fee_text): ?>
		<div class="payment-fee pull-right"><?php
			echo JText::sprintf('COM_SELLACIOUSOPC_ORDER_PAYMENT_FEE_AMOUNT_PREFIX_LABEL', implode(' + ', $fee_text)); ?></div>
	<?php endif; ?>

	<div class="clearfix"></div>

	<?php if (isset($method->credit_limit)): ?>
		<?php $cr_limit = $helper->currency->display($method->credit_limit, $g_currency, ''); ?>
		<div class="payment-fee pull-right"><?php echo JText::sprintf('COM_SELLACIOUSOPC_ORDER_CREDIT_LIMIT_AMOUNT_PREFIX_LABEL', $cr_limit); ?></div>
	<?php endif; ?>

	<div class="clearfix"></div>

	<p><?php echo JText::_($method->description, true) ?></p>

	<form action="<?php echo JRoute::_('index.php') ?>" method="post" class="form-validate form-horizontal">
		<?php
		foreach ($fieldsets as $fs_key => $fieldset)
		{
			if ($fieldset->label)
			{
				echo '<h4>' . JText::_($fieldset->label, true) . '</h4>';
			}

			if ($fieldset->description)
			{
				echo '<p>' . JText::_($fieldset->description, true) . '</p>';
			}
			?>
			<div class="clearfix"></div>

			<table class="payment-table">
				<tbody>
				<?php
				$fields = $form->getFieldset($fieldset->name);

				foreach ($fields as $field)
				{
					if ($field->hidden)
					{
						echo $field->input;
					}
					elseif ($field->label)
					{
						?>
						<tr>
							<td style="width: 180px;" class="v-top"><?php echo $field->label; ?></td>
							<td><?php echo $field->input; ?></td>
						</tr>
						<?php
					}
					else
					{
						?>
						<tr>
							<td colspan="2"><?php echo $field->input; ?></td>
						</tr>
						<?php
					}
				}
				?>
				</tbody>
			</table>
			<?php
		}
		?>
	</form>
</div>
