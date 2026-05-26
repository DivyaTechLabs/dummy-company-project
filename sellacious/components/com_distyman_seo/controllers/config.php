<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access to this file
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die('Restricted access');

class DistymanSeoControllerConfig extends SellaciousControllerForm
{
	/**
	 * @var		string	The name of the list view related to this
	 *
	 * @since   2.4.3
	 */
	protected $view_list = 'config';

	/**
	 * @var		string	The prefix to use with controller messages
	 *
	 * @since   2.4.3
	 */
	protected $text_prefix = 'COM_DISTYMAN_SEO_CONFIG';

	/**
	 * @var  string
	 *
	 * @since   2.4.3
	 */
	protected $option = 'com_distyman_seo';

	/**
	 * Method to get a model object, loading it if required.
	 *
	 * @param   string  $name    The model name. Optional.
	 * @param   string  $prefix  The class prefix. Optional.
	 * @param   array   $config  Configuration array for model. Optional.
	 *
	 * @return  JModelLegacy  The model.
	 *
	 * @since   2.4.3
	 */
	public function getModel($name = 'Config', $prefix = 'DistymanSeoModel', $config = null)
	{
		return parent::getModel($name, $prefix, $config);
	}

	/**
	 * Method to reset the config to default values
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.5
	 */
	public function reset()
	{
		$this->setRedirect($this->getReturnURL());

		$config = ConfigHelper::getInstance('com_distyman_seo');

		$config->clear();

		$defaultConfig = JPATH_SELLACIOUS . '/components/com_distyman_seo/models/forms/config/default.json';

		if (JFile::exists($defaultConfig))
		{
			$defaultValues = file_get_contents($defaultConfig);
			$defaultValues = json_decode($defaultValues, true);

			$config->bind($defaultValues);
		}

		$config->store();

		$this->app->enqueueMessage(JText::_($this->text_prefix . '_CONFIGURATION_RESET'));
	}
}
