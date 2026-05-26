<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\CustomField\CustomField;
use Sellacious\Language\LanguageHelper;

JLoader::register('SellaciousFieldsHelper', __DIR__ . '/helper.php');

/**
 * Class plgSellaciousFieldTypeForms
 *
 * @since  1.2.0
 */
class plgSellaciousFieldTypeForms extends JPlugin
{
	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 * @since  3.1
	 */
	protected $autoloadLanguage = true;

	/**
	 * Constructor
	 *
	 * @param   object  &$subject  The object to observe
	 * @param   array   $config    An array that holds the plugin configuration
	 *
	 * @since   1.5
	 */
	public function __construct(&$subject, $config)
	{
		parent::__construct($subject, $config);

		JFormHelper::addFieldPath(__DIR__ . '/fields');
	}

	/**
	 * Fetch the available field types
	 *
	 * @param   string  $context
	 * @param   string  $fieldContext  Context of the field
	 *
	 * @return  array
	 *
	 * @since   1.0.0
	 */
	public function onFetchFieldTypes($context = null, $fieldContext = null)
	{
		$assoc = array();

		if ($context === 'com_sellacious.field')
		{
			$assoc = array(
				'calendar'   => JText::_('COM_SELLACIOUS_FIELD_TYPE_CALENDAR'),
				'checkbox'   => JText::_('COM_SELLACIOUS_FIELD_TYPE_CHECKBOX'),
				'checkboxes' => JText::_('COM_SELLACIOUS_FIELD_TYPE_CHECKBOXES'),
				'color'      => JText::_('COM_SELLACIOUS_FIELD_TYPE_COLOR'),
				'hidden'     => JText::_('COM_SELLACIOUS_FIELD_TYPE_HIDDEN'),
				'number'     => JText::_('COM_SELLACIOUS_FIELD_TYPE_NUMBER'),
				'list'       => JText::_('COM_SELLACIOUS_FIELD_TYPE_LIST'),
				'radio'      => JText::_('COM_SELLACIOUS_FIELD_TYPE_RADIO'),
				'text'       => JText::_('COM_SELLACIOUS_FIELD_TYPE_TEXT'),
				'textarea'   => JText::_('COM_SELLACIOUS_FIELD_TYPE_TEXTAREA'),
				'timezone'   => JText::_('COM_SELLACIOUS_FIELD_TYPE_TIMEZONE'),
				'location'   => JText::_('COM_SELLACIOUS_FIELD_TYPE_LOCATION'),
			);

			if ($fieldContext)
			{
				if ($fieldContext == 'product')
				{
					$assoc['measurement'] = JText::_('COM_SELLACIOUS_FIELD_TYPE_MEASUREMENT');
				}

				if ($fieldContext == 'product' || $fieldContext == 'user')
				{
					$assoc['editor'] = JText::_('COM_SELLACIOUS_FIELD_TYPE_EDITOR');
				}

				if ($fieldContext == 'shippingmethod')
				{
					$assoc['shipper'] = JText::_('COM_SELLACIOUS_FIELD_TYPE_SHIPPER');
				}

				// For now, uploader is only available for RMA forms
				if ($fieldContext == 'return' || $fieldContext == 'exchange' || $fieldContext == 'cancellation')
				{
					$assoc['uploader'] = JText::_('COM_SELLACIOUS_FIELD_TYPE_UPLOADER');
				}
			}
		}

		return $assoc;
	}

	/**
	 * Runs on content preparation
	 *
	 * @param   string  $context  The context for the data
	 * @param   object  $data     An object containing the data for the form.
	 *
	 * @return  bool
	 *
	 * @since   1.7.3
	 */
	public function onContentPrepareData($context, $data)
	{
		if ($context === 'com_sellacious.field')
		{
			if (is_object($data) && isset($data->params['listoptions']))
			{
				$listOptions = array();

				foreach ($data->params['listoptions'] as $listoption)
				{
					$option       = array('en-GB' => $listoption);
					$translations = $data->params['listoptions_translated'] ?? array();

					if (isset($translations[$listoption]) && is_array($translations[$listoption]))
					{
						foreach ($translations[$listoption] as $k => $v)
						{
							$option[$k] = $v;
						}
					}

					$listOptions[] = $option;
				}

				$data->params['listoptions'] = $listOptions;
			}
		}

		return true;
	}

