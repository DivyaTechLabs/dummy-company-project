<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Form\Form;
use Sellacious\CustomField\Category\CategoryCustomField;
use Sellacious\CustomField\Migration\CategoryCustomFieldMigration;
use Sellacious\Event\EventHelper;

/**
 * Custom fields class for the Sellacious
 *
 * @since   2.4.0
 */
class SellaciousFormFieldCustomFields extends JFormField
{
	/**
	 * The field type
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'CustomFields';

	/**
	 * Name of the layout being used to render the field
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $layout = 'com_sellacious.formfield.customfields.customfields';

	/**
	 * The list of possible overrides which are allowed for field
	 *
	 * @var  array
	 *
	 * @since   2.4.1
	 */
	protected $params;

	/**
	 * @param   Form  $form
	 *
	 * @since   2.4.1
	 */
	public function __construct($form = null)
	{
		parent::__construct($form);

		$this->loadOverridableOptions();
	}

	/**
	 * Load possible overridable options
	 *
	 * @since   2.4.1
	 */
	private function loadOverridableOptions()
	{
		$params = array();

		$event = EventHelper::trigger('onCategoryCustomFieldsOverrideOptionsLoaded', array('context' => 'com_sellacious.category', 'columns' => &$params));

		$this->params = $event->getArgument('columns');
	}

	/**
	 * @return  string  The field input markup.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getInput()
	{
		if ($this->value)
		{
			$this->value = array_filter((array) $this->value);

			return parent::getInput();
		}

		$lang   = JFactory::getLanguage()->getTag();
		$catId  = (int) $this->element['category_id'];
		$cf     = new CategoryCustomField($catId);
		$fields = $cf->getAll();

		foreach ($fields as $field)
		{
			$field->title = $field->getTitle($lang, true);

			foreach ($this->params as $key => $param)
			{
				if (!isset($field->params_in_category[$key]))
				{
					$field->params_in_category[$key] = null;
				}
			}
		}

		$this->value = $fields;

		return parent::getInput();
	}

	/**
	 * Method to get the data to be passed to the layout for rendering.
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getLayoutData()
	{
		$data    = parent::getLayoutData();
		$options = array();
		$context = (string) $this->element['context'] ?: 'product';
		$catId   = (int) $this->element['category_id'];

		$options['input_field_id']   = $this->id;
		$options['input_field_name'] = $this->name;
		$options['context']          = $context;
		$options['scopes']           = $this->element['scopes'] ? array_filter(explode(',', (string) $this->element['scopes'])) : array('core');
		$options['fields']           = $this->getFields($context);
		$options['global_fields']    = $this->getGlobalFields($context);
		$options['category_id']      = $catId;
		$options['migration_due']    = (int) ($catId > 0 && CategoryCustomFieldMigration::isDue($catId));
		$options['params']           = $this->params;

		$data['options'] = $options;

		return $data;
	}

	/**
	 * Method to get the field label markup.
	 *
	 * @return  string  The field label markup.
	 *
	 * @since   2.4.0
	 */
	protected function getLabel()
	{
		$data = $this->getLayoutData();

		// Tip position based on xml attribute
		$position = (string) $this->element['tip_position'] ?: 'auto';
		$position = ' data-placement="' . $position . '" ';

		// Here mainly for B/C with old layouts. This can be done in the layouts directly
		$extraData = array(
			'text'        => $data['label'],
			'for'         => $this->id,
			'classes'     => explode(' ', $data['labelclass']),
			'position'    => $position,
		);

		return $this->getRenderer($this->renderLabelLayout)->render(array_merge($data, $extraData));
	}

	/**
	 * Get fields for a context
	 *
	 * @param   string  $context
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected function getFields($context)
	{
		/** @var  SellaciousModelField $model */
		$model  = JModelLegacy::getInstance('Field', 'SellaciousModel');
		$fields = $model->suggest('', null, null, array('contexts' => array($context)));

		$defaultScope = (string) $this->element['default_scope'] ?: 'core';

		foreach ($fields as $field)
		{
			// Set Default values for the field
			$field->scope         = $defaultScope;
			$field->field_id      = $field->id;
			$field->option_title  = $field->title;
			$field->title         = $field->field_title;
			$field->is_required   = $field->required == 'true';
			$field->is_filterable = $field->filterable;
			$field->is_sortable   = $field->sortable;

			foreach ($this->params as $key => $param)
			{
				$field->params_in_category[$key] = null;
			}
		}

		return array_values($fields);
	}

	/**
	 * Get global fields for a context
	 *
	 * @param   string  $context
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected function getGlobalFields($context)
	{
		/** @var  SellaciousModelField $model */
		$model  = JModelLegacy::getInstance('Field', 'SellaciousModel');
		$fields = $model->suggest('', null, null, array('contexts' => array($context), 'global' => 1));

		foreach ($fields as $field)
		{
			// Set Default values for the field
			$field->scope         = 'global';
			$field->field_id      = $field->id;
			$field->option_title  = $field->title;
			$field->title         = $field->field_title;
			$field->is_required   = $field->required == 'true';
			$field->is_filterable = $field->filterable;
			$field->is_sortable   = $field->sortable;
		}

		return array_values($fields);
	}
}
