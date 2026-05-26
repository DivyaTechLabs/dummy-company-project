<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;
use Sellacious\Toolbar\Button\CustomButton;
use Sellacious\Toolbar\Toolbar;
use Sellacious\User\Export\ManufacturerSellerExport;
use Sellacious\User\Import\ManufacturerSellerImport;

/**
 * View class for a list of Manufacturers
 *
 * @since  2.4.0
 */
class SellaciousViewManufacturers extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $action_prefix = 'manufacturer';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_item = 'manufacturer';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_list = 'manufacturers';

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  1.6
	 */
	protected function addToolbar()
	{
		$this->setPageTitle();

		$access    = AccessHelper::getAllowed('com_sellacious');
		$sellerUid = $this->state->get('manufacturer.alias_uid');

		if ($sellerUid > 0)
		{
			$toolbar = Toolbar::getInstance();

			if ($access->get('manufacturer.alias.import'))
			{
				// Import button
				$forceCheckImport = $this->app->input->getInt('force_check_import') === 1;
				$import           = new ManufacturerSellerImport($sellerUid);
				$isImportRunning  = $import->checkStatus();
				$importDisabled   = $forceCheckImport || $isImportRunning ? ' disabled' : '';
				$importActive     = $forceCheckImport || $isImportRunning ? ' import-active' : '';

				$dataImport = [
					'iconClass' => 'upload',
					'btnClass'  => 'button-import btn btn-small btn-primary' . $importActive . $importDisabled,
					'text'      => 'COM_SELLACIOUS_MANUFACTURERS_IMPORT_TOOLBAR_LABEL'
				];
				$btnImport  = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataImport));

				$toolbar->appendButton($btnImport);
			}

			if ($access->get('manufacturer.alias.export'))
			{
				// Export button
				$forceCheckExport = $this->app->input->getInt('force_check_export') === 1;
				$export           = new ManufacturerSellerExport($sellerUid);
				$isExportRunning  = $export->checkStatus();
				$exportDisabled   = $forceCheckExport || $isExportRunning ? ' disabled' : '';
				$exportActive     = $forceCheckExport || $isExportRunning ? ' export-active' : '';

				$toolbar    = Toolbar::getInstance();
				$dataExport = [
					'iconClass' => 'download',
					'btnClass'  => 'button-export btn btn-small btn-primary' . $exportActive . $exportDisabled,
					'text'      => 'COM_SELLACIOUS_MANUFACTURERS_EXPORT_TOOLBAR_LABEL',
					'task'      => 'manufacturers.export'
				];
				$btnExport  = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataExport));

				$toolbar->appendButton($btnExport);
			}
		}
	}
}
