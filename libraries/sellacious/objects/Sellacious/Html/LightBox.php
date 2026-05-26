<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Html;

// No direct access
defined('_JEXEC') or die;

use JHtml;
use JLayoutHelper;

/**
 * LightBox Popup class for Sellacious
 *
 * @since   2.4.2
 */
class LightBox
{
	/**
	 * @var    array  Array containing information for loaded files
	 *
	 * @since  2.4.2
	 */
	protected static $loaded = [];

	/**
	 * Method to load the LightBox Popup JavaScript framework into the document head
	 *
	 * @return  void
	 *
	 * @since   2.4.2
	 */
	public static function framework()
	{
		// Only load once
		if (!empty(static::$loaded[__METHOD__]))
		{
			return;
		}

		// Load jQuery
		JHtml::_('jquery.framework');

		JHtml::_('stylesheet', 'sellacious/ctech-lightbox.css', ['version' => 'auto', 'relative' => true]);
		JHtml::_('script', 'sellacious/ctech-lightbox.js', ['version' => 'auto', 'relative' => true]);

		static::$loaded[__METHOD__] = true;
	}

	/**
	 * Renders a Sellacious LightBox Popup
	 *
	 * @param   string  $id       Popup id attribute
	 * @param   string  $title    Popup Title
	 * @param   string  $body     HTML body inside LightBox Popup
	 * @param   array   $options  Options for the popup (showFooter)
	 *
	 * @return string
	 *
	 * @since   2.4.2
	 */
	public static function popup($id, $title = '', $body = '', $options = [])
	{
		$sig = md5(serialize(func_get_args()));

		if (isset(static::$loaded[__METHOD__][$sig]))
		{
			return '';
		}

		$params = [
			'id'    => $id,
			'title' => $title,
			'body'  => $body
		];

		$params['showFooter'] = isset($options['showFooter']) ? $options['showFooter'] : true;
		$params['posFixed']   = isset($options['posFixed']) ? $options['posFixed'] : true;

		static::$loaded[__METHOD__][$sig] = true;

		return JLayoutHelper::render('sellacious.ctech-lightbox.default', $params);
	}
}
