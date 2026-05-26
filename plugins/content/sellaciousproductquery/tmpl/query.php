<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;

/**
 * @var  Registry  $params
 * @var  string    $url
 */
$config = ConfigHelper::getInstance('com_sellacious');

$show_product_detail = $config->get('product_detail_page', 0);

if ($params->get('link'))
{
	if ($show_product_detail == 1)
	{
		?><a target="_blank" href="<?php echo $url ?>"
		 class="product-external-link hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_PRODUCT_QUERY_OPEN_PRODUCT_BUTTON') ?>">
		<i class="fa fa-external-link" aria-hidden="true"></i></a><?php
	}
}

/** @var  stdClass[] $fields */
foreach ($fields as $field)
{
	?>
	<div><strong><?php echo $field->title ?></strong><?php echo $field->value ?></div><?php
}
