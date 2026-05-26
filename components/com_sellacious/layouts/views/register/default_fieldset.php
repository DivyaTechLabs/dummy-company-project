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

/** @var  \stdClass  $tplData */
$fieldset = $tplData[0];

$custom = isset($tplData[1]) && $tplData[1] === 'custom';

/** @var SellaciousViewUser $this */
if ($fieldset->name === 'address')
{
	$config = ConfigHelper::getInstance('com_sellacious');
	$fields = $this->helper->user->sortFields($this->form, 'register', 'address', 'address', $config->get('shop_country'));
}
else
{
	$fields = $this->form->getFieldset($fieldset->name);
}

if (array_filter($fields, function ($field) { return !$field->hidden; })):
	echo JHtml::_('ctechBootstrap.addTab', 'profile_tabs_' . $fieldset->name, JText::_($fieldset->label), 'profile_tabs'); ?>
	<div class="ctech-wrapper custom-attributes-container">
		<?php echo JLayoutHelper::render('com_sellacious.form.fieldset', $fields, '', array('debug' => 0)); ?>
	</div>
	<div class="clearfix"></div><?php
	echo JHtml::_('ctechBootstrap.endTab');
else:
	foreach ($fields as $field):
		echo $field->input;
	endforeach;
endif;
