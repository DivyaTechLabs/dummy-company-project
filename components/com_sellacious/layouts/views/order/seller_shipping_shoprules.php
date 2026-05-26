<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die;

/** @var  array   $displayData */
/** @var  array   $shipping_shoprules */
/** @var  array   $sellers */

extract($displayData);

foreach ($shipping_shoprules as $sellerUid => $sellerRules)
{
	$sellerName = $sellers[$sellerUid]->seller_name;

	if (preg_match('/P[0-9]+V[0-9]+S[0-9]+/', key($sellerRules)))
	{
		foreach ($sellerRules as $itemUid => $itemRules)
		{
			$productTitle = '';

			foreach ($items as $oi)
			{
				if ($oi->item_uid === $itemUid)
				{
					$productTitle = $oi->product_title;
					break;
				}
			}

			$label = $productTitle . '<br> ('. $sellerName . ')';
			echo JLayoutHelper::render('views.order.shipping_shoprules', array('rules' => $itemRules, 'label' => $label));
		}
	}
	else
	{
		echo JLayoutHelper::render('views.order.shipping_shoprules', array('rules' => $sellerRules, 'label' => $sellerName));
	}
}
