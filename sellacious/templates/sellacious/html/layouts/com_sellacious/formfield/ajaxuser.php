<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
use Joomla\Registry\Registry;

defined('_JEXEC') or die;

/** @var  array  $displayData */
$field = (object) $displayData;

if (is_array($field->user))
{
	$ids    = array();
	$names  = array();
	$emails = array();

	foreach ($field->user as $user)
	{
		$registry = new Registry($user);
		$ids[]    = $registry->get('id');
		$names[]  = $registry->get('name');
		$emails[] = $registry->get('email');
	}

	$id    = implode(',', $ids);
	$name  = implode(',', $names);
	$email = implode(',', $emails);
}
else
{
	$user  = new Registry($field->user);
	$id    = $user->get('id');
	$name  = $user->get('name');
	$email = $user->get('email');
}

$multiple = isset($field->multiple) && $field->multiple == 'true' ? ' multiple="true"' : '';
?>
<div class="w100p jff-ajaxuser-container">
	<input type="text" value="<?php echo $email ?>" placeholder="Enter an email&hellip;" <?php echo $multiple;?>
		   class="<?php echo preg_replace('/required/i', '', $field->class) ?> jff-ajaxuser-ui" title=""/>
	<div class="input-legend form-control jff-ajaxuser-text"><?php echo $name ?></div>
	<input type="hidden" id="<?php echo $field->id ?>" name="<?php echo $field->name ?>"
		   value="<?php echo $id ?>" class="<?php echo $field->class ?> jff-ajaxuser-input" readonly/>
</div>
