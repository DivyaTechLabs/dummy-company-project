<?php
/**
 * @version     2.6.2
 * @package     com_sellaciousreporting
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;

/**
 * Report list controller class.
 *
 * @since  1.6.0
 */
class SellaciousreportingControllerSreports extends SellaciousControllerAdmin
{
	/**
	 * Method to get a model object, loading it if required.
	 *
	 * @param   string  $name    The model name. Optional.
	 * @param   string  $prefix  The class prefix. Optional.
	 * @param   array   $config  Configuration array for model. Optional.
	 *
	 * @return  JModelLegacy  The model.
	 *
	 * @since   1.6.0
	 */
	public function getModel($name = 'Report', $prefix = 'SellaciousreportingModel', $config = null)
	{
		return parent::getModel($name, $prefix, $config);
	}

	/**
	 * Method to get all products preview of report
	 *
	 * @since   2.4.0
	 */
	public function getAllProductsPreviewAjax()
	{
		$abandoned = $this->app->input->get('abandoned');
		$id = $this->app->input->get('id');

		/** @var \SellaciousreportingModelReport $model */
		$model = $this->getModel();

		try
		{
			$items = $model->getReportProducts($abandoned, $id);
			$this->app->setUserState($this->option . '.all_products', $items);

			echo new JResponseJson('');
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}
}