	/**
	 * Adds additional fields to the sellacious field editing form
	 *
	 * @param   JForm  $form  The form to be altered.
	 * @param   array  $data  The associated data for the form.
	 *
	 * @return  boolean
	 *
	 * @since   1.6
	 */
	public function onContentPrepareForm($form, $data)
	{
		$field = is_array($data) ? ArrayHelper::toObject($data) : $data;

		if (!($form instanceof JForm))
		{
			$this->_subject->setError('JERROR_NOT_A_FORM');

			return false;
		}

		// Check we are manipulating a valid form.
		$name = $form->getName();

		JLoader::import('sellacious.loader');
		$helper = SellaciousHelper::getInstance();

		if (!class_exists('SellaciousHelper'))
		{
			return true;
		}

		if ($name === 'com_sellacious.field')
		{
			// Check if a valid field type is selected.
			$types = $helper->field->getTypes(true, $field->context);

			if (empty($field->type) || !array_key_exists($field->type, $types))
			{
				return true;
			}

			if ($field->type == 'editor' || $field->type == 'textarea')
			{
				$form->setFieldAttribute('filterable', 'type', 'hidden');
				$form->setFieldAttribute('sortable', 'type', 'hidden');
			}

			$form->loadFile(__DIR__ . '/forms/' . $field->type . '-field.xml', false);
		}
		elseif (strpos($name, 'subform.params.listoptions') !== false)
		{
			$languages = LanguageHelper::createLanguageList(null, null, JPATH_BASE);

			foreach ($languages as $language)
			{
				$code = $language['value'];

				if ($code === 'en-GB')
				{
					continue;
				}

				$xml = <<<XML
				<form>
					<field
						name="{$code}"
						type="text"
						label="{$code}"
					/>
				</form>
XML;

				$form->load($xml);
			}
		}
		elseif ($name === 'com_sellacious.config')
		{
			// Inject plugin configuration into config form
			$form->loadFile(__DIR__ . '/' . $this->_name . '.xml', false, '//config');
		}

		return true;
	}

	/**
	 * Method is called right before an item is saved
	 *
	 * @param   string   $context  The calling context
	 * @param   \JTable  $table    A JTable object
	 * @param   bool     $isNew    If the content is just about to be created
	 *
	 * @return  void
	 *
	 * @since   1.7.3
	 *
	 * @throws  \Exception
	 */
	public function onContentBeforeSave($context, $table, $isNew)
	{
		if ($context === 'com_sellacious.field')
		{
			$data        = $table->getProperties(1);
			$params      = new Registry($data['params']);
			$listOptions = (array) $params->get('listoptions', array());

			if (!empty($listOptions))
			{
				$enGB = ArrayHelper::getColumn($listOptions, 'en-GB');
				$params->set('listoptions', $enGB);
				$translatedOptions = array();

				foreach ($listOptions as $listOption)
				{
					$listOption = (array) $listOption;
					$key        = $listOption['en-GB'];

					array_shift($listOption);

					$translatedOptions[$key] = $listOption;
				}

				$params->set('listoptions_translated', $translatedOptions);
			}

			$type = $table->get('type');

			if ($type == 'editor')
			{
				$params->set('filter', 'safehtml');
			}
			elseif ($type == 'uploader')
			{
				// Format max file size option
				$params->set('maxSize', JHtml::_('number.bytes', $params->get('maxSize')));
			}
			elseif ($type === 'checkboxes')
			{
				$params->set('multiple', 'true');
			}

			if ($table->get('type') == 'number' && $params->get('filter_type') == 'slider' && $params->get('filter_slider_step') <= 0)
			{
				throw new Exception(JText::_('PLG_SELLACIOUS_FIELDTYPEFORMS_OPTIONS_FILTER_SLIDER_STEP_ZERO_VALUE_ERROR'));
			}

			if ($type == 'editor' || $type == 'textarea')
			{
				$table->set('filterable', 0);
				$table->set('sortable', 0);
			}

			$table->set('params', $params->toString());
		}
	}

	/**
	 * Adds attributes to dynamic rendering custom field xml element
	 *
	 * @param   string            $context   context name from where event was triggered.
	 * @param   object            $field     The field object loaded from fields table in the database.
	 * @param   SimpleXMLElement  $fieldXml  The xml element to which attributes to be added.
	 * @param   string            $language  Language to which XML field need to be translated to
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function onRenderCustomField($context, $field, SimpleXMLElement $fieldXml, $language = null)
	{
		$language = ($language && $language !== '*') ? $language : JFactory::getLanguage()->getTag();
		$types    = $this->onFetchFieldTypes($context, $field->context);

		if (!array_key_exists($field->type, $types))
		{
			return true;
		}

		$params     = new Registry($field->params);
		$attributes = $this->getAttributes($field->type);

		foreach ($attributes as $attribute => $default)
		{
			$value = $params->get($attribute, $default);

			if ($field->type == 'number' && $value == '' && ($attribute == 'max' || $attribute == 'min'))
			{
				continue;
			}

			$fieldXml->addAttribute($attribute, isset($value) ? is_array($value) ? implode(',', $value) : $value : $default);
		}

		if ($field->type === 'shipper')
		{
			$options = $params->get('shipper_names');
			$fieldXml->addAttribute('shipper_options', json_encode($options));
		}
		else
		{
			// for list type fields we must add option elements as children
			$options           = (array) $params->get('listoptions');
			$translatedOptions = (array) $params->get('listoptions_translated', array());

			// This unique has to be added as for some unknown reason duplicate values are saved.
			foreach (array_unique($options) as $option)
			{
				if ($language !== 'en-GB' && isset($translatedOptions[$option]->$language) && !empty($translatedOptions[$option]->$language))
				{
					$translated = $translatedOptions[$option]->$language;
					$opt_xml    = $fieldXml->addChild('option', htmlspecialchars($translated, ENT_COMPAT, 'UTF-8'));
				}
				else
				{
					$opt_xml = $fieldXml->addChild('option', htmlspecialchars($option, ENT_COMPAT, 'UTF-8'));
				}

				$opt_xml->addAttribute('value', htmlspecialchars($option, ENT_COMPAT, 'UTF-8'));
			}
		}

		return true;
	}

	/**
	 * Adds attributes to dynamic rendering custom field xml element
	 *
	 * @param   string  $context  Context name from where event was triggered.
	 * @param   object  $field    The field object loaded from fields table in the database.
	 * @param   string  $text     The resulting text/html to be rendered
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function onRenderCustomFieldValue($context, $field, &$text)
	{
		$fieldContext = $field->context ?? null;
		$types        = $this->onFetchFieldTypes($context, $fieldContext);

		if (!array_key_exists($field->type, $types))
		{
			return true;
		}

		/**
		 * @note  $helper is used inside the layout(s), do not remove from here
		 */
		$helper     = SellaciousHelper::getInstance();
		$layoutPath = JPluginHelper::getLayoutPath($this->_type, $this->_name, $field->type);

