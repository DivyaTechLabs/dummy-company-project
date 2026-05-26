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
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var stdClass $displayData */
$address = new Joomla\Registry\Registry($displayData);
$address->set('address', trim($address->get('address'), '\t\n\r\0\x0B\x0C, '));
$address->def('id', 0);

$i       = (int) $address->get('id');
$options = array('control' => 'jform' . $i, 'name' => 'com_sellacious.address.form' . $i);
$helper  = SellaciousHelper::getInstance();
$form    = $helper->user->getAddressForm($options, $address->toArray());

$config  = ConfigHelper::getInstance('com_sellacious');
$country = $address->get('country', $config->get('shop_country'));
$fields  = $helper->user->sortFields($form, 'address', null, null, $country);
?>
<div class="address-form">
	<div class="address-form-content form-horizontal">

		<?php foreach ($fields as $field):
			if (!$field) continue; ?>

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
</div>
