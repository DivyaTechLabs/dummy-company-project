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
use Sellacious\Toolbar\Button\StandardButton;
use Sellacious\Toolbar\ButtonGroup;
use Sellacious\Toolbar\Toolbar;

defined('_JEXEC') or die;

/**
 * View class for a list of Sellacious.
 */
class SellaciousViewFields extends SellaciousViewList
{
	/** @var  string */
	protected $action_prefix = 'field';

	/** @var  string */
	protected $view_item = 'field';

	/** @var  string */
	protected $view_list = 'fields';

	/** @var  bool */
	protected $is_nested = true;

	/**
	 * Method to preprocess data before rendering the display.
	 *
	 * @return  void
	 */
	protected function prepareDisplay()
	{
		if ($this->filterForm instanceof JForm)
		{
			// Update context for filter group but not for batch group.
			$context = $this->state->get('filter.context', '');
			$this->filterForm->setFieldAttribute('fieldgroup', 'context', $context, 'filter');
		}

		foreach ($this->items as $item)
		{
			$this->ordering[$item->parent_id][] = $item->id;
		}

		parent::prepareDisplay();
	}

	/**
	 * Add the page title and the toolbar.
	 *
	 * @since   1.6.0
	 */
	protected function addToolbar()
	{
		parent::addToolbar();

		$toolbar = Toolbar::getInstance();
		$group   = $toolbar->getGroup('state');
		$context = $this->state->get('filter.context');
		$type    = $this->state->get('filter.type');

		if (count($this->items) && $this->helper->access->check('field.edit'))
		{
			$group->appendButton(new StandardButton('require', 'COM_SELLACIOUS_FIELD_REQUIRED_BUTTON', $this->view_list . '.setRequired', true));
			$group->appendButton(new StandardButton('notrequire', 'COM_SELLACIOUS_FIELD_NOT_REQUIRED_BUTTON', $this->view_list . '.setNotRequired', true));

			if ($context == 'product')
			{
				$group->appendButton(new StandardButton('filterable', 'COM_SELLACIOUS_FIELD_FILTERABLE_BUTTON', $this->view_list . '.setFilterable', true));
				$group->appendButton(new StandardButton('notfilterable', 'COM_SELLACIOUS_FIELD_NOT_FILTERABLE_BUTTON', $this->view_list . '.setNotFilterable', true));
				$group->appendButton(new StandardButton('sortable', 'COM_SELLACIOUS_FIELD_SORTABLE_BUTTON', $this->view_list . '.setSortable', true));
				$group->appendButton(new StandardButton('notsortable', 'COM_SELLACIOUS_FIELD_NOT_SORTABLE_BUTTON', $this->view_list . '.setNotSortable', true));
				$group->appendButton(new StandardButton('unique', 'COM_SELLACIOUS_FIELD_UNIQUE_BUTTON', $this->view_list . '.setUnique', true));
				$group->appendButton(new StandardButton('notunique', 'COM_SELLACIOUS_FIELD_NOT_UNIQUE_BUTTON', $this->view_list . '.setNotUnique', true));

				if (!$type || $type == 'text')
				{
					$group->appendButton(new StandardButton('checkmark-2', 'COM_SELLACIOUS_FIELD_TEXT_ENABLE_SORT_VALUES_ALPHANUMERICALLY_BUTTON', $this->view_list . '.enableAlphaNumSorting', true));
					$group->appendButton(new StandardButton('cancel-2', 'COM_SELLACIOUS_FIELD_TEXT_DISABLE_SORT_VALUES_ALPHANUMERICALLY_BUTTON', $this->view_list . '.disableAlphaNumSorting', true));
				}
			}
		}
	}
}
