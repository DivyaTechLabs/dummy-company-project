<?php
/**
 * @version     2.6.2
 * @package     Sellacious_Filters_Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\ProductsFilter;

defined('_JEXEC') or die;

use Exception;
use JLanguageMultilang;
use JModuleHelper;
use JObject;
use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use ModSellaciousFilters;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\FilterElement;
use stdClass;

/**
 * Filter Class
 *
 * @package  Sellacious\ProductsFilter
 *
 * @since    2.4.0
 */
class Attributes extends AbstractFilter
{
	/**
	 * Scope of specification form fields
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $scope = 'global,core,variant';

	/**
	 * Fields list for filter module
	 *
	 * @var   stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected $fields = array();

	/**
	 * Method to render the frontend filter vue template
	 *
	 * @param   string  $prefix
	 * @param   string  $name
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function renderTemplates($prefix, $name = null)
	{
		parent::renderTemplates($prefix, $name);

		$name = $name ?: $this->getName();
		$path = JModuleHelper::getLayoutPath('mod_sellacious_filters', 'default_' . $name . '_single.vue');

		$this->loadTemplate($prefix . $name . '-single', $path);
	}

	/**
	 * Method to get the object data for frontend rendering
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getRenderData()
	{
		$state  = ModSellaciousFilters::getState();
		$fields = $this->getFields($state);

		return array(
			'fields'   => $fields,
			'collapse' => (bool) $this->getCfg('collapse_attribute')
		);
	}

	/**
	 * Get the list options for this filter section
	 *
	 * @param   JObject  $state
	 * @param   bool     $showAll
	 * @param   array    $params
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getOptions(JObject $state, $showAll = false, array $params = null)
	{
		$id     = isset($params['field_id']) ? $params['field_id'] : null;
		$limit  = $showAll ? null : $this->getCfg('attribute_choice_limit', 10);
		$fields = $this->getFields($state);

		if ($id)
		{
			$fields = isset($fields[$id]) ? array($id => $fields[$id]) : array();
		}

		foreach ($fields as $i => $field)
		{
			$fields[$i] = $this->getFieldChoices($field, $state, $limit);
		}

		return array(
			'fields' => $fields,
		);
	}

	/**
	 * Get the list of relevant specification fields
	 *
	 * @param   JObject  $state
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getFields(JObject $state)
	{
		if (!$this->fields)
		{
			$catId  = (int) $state->get('filter.category_id', 1);
			$fields = $this->helper->category->getFilterFields($catId, $this->scope, !$catId);
			$lang   = Factory::getLanguage()->getTag();

			foreach ($fields as $field)
			{
				if ($field->type === 'number' && count($field->choices) < 2)
				{
					continue;
				}

				$filterType = $field->getParam('filter_type', 'checkboxes');
				$sliderStep = $field->getParam('filter_slider_step', 1);

				$o = (object) array(
					'id'          => $field->field_id,
					'title'       => $field->getTitle($lang),
					'parent_id'   => $field->parent_id,
					'type'        => $field->type,
					'choices'     => $field->choices,
					'scope'       => $field->scope,
					'filter_type' => $filterType,
					'slider_step' => $sliderStep,
					'options'     => array(),
					'limited'     => false,
					'params'      => $field->getParams()
				);

				$this->fields[$field->field_id] = $o;
			}
		}

		return $this->fields;
	}

	/**
	 * Get the list of relevant specification fields
	 *
	 * @param   stdClass  $field
	 * @param   JObject   $state
	 * @param   int       $limit
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function getFieldChoices($field, JObject $state, $limit = null)
	{
		$col    = 'f' . $field->id;
		$values = $state->get('filter.attributes', array());

		unset($values[$field->id]);

		$state  = clone $state;
		$loader = new ProductsCacheReader;

		$state->set('filter.attributes', $values);

		ModSellaciousFilters::setState($state);

		$this->prepareLoader($loader, $state);

		$loader->addSelect(new SelectField($col), true);
		$loader->addGroupBy($col);

		$config           = ConfigHelper::getInstance('com_sellacious');
		$varAttrInProduct = $config->get('show_variant_specifications', true);

		if ($field->scope == 'core')
		{
			$loader->addFilter(new FilterElement('=', 'variant_id', 0));
		}
		elseif ($field->scope == 'variant' && !$varAttrInProduct)
		{
			$loader->addFilter(new FilterElement('>', 'variant_id', 0));
		}

		try
		{
			$rows    = $loader->getItems();
			$choices = ArrayHelper::getColumn($rows, $col);
			$choices = array_filter($choices, 'strlen');

			if ($field->filter_type != "slider" && $limit && count($choices) > $limit)
			{
				$field->limited = true;
				$choices        = array_slice($choices, 0, $limit);
			}

			$options = array();

			foreach ($choices as $value)
			{
				$selectedOptions = json_decode($value, true);

				if (is_array($selectedOptions))
				{
					$options = array_merge($options, $selectedOptions);
				}
				else
				{
					$options[] = $value;
				}
			}

			$field->options = array_unique($options);
		}
		catch (Exception $e)
		{
			$field->options = $field->choices;
		}

		$opts = array();

		foreach ($field->options as $optionValue)
		{
			$opt        = new stdClass;
			$opt->label = $optionValue;
			$opt->value = $optionValue;

			$opts[] = $opt;
		}

		$field->options = $opts;

		$this->translateOptions($field);

		return $field;
	}

	/**
	 * Method to apply the filter to search query using the state with values submitted
	 *
	 * @param   ProductsCacheReader  $loader
	 * @param   JObject              $state
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addFilter(ProductsCacheReader $loader, JObject $state)
	{
		$values = $state->get('filter.attributes', array());
		$fields = $this->getFields($state);

		foreach ($fields as $field)
		{
			$value = ArrayHelper::getValue($values, $field->id, array(), 'array');

			if (count($value))
			{
				$key = sprintf('f%d', $field->id);

				if ($field->filter_type == 'slider')
				{
					$loader->addFilter(new FilterElement('>=', $key, $value[0]));
					$loader->addFilter(new FilterElement('<=', $key, $value[1]));
				}
				elseif (in_array($field->type, array('list', 'checkboxes')))
				{
					$loader->filterIntersectJsonArray($key, null, $value);
				}
				else
				{
					$loader->addFilter(new FilterElement('in', $key, $value));
				}
			}
		}
	}

	/**
	 * Translate field options, if multi-language is active
	 *
	 * @param   stdClass  $field  The field whose options need to be translated
	 *
	 * @since   2.4.0
	 */
	protected function translateOptions($field)
	{
		if (!JLanguageMultilang::isEnabled())
		{
			return;
		}

		$params = new Registry($field->params);
		$lang   = Factory::getLanguage()->getTag();

		foreach ($field->options as $option)
		{
			$option->label = $params->get('listoptions_translated.' . $option->label . '.' . $lang, $option->label);
		}
	}
}
