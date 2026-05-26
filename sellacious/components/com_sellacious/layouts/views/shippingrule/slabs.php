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
use Joomla\Utilities\ArrayHelper;

defined('_JEXEC') or die;

JHtml::_('jquery.framework');

/** @var  \SellaciousView  $this */
$app    = JFactory::getApplication();
$editId = $app->getUserState('com_sellacious.edit.shippingrule.id');

if (!$editId)
{
	echo '<div class="center">Not editing any record currently.</div>';

	return;
}

$methodName = $app->getUserState('com_sellacious.edit.shippingrule.data.method_name');
$ruleTitle  = $app->getUserState('com_sellacious.edit.shippingrule.data.title');

if (!$methodName)
{
	$slabs     = $this->helper->shippingRule->getSlabs($editId);
	$ruleTitle = $this->helper->shippingRule->loadResult(array('id' => $editId, 'list.select' => 'a.title'));
}
elseif ($methodName == 'slabs.price')
{
	$slabs = $app->getUserState('com_sellacious.edit.shippingrule.data.slabs.price_slabs');
	$slabs = $slabs ?: $this->helper->shippingRule->getSlabs($editId);
}
elseif ($methodName == 'slabs.weight')
{
	$slabs = $app->getUserState('com_sellacious.edit.shippingrule.data.slabs.weight_slabs');
	$slabs = $slabs ?: $this->helper->shippingRule->getSlabs($editId);
}
elseif ($methodName == 'slabs.quantity')
{
	$slabs = $app->getUserState('com_sellacious.edit.shippingrule.data.slabs.quantity_slabs');
	$slabs = $slabs ?: $this->helper->shippingRule->getSlabs($editId);
}
else
{
	$slabs = array();
}

if (is_string($slabs))
{
	$slabs = json_decode($slabs, true);
}

$jsonFile = ArrayHelper::getValue($slabs, 'data', null);

if ($jsonFile)
{
	$slabs = $this->helper->filestorage->extractFromFile($jsonFile);
}

$this->state->set('shippingrule.title', $ruleTitle);

if ($app->input->getCmd('format') == 'csv')
{
	echo $this->loadTemplate('csv', $slabs);
}
else
{
	echo $this->loadTemplate('html', $slabs);
}
