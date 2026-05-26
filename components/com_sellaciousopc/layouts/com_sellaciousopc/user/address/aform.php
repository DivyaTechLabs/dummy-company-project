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
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var stdClass $displayData */
$helper  = SellaciousHelper::getInstance();
$config  = ConfigHelper::getInstance('com_sellacious');

$address = new Joomla\Registry\Registry($displayData);
$address->set('address', trim($address->get('address'), "\t\n\r\0\x0B\x0C, "));
$address->def('id', 0);

$aform 	 = $address->get("aform", 'aform');

$i       = (int) $address->get('id');
$options = array('control' => $aform . $i, 'name' => 'com_sellacious.address.' . $aform . $i);
$form    = $helper->user->getAddressForm($options, $address->toArray());
$country = $address->get('country', $config->get('shop_country'));
$fields  = $helper->user->sortFields($form, 'address', null, null, $country);
?>
<form class="opc-address-form">
	<div class="opc-address-form-content">

		<?php foreach ($fields as $field): ?>
			<?php if ($field->fieldname == 'id'): ?>
				<?php echo $field->input ?>
			<?php else: ?>
				<div class="control-group">
					<div class="control-label text-left"><?php echo $field->label ?></div>
					<div class="controls"><?php echo $field->input ?></div>
				</div>
			<?php endif; ?>
		<?php endforeach; ?>

	</div>
	<?php if($aform == "sform")
		{
			?>
			<input type="hidden" name="set_shipping" value="1">
		<?php
		}
	else if($aform == "bform")
		{
			?>
			<input type="hidden" name="set_billing" value="1">
			<?php
		}
	?>
</form>
