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

/**
 * View class for a list of reports.
 *
 * @since  1.6.0
 */
class SellaciousreportingViewSreports extends SellaciousViewList
{
	/** @var  string */
	protected $action_prefix = 'sreport';

	/** @var  string */
	protected $view_item = 'sreport';

	/** @var  string */
	protected $view_list = 'sreports';

	/** @var  string */
	protected $handler;

	/** @var  int */
	protected $reportId;

	public function display($tpl = null)
	{
		/** @var  SellaciousreportingModelSreports $model*/
		$model = $this->getModel();

		/** @var  \SellaciousHelper $this*/
		$helper = SellaciousHelper::getInstance();

		$this->state = $this->get('State');
		$this->items = $this->get('Items');
		$this->handler = $model->getHandler();

		$app = JFactory::getApplication();
		$input = JFactory::getApplication()->input;

		$this->reportId  = $input->get('id', 0, 'uint');
		$exportAll = $input->get('export_all', 1, 'int');
		$handlerName = strtolower($this->handler->getName());

		$filename = $handlerName . "_report_" . date("Y-m-d_H-i", time());

		if ($exportAll)
		{
			$this->handler->setUserFilter(array());

			$list = $this->handler->getList();
		}
		else
		{
			$activeFilters = $model->getActiveFilters();
			$userFilters = $this->handler->getUserFilter();
			$userFilters = array_merge($userFilters, $activeFilters);

			$this->handler->setUserFilter($userFilters);

			$list = $this->handler->getList();
		}

		// Remove html tags
		if ($list)
		{
			foreach ($list as $item)
			{
				foreach ($item as $key => $value)
				{
					$item->$key = strip_tags($value);
				}
			}
		}

		$csvData     = array();
		$colTitleArray = array();

		$columns = $this->handler->getColumns();

		foreach ($columns as $column)
		{
			$colTitleArray[] = $column->title;
		}

		$csvItemList = (array) $list;

		if ($handlerName == 'cart' && in_array('View Products', $colTitleArray))
		{
			$key = array_keys($colTitleArray,"View Products");
			unset($colTitleArray[$key[0]]);

			$csvItemList = $model->getCSVList($colTitleArray, $csvItemList);
		}

		$csvData[] = $colTitleArray;

		foreach ($csvItemList as $item)
		{
			$itemCSV = array();

			foreach ($item as $key => $value)
			{
				if ($handlerName == 'cart' && ($key == 'id' || $key == 'isAbandoned'))
				{
					continue;
				}

				$itemCSV[] = (string) $value;
			}

			$csvData[] = $itemCSV;
		}

		// Set CSV headers
		header("Content-type: text/csv");
		header("Content-Disposition: attachment; filename=" . htmlspecialchars($filename) . ".csv");
		header("Pragma: no-cache");
		header("Expires: 0");

		echo $helper->core->array2csv($csvData);
		jexit();
	}
}