		if (file_exists($layoutPath))
		{
			ob_start();
			include $layoutPath;
			$text = ob_get_clean();
		}

		return true;
	}

	/**
	 * Get a list of choices for the filter form for a given custom field object
	 *
	 * @param   string                $context  Context name from where event was triggered.
	 * @param   stdClass|CustomField  $field    The field object loaded from fields table in the database.
	 * @param   array                 $tables   An associative array for FieldValue tables 'table_name' as 'key' and 'record_id'
	 *                                          as value(s) for which to load the filters. If not specified all will be loaded.
	 * @param   int                   $catId    Category id of the field whose options will be fetched (optional)
	 *
	 * @return  array
	 *
	 * @since   1.0.0
	 */
	public function onFieldFilterOptions($context, $field, $tables = null, $catId = null)
	{
		$choices = [];
		$types   = $this->onFetchFieldTypes($context);

		if (array_key_exists($field->type, $types))
		{
			$choices = SellaciousFieldsHelper::loadFieldChoices($field, (array) $tables, $catId);
		}

		return $choices;
	}

	/**
	 * Get list of all XML fields in plugin manifest file for the given field type
	 *
	 * To skip the fields from being included as an attribute, set formskip="true" in the field element
	 *
	 * @param   string  $field_type
	 *
	 * @return  array
	 *
	 * @since   1.0.0
	 */
	protected function getAttributes($field_type)
	{
		$attributes = array();

		$filename = __DIR__ . '/forms/' . $field_type . '-field.xml';

		if (is_file($filename))
		{
			$xml      = simplexml_load_string(file_get_contents($filename));
			$elements = $xml->xpath('//field');

			foreach ($elements as $element)
			{
				$skip    = (string) $element['formskip'];
				$name    = (string) $element['name'];
				$default = (string) $element['default'];

				if ($skip !== 'true' && $name !== 'listoptions' && $name !== 'shipper_names')
				{
					$attributes[$name] = $default;
				}
			}
		}
		else
		{
			JLog::add(JText::sprintf('COM_SELLACIOUS_FIELD_XML_NOT_FOUND', $field_type), JLog::WARNING, 'jerror');
		}

		return $attributes;
	}

	/**
	 * Remove non-filterable ids from given ids
	 *
	 * @param   string  $context  Context name from where event was triggered
	 * @param   int[]   $ids      An array of attribute row IDs
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onBeforeSetFilterable($context, &$ids)
	{
		$this->excludeNonFilterableNonSortableFields($context, $ids);
	}

	/**
	 * Remove non-filterable and non-sortable ids from given ids
	 *
	 * @param   string  $context  Context name from where event was triggered
	 * @param   int[]   $ids      An array of attribute row IDs
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	private function excludeNonFilterableNonSortableFields($context, &$ids)
	{
		if ($context == 'com_sellacious.field')
		{
			$helper  = SellaciousHelper::getInstance();
			$filters = ['list.select' => 'a.id', 'context' => 'product', 'type' => ['editor', 'textarea']];
			$items   = $helper->field->loadAssocList($filters);

			$ids = array_diff($ids, array_column($items, 'id'));
		}
	}

	/**
	 * Remove non-sortable ids from given ids
	 *
	 * @param   string  $context  Context name from where event was triggered
	 * @param   int[]   $ids      An array of attribute row IDs
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function onBeforeSetSortable($context, &$ids)
	{
		$this->excludeNonFilterableNonSortableFields($context, $ids);
	}
}
