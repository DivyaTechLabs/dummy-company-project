<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\MetaTag;

use Joomla\Registry\Registry;
use Sellacious\SEO\MetaTag\PageMeta\PageMetaElement;
use SimpleXMLElement;
use stdClass;

defined('_JEXEC') or die;

/**
 * Base class to handle meta generation for a particular page
 *
 * @since    2.4.6
 */
abstract class AbstractPageMeta
{
	/**
	 * ID of the record the page belongs to
	 *
	 * @var  integer
	 *
	 * @since   2.4.6
	 */
	protected $recordId = 0;

	/**
	 * Possible meta tag elements for the page
	 *
	 * @var   PageMetaElement[]
	 *
	 * @since   2.4.6
	 */
	protected $elements = [];

	/**
	 * @param   integer  $recordId  Record ID
	 *
	 * @since   2.4.6
	 */
	public function __construct($recordId = 0)
	{
		$this->setRecordId($recordId);
	}

	/**
	 * Full path of the XML file from which meta tag elements will be loaded
	 *
	 * @return  string
	 *
	 * @since   2.5.6
	 */
	public function getManifestPath(): string
	{
		return '';
	}

	/**
	 * Get all meta tag elements on the page. This method can be overridden to filter out any elements based on some condition.
	 *
	 * @param   string[]  $values  If provided, only specific meta tag elements will be fetched by their values
	 *
	 * @return  PageMetaElement[]
	 *
	 * @since   2.4.6
	 */
	public function getElements($values = [])
	{
		if (!$this->elements)
		{
			$this->parseManifest();
		}

		if (!$values)
		{
			return $this->elements;
		}

		$elements = [];

		foreach ($values as $value)
		{
			if ($element = $this->getElement($value))
			{
				$elements[] = $element;
			}
		}

		return $elements;
	}

	/**
	 * Get Meta tag element object by its value
	 *
	 * @param   string  $value  Value of the meta tag element
	 *
	 * @return  PageMetaElement|null
	 *
	 * @since   2.4.6
	 */
	public function getElement($value)
	{
		$elements = $this->getElements();

		return isset($elements[$value]) ? $elements[$value] : null;
	}

	/**
	 * @param   integer  $recordId  ID of the record the page belongs to
	 *
	 * @return  void
	 *
	 * @since   2.4.6
	 */
	public function setRecordId($recordId)
	{
		$this->recordId = (int) $recordId;
	}

	/**
	 * Get generated title for the page
	 *
	 * @return  string
	 *
	 * @since   2.4.6
	 */
	abstract public function generateTitle();

	/**
	 * Get generated meta keys for the page
	 *
	 * @return  string
	 *
	 * @since   2.4.6
	 */
	abstract public function generateMetaKey();

	/**
	 * Get generated meta description for the page
	 *
	 * @return  string
	 *
	 * @since   2.4.6
	 */
	abstract public function generateMetaDesc();

	/**
	 * Prepare record which will be used to generate meta tags
	 *
	 * @return  Registry
	 *
	 * @since   2.4.6
	 */
	abstract protected function getRecord();

	/**
	 * Generate meta tag using the elements from a config
	 *
	 * @param   PageMetaElement[]  $elements   Elements fetched from a config
	 * @param   string             $separator  Separator for the generated meta
	 *
	 * @return  string
	 *
	 * @since   2.4.6
	 */
	protected function generateMeta($elements, $separator = ' ')
	{
		if (!$elements || !is_array($elements))
		{
			return '';
		}

		$record = $this->getRecord();

		if (!$record)
		{
			return '';
		}

		$title = [];

		foreach ($elements as $element)
		{
			$title[] = $element->is_default ? $record->get($element->value) : $element->value;
		}

		return implode($separator, array_filter($title));
	}

	/**
	 * Convert array of elements retrieved from config into array of PageMetaElement objects
	 *
	 * @param   stdClass[]  $elements  Array of elements (from the config)
	 *
	 * @return  PageMetaElement[]
	 *
	 * @since   2.4.6
	 */
	protected function parseElements(array $elements)
	{
		$metaElements = [];

		foreach ($elements as $element)
		{
			$metaElement    = new PageMetaElement((array) $element);
			$metaElements[] = $metaElement;
		}

		return $metaElements;
	}

	/**
	 * Parse the xml file to get elements for meta tags on this page
	 *
	 * @return  void
	 *
	 * @since   2.4.6
	 */
	protected function parseManifest()
	{
		$manifestPath = $this->getManifestPath();

		if (!$manifestPath)
		{
			return;
		}

		if (($xml = simplexml_load_file($manifestPath, null, LIBXML_NOCDATA)) && $xml instanceof SimpleXMLElement)
		{
			foreach ($xml->options->option as $option)
			{
				$element = new PageMetaElement;
				$element->__set('value', trim((string) $option['value']));
				$element->__set('label', trim((string) $option['label']));
				$element->__set('title', trim((string) $option['title']));
				$element->__set('is_default', (string) $option['is_default'] == '0' ? 0 : 1);
				$element->__set('example', (string) $option['example']);

				if (!$element->title)
				{
					$element->__set('title', trim((string) $option['label']));
				}

				$this->elements[$element->value] = $element;
			}
		}
	}
}
