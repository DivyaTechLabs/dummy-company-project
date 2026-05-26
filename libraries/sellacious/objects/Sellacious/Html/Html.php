<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Html;

use Exception;
use JApplicationHelper;
use JDocumentHtml;
use JFactory;
use JHtml;
use JPath;

/**
 * @package  Ctech class for importing various media files
 *
 * @since    2.4.0
 */
class Html
{
	/**
	 * List of all vue template ids
	 *
	 * @since   2.4.0
	 */
	protected static $vueTemplates = array();

	/**
	 * Function to include Bootstrap media files
	 *
	 * @param   array  $options  Options
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function bootstrap($options = array('js' => true, 'css' => true))
	{
		$doc = JFactory::getDocument();

		if (!isset($options['css']) || $options['css'])
		{
			if ($doc->direction == 'ltr')
			{
				JHtml::_('stylesheet', 'sellacious/ctech-bootstrap.css', array('version' => S_VERSION_CORE, 'relative' => true));
			}
			elseif ($doc->direction == 'rtl')
			{
				JHtml::_('stylesheet', 'sellacious/ctech-bootstrap-rtl.css', array('version' => S_VERSION_CORE, 'relative' => true));
			}
			JHtml::_('stylesheet', 'sellacious/ctech-colors.css', array('version' => S_VERSION_CORE, 'relative' => true));
		}

		if (!isset($options['js']) || $options['js'])
		{
			JHtml::_('script', 'sellacious/popper.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
			JHtml::_('script', 'sellacious/ctech-bootstrap.js', array('version' => S_VERSION_CORE, 'relative' => true));
		}
	}

	/**
	 * Function to include select2 media files
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function select2()
	{
		JHtml::_('jquery.framework');
		JHtml::_('script', 'com_sellacious/plugin/select2-3.5/select2.js', array('version' => S_VERSION_CORE, 'relative' => true));
		JHtml::_('stylesheet', 'com_sellacious/plugin/select2-3.5/select2.css', array('version' => S_VERSION_CORE, 'relative' => true));
	}

	/**
	 * Load the clipboard JS utility
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function clipboardjs()
	{
		JHtml::_('script', 'com_sellacious/plugin/clipboardjs/clipboard.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
		JHtml::_('script', 'com_sellacious/util.clipboardjs.hook.js', array('version' => S_VERSION_CORE, 'relative' => true));
	}

	/**
	 * Function to register vue templates files
	 *
	 * @param   string  $templateId  Id of the vue template
	 * @param   string  $path        Path to vue template file
	 * @param   array   $options     Optional custom options (relative, component, client...)
	 *                               If 'relative' is FALSE (default), $path is assumed to be absolute file path
	 *                               If 'relative' is TRUE, $path is assumed to be relative to various override paths
	 *                               Otherwise, $path is relative only to the given client's base path only
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function vueTemplate($templateId, $path, array $options = array())
	{
		$index = strtolower($templateId);

		if (!array_key_exists($index, self::$vueTemplates))
		{
			try
			{
				$absPath = static::getTemplatePath($path, $options);

				if ($absPath)
				{
					self::$vueTemplates[$index] = $absPath;

					/** @var  JDocumentHtml  $doc */
					$doc     = JFactory::getDocument();
					$content = file_get_contents($absPath);
					$tag     = sprintf('<script type="text/x-template" id="%s">%s</script>', $templateId, $content);

					$doc->addCustomTag($tag);
				}
			}
			catch (Exception $e)
			{
				// Ignore, path will not be loaded
			}
		}
	}

	/**
	 * Compute the files to be included
	 *
	 * @param   string  $file     Path to file
	 * @param   array   $options  Optional custom options (relative, component, client...)
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected static function getTemplatePath($file, array $options = array())
	{
		$relative = isset($options['relative']) ? $options['relative'] : false;

		// If relative is false (default, if omitted), assumed absolute file path
		if ($relative === false)
		{
			return is_file($file) ? $file : null;
		}

		$app      = JFactory::getApplication();
		$clientId = isset($options['client']) ? $options['client'] : $app->getClientId();
		$client   = JApplicationHelper::getClientInfo($clientId);
		$paths    = array();

		// If relative is true, assume to be relative to various override paths
		if ($relative === true)
		{
			$template  = $app->getTemplate();
			$component = isset($options['component']) ? $options['component'] : null;

			if ($component)
			{
				$paths[] = JPATH_THEMES . '/' . $template . '/html/layouts/' . $component;
				$paths[] = $client->path . '/components/' . $component . '/layouts';
			}

			$paths[] = JPATH_THEMES . '/' . $template . '/html/layouts';
			$paths[] = JPATH_ROOT . '/layouts';
		}
		// Otherwise, assume to be relative to given client's base path only
		else
		{
			$paths[] = $client->path;
		}

		return JPath::find($paths, $file);
	}

	/**
	 * Load the alert JS utility
	 *
	 * @return  void
	 *
	 * @since   2.4.3
	 */
	public static function alert()
	{
		JHtml::_('jquery.framework');
		JHtml::_('script', JPATH_SELLACIOUS_DIR . '/templates/sellacious/js/notification/SmartNotification.js', array('version' => S_VERSION_CORE, 'relative' => false));
		JHtml::_('script', 'com_sellacious/util.alert.js', array('version' => S_VERSION_CORE, 'relative' => true));
	}
}
