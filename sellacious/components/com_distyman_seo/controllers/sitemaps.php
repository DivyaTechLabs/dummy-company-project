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
defined('_JEXEC') or die('Restricted access');

class DistymanSeoControllerSitemaps extends SellaciousControllerAdmin
{
	/**
	 * @var		string	The name of the list view related to this
	 *
	 * @since   2.4.3
	 */
	protected $view_list = 'sitemaps';

	/**
	 * @var		string	The prefix to use with controller messages
	 *
	 * @since   2.4.3
	 */
	protected $text_prefix = 'COM_SELLACIOUS_CONFIG';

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
	public function getModel($name = 'Sitemaps', $prefix = 'DistymanSeoModel', $config = null)
	{
		return parent::getModel($name, $prefix, $config);
	}
}
