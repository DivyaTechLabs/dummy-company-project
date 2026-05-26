<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\ListView\ListTable;
use Sellacious\ListView\ListTable\TableElement;
use Sellacious\ListView\ListTableFactory;

/**
 * Form Field class for the Joomla Platform.
 *
 * @since   2.4.0
 */
class JFormFieldListViewElements extends JFormField
{
	/**
	 * The field type.
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'ListViewElements';

	/**
	 * If grouped is set as true, this layout will not be used
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $layout = 'joomla.formfield.listviewelements.checkboxes';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $manifestPath = '';

	/**
	 * Identifier of ListTable class, from which elements will be fetched
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $classIdentifier = 'default';

	/**
	 * The comma separated list of default values.
	 *
	 * @var    mixed
	 *
	 * @since  2.4.0
	 */
	public $defaultValues;

	/**
	 * List of values to be excluded.
	 *
	 * @var    array
	 *
	 * @since  2.4.0
	 */
	public $excludeValues = [];

	/**
	 * Flag to tell the field to always be in multiple values mode.
	 *
	 * @var    boolean
	 *
	 * @since  2.4.0
	 */
	protected $forceMultiple = true;

	/**
	 * Whether to show elements in groups.
	 *
	 * @var    boolean
	 *
	 * @since  2.4.0
	 */
	protected $grouped = false;

	/**
	 * Whether to show sortable elements only.
	 *
	 * @var    boolean
	 *
	 * @since  2.4.0
	 */
	protected $sortable = false;

	/**
	 * Method to attach a JForm object to the field.
	 *
	 * @param   SimpleXMLElement  $element   The SimpleXMLElement object representing the `<field>` tag for the form field object.
	 * @param   mixed             $value     The form field value to validate.
	 * @param   string            $group     The field name group control value. This acts as as an array container for the field.
	 *                                       For example if the field has name="foo" and the group value is set to "bar" then the
	 *                                       full field name would end up being "bar[foo]".
	 *
	 * @return  boolean  True on success.
	 *
	 * @since   2.4.0
	 */
	public function setup(SimpleXMLElement $element, $value, $group = null)
	{
		if (!parent::setup($element, $value, $group))
		{
			return false;
		}

		$this->manifestPath    = (string) $this->element['manifestPath'];
		$this->classIdentifier = (string) $this->element['classIdentifier'] ?: $this->classIdentifier;
		$this->defaultValues   = (string) $this->element['defaultValues'];
		$this->excludeValues   = array_filter(explode(',', (string) $this->element['exclude']));
		$this->forceMultiple   = (string) $this->element['multiple'] === 'false' ? false : $this->forceMultiple;
		$this->grouped         = (string) $this->element['grouped'] === 'true' ? true : $this->grouped;
		$this->sortable        = (string) $this->element['sortable'] === 'true' ? true : $this->sortable;

		return true;
	}

	/**
	 * Method to add an option to the list field.
	 * Note: This is not the recommended way to add new elements to the table and its just for backward compatibility.
	 * The trigger `onLoadListElements` should be used for this purpose instead.
	 *
	 * @param   string  $text        Text/Language variable of the option.
	 * @param   array   $attributes  Array of attributes ('name' => 'value' format)
	 *
	 * @return  self  For chaining.
	 *
	 * @since   2.4.0
	 */
	public function addOption($text, $attributes = array())
	{
		if ($text && $this->element instanceof SimpleXMLElement)
		{
			$child = $this->element->addChild('option', $text);

			foreach ($attributes as $name => $value)
			{
				$child->addAttribute($name, $value);
			}
		}

		return $this;
	}

	/**
	 * Method to get the field option groups.
	 *
	 * @return  array  The field option objects as a nested array in groups.
	 *
	 * @throws  UnexpectedValueException
	 *
	 * @since   2.4.0
	 */
	public function getGroups()
	{
		if (!$this->grouped)
		{
			return [];
		}

		$groups   = [];
		$label    = 0;
		$elements = $this->getElements();

		foreach ($this->element->children() as $element)
		{
			switch ($element->getName())
			{
				// The element is an <option />
				case 'option':
					// Initialize the group if necessary.
					if (!isset($groups[$label]))
					{
						$groups[$label] = [];
					}

					$disabled = (string) $element['disabled'];
					$disabled = ($disabled == 'true' || $disabled == 'disabled' || $disabled == '1');

					// Create a new option object based on the <option /> element.
					$tmp = JHtml::_(
						'select.option', ($element['value']) ? (string) $element['value'] : trim((string) $element),
						JText::alt(trim((string) $element), preg_replace('/[^a-zA-Z0-9_\-]/', '_', $this->fieldname)), 'value', 'text',
						$disabled
					);

					// Set some option attributes.
					$tmp->class = (string) $element['class'];

					// Set some JavaScript option attributes.
					$tmp->onclick = (string) $element['onclick'];

					// Add the option.
					$groups[$label][] = $tmp;

					break;

				// The element is a <group />
				case 'group':
					// Get the group label.
					if ($groupLabel = (string) $element['label'])
					{
						$label = JText::_($groupLabel);
					}

					// Initialize the group if necessary.
					if (!isset($groups[$label]))
					{
						$groups[$label] = [];
					}

					$groupName = (string) $element['name'];

					// Iterate through the elements and build an array of options.
					foreach ($elements as $element)
					{
						// Create a new option object based on the <option /> element.
						$colValue = !$this->sortable || !$element->getSortField() ? $element->getValue() : $element->getSortField();
						$value    = $colValue . ($groupName ? ' ' . $groupName : '');
						$tmp      = JHtml::_('select.option', $value, $element->getLabel(), 'value', 'text');

						// Add the option.
						$groups[$label][] = $tmp;
					}

					break;

				// Unknown element type.
				default:
					throw new UnexpectedValueException(sprintf('Unsupported element %s in JFormFieldListViewElements', $element->getName()), 500);
			}
		}

		return $groups;
	}

