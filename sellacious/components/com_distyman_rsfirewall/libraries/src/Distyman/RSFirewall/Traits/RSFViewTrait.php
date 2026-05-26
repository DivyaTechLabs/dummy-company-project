<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Distyman\RSFirewall\Traits;

// No direct access
defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Factory;
use JViewLegacy;

/**
 * Trait for rendering RSFirewall view
 *
 * @since   2.4.0
 */
trait RSFViewTrait
{
	/**
	 * Create view through RSFirewall component
	 *
	 * @param   array  $options  View options
	 *
	 * @return  JViewLegacy
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function createView($options = array())
	{
		if (!defined('JPATH_COMPONENT'))
		{
			define('JPATH_COMPONENT', JPATH_SITE . '/components/com_rsfirewall');
		}

		$options['base_path'] = JPATH_SITE . '/components/com_rsfirewall';
		$options['layout']    = 'default';
		$view                 = new JViewLegacy($options);
		$app                  = Factory::getApplication();

		// Allow view to be overridden by the template
		$view->addTemplatePath(JPATH_THEMES . '/' . $app->getTemplate() . '/html/com_rsfirewall/' . $view->getName());

		return $view;
	}
}
