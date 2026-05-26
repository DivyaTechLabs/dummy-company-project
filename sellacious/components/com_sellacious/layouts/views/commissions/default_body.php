<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

$data = array(
	'items'           => $this->items,
	'currency'        => $this->state->get('currency'),
	'expand_children' => true,
);
echo JLayoutHelper::render('com_sellacious.commission.list', $data);
