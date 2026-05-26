<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Sellacious\Marketplace\CrossReference\RelatedGroup;

extract($displayData);

/**
 * Layout variables
 * -----------------
 * @var   RelatedGroup[] $related_product_groups List of related product groups.
 * @var   int            $product_id             Product Id.
 * @var   string         $field_id               Id of the field.
 * @var   string         $field_name             Name of the field.
 * @var   bool           $allow_edit             Whether editing any group is allowed.
 * @var   bool           $allow_edit_own         Whether editing own group is allowed.
 */

/** @var stdClass $group */
foreach ($related_product_groups as $group):
	$data          = $displayData;
	$data['group'] = $group;
	echo JLayoutHelper::render('com_sellacious.formfield.relatedproductgroups.row', $data);
endforeach; ?>
