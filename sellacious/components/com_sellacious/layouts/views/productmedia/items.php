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
defined('_JEXEC') or die;

$options = array('client' => 2, 'debug' => 0);

$code = $this->state->get('productmedia.code');
$prev = null;

foreach ($this->items as $media)
{
	$args = new stdClass;

	$args->media = (object) $media;
	$args->field = (object) array('code' => $code);

	if (strtolower($media->files_group) != strtolower($prev))
	{
		echo JLayoutHelper::render('com_sellacious.formfield.productmedia.media-group', $args, '', $options);

		$prev = $media->files_group;
	}

	echo JLayoutHelper::render('com_sellacious.formfield.productmedia.media-row', $args, '', $options);
}