	/**
	 * Method to get the field input markup.
	 *
	 * @return  string  The field input markup.
	 *
	 * @since   2.4.0
	 */
	protected function getInput()
	{
		if ($this->multiple)
		{
			$this->value = is_array($this->value) ? $this->value : (is_object($this->value) ? ArrayHelper::fromObject($this->value) : []);

			// If values are not an associative array, then make sure it is
			if ($this->value && array_keys($this->value) === range(0, count($this->value) - 1))
			{
				$this->value = array_fill_keys(array_keys(array_flip($this->value)), '1');
			}
		}

		if ($this->grouped)
		{
			$groups = $this->getGroups();

			$html = [];
			$attr = '';

			// Initialize some field attributes.
			$attr .= !empty($this->class) ? ' class="' . $this->class . '"' : '';
			$attr .= !empty($this->size) ? ' size="' . $this->size . '"' : '';
			$attr .= $this->multiple ? ' multiple' : '';
			$attr .= $this->required ? ' required aria-required="true"' : '';
			$attr .= $this->autofocus ? ' autofocus' : '';

			// To avoid user's confusion, readonly="true" should imply disabled="true".
			if ($this->readonly || $this->disabled)
			{
				$attr .= ' disabled="disabled"';
			}

			// Initialize JavaScript field attributes.
			$attr .= !empty($this->onchange) ? ' onchange="' . $this->onchange . '"' : '';

			// Create a read-only list (no name) with a hidden input to store the value.
			if ($this->readonly)
			{
				$html[] = JHtml::_(
					'select.groupedlist', $groups, null,
					[
						'list.attr'          => $attr,
						'id'                 => $this->id,
						'list.select'        => $this->value,
						'group.items'        => null,
						'option.key.toHtml'  => false,
						'option.text.toHtml' => false,
					]
				);

				// E.g. form field type tag sends $this->value as array
				if ($this->multiple && is_array($this->value))
				{
					if (!count($this->value))
					{
						$this->value[] = '';
					}

					foreach ($this->value as $value)
					{
						$html[] = '<input type="hidden" name="' . $this->name . '" value="' . htmlspecialchars($value, ENT_COMPAT, 'UTF-8') . '"/>';
					}
				}
				else
				{
					$html[] = '<input type="hidden" name="' . $this->name . '" value="' . htmlspecialchars($this->value, ENT_COMPAT, 'UTF-8') . '"/>';
				}
			}

			// Create a regular list.
			else
			{
				$html[] = JHtml::_(
					'select.groupedlist', $groups, $this->name,
					[
						'list.attr'          => $attr,
						'id'                 => $this->id,
						'list.select'        => $this->value,
						'group.items'        => null,
						'option.key.toHtml'  => false,
						'option.text.toHtml' => false,
					]
				);
			}

			return implode($html);
		}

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
		$data = parent::getLayoutData();

		$data['defaultValues'] = explode(',', (string) $this->defaultValues);
		$data['inline']        = $this->element['vertical'] !== 'true';
		$data['elements']      = $this->getElements();

		return $data;
	}

	/**
	 * Get List table elements
	 *
	 * @return  TableElement[]
	 *
	 * @since   2.4.0
	 */
	protected function getElements()
	{
		$elements  = [];
		$listTable = ListTableFactory::getInstance($this->classIdentifier);

		if ($listTable)
		{
			// Load elements from manifest
			$listTable->setManifestPath($this->manifestPath);
			$listTable->getElements();

			// Inject any additional elements loaded from options
			$this->addElements($listTable);

			// Additional filtering
			foreach ($this->excludeValues as $excludeValue)
			{
				$listTable->removeByValue($excludeValue);
			}

			$elements = $this->sortable ? $listTable->getSortable() : $listTable->getElements();
		}

		return $elements;
	}

	/**
	 * Add additional elements loaded from field options to list table
	 *
	 * @param   ListTable  $listTable  List table object
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function addElements($listTable)
	{
		foreach ($this->element->children() as $option)
		{
			// Only add <option /> elements.
			if ($option->getName() != 'option')
			{
				continue;
			}

			$sortField = (string) $option['sort_field'];
			$default   = (string) $option['default'];

			$attribs = [
				'label'    => trim((string) $option),
				'value'    => (string) $option['value'],
				'sortable' => (string) $option['sortable'] == 'true',
			];

			if ($sortField)
			{
				$attribs['sort_field'] = $sortField;
			}

			if ($default != '')
			{
				$attribs['default'] = $default == 'true';
			}

			$listTable->addElement($attribs);
		}
	}
}
