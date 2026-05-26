<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Saurabh Sabharwal <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Html\Bootstrap;

use JLayoutHelper;

/**
 * Modal class for ctech-bootstrap
 *
 * @since    2.4.0
 */

class Modal
{
	/**
	 * @var    array  Array containing information for loaded files
	 * @since 2.4.0
	 */
	protected static $loaded = array();

	/**
	 * Displays a ctech-bootstrap modal
	 *
	 * @param   int     $id       Id of the modal
	 * @param   string  $header   html markup of the modal header
	 * @param   string  $body     html markup of the modal body
	 * @param   string  $footer   html markup of the modal footer
	 * @param   array   $options  Options for the modal (Animate, Scrollable, V-centered, Header, url, width, height, size, backdrop)
	 *
	 * @return  string  HTML markup for a ctech-bootstrap modal
	 *
	 * @since   2.4.0
	 */
	public static function modal($id, $header = '', $body = '', $footer = '', $options = array())
	{
		$sig = md5(serialize(func_get_args()));

		if (isset(static::$loaded[__METHOD__][$sig]))
		{
			return '';
		}

		$params        = array();
		$dialogClasses = '';
		$backdrop      = 'data-backdrop="true"';
		$animation     = !isset($options['animate']) || (is_bool($options['animate']) && $options['animate']) ? 'ctech-fade' : $options['animate'];

		$dialogClasses .= isset($options['scrollable']) && $options['scrollable'] ? ' ctech-modal-dialog-scrollable' : '';
		$dialogClasses .= isset($options['v-centered']) && $options['v-centered'] ? ' ctech-modal-dialog-centered' : '';

		$showHeader    = isset($options['header']) ? $options['header'] : true;
		$url           = isset($options['url']) ? $options['url'] : '';
		$contentClass  = isset($options['contentClass']) ? $options['contentClass'] : '';

		if ($url)
		{
			$width  = isset($options['width']) ? $options['width'] : '800';
			$height = isset($options['height']) ? $options['width'] : '600';
		}
		else
		{
			$width  = 0;
			$height = 0;
		}

		if (isset($options['size']))
		{
			switch ($options['size'])
			{
				case 'small':
					$dialogClasses .= ' ctech-modal-sm';
					break;
				case 'large':
					$dialogClasses .= ' ctech-modal-lg';
					break;
				case 'x-large':
					$dialogClasses .= ' ctech-modal-xl';
					break;
				default:
					break;
			}
		}

		if (isset($options['backdrop']))
		{
			switch ($options['backdrop'])
			{
				case false:
					$backdrop = '';
					break;
				case 'static':
					$backdrop = 'data-backdrop="static"';
					break;
				default:
					$backdrop = 'data-backdrop="true"';
			}
		}

		if ($url)
		{
			$params['url']    = $url;
			$params['width']  = $width;
			$params['height'] = $height;
		}
		else
		{
			$params['body'] = $body;
		}

		if ($id)
		{
			$params['id'] = $id;
		}

		if ($header)
		{
			$params['header'] = $header;
		}

		if ($footer)
		{
			$params['footer'] = $footer;
		}

		if ($backdrop)
		{
			$params['backdrop'] = $backdrop;
		}

		if ($animation)
		{
			$params['animation'] = $animation;
		}

		if ($dialogClasses)
		{
			$params['classes'] = $dialogClasses;
		}

		$params['showHeader']  = $showHeader;

		$params['contentClass']  = $contentClass;

		static::$loaded[__METHOD__][$sig] = true;

		return JLayoutHelper::render('sellacious.ctech-bootstrap.modal', $params);
	}
}
