<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\CustomField\Category;

// no direct access.
defined('_JEXEC') or die;

use Exception;
use JDatabaseDriver;
use Joomla\CMS\Factory;
use JText;

/**
 * Sellacious class to perform batch processing of category's custom fields
 *
 * @since   2.4.0
 */
class CategoryCustomFieldBatch
{
	/**
	 * @var   JDatabaseDriver
	 *
	 * @since  2.4.0
	 */
	protected $dbo;

	/**
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected $category_id;

	/**
	 * @param   int  $categoryId
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($categoryId)
	{
		$this->dbo = Factory::getDbo();

		if ($this->validateCategory($categoryId))
		{
			$this->category_id = (int) $categoryId;
		}
	}

	/**
	 * Set custom fields for the category, using the provided data
	 *
	 * @param   array  $fields  Fields data to add
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setFields(array $fields)
	{
		// Remove all existing records first
		$this->removeFields();
		$this->addFields($fields);
	}

	/**
	 * Insert fields for the category
	 *
	 * @param   array  $records  Fields data to insert
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function addFields(array $records)
	{
		// Insert fields for category
		foreach ($records as $record)
		{
			if (!isset($record['field_id']) || !$record['field_id'])
			{
				continue;
			}

			$field = new CategoryCustomField($this->category_id);
			$field->bind($record);
			$field->check();
			$field->store();
		}
	}

	/**
	 * Remove all fields for the category
	 *
	 * @since   2.4.0
	 */
	public function removeFields()
	{
		// Remove all fields for the category
		$query = $this->dbo->getQuery(true)
			->delete('#__sellacious_category_fields')
			->where('category_id = ' . $this->category_id);

		$this->dbo->setQuery($query)->execute();
	}

	/**
	 * Check whether the category id provided is valid or not
	 *
	 * @param   int  $categoryId
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function validateCategory($categoryId)
	{
		$query = $this->dbo->getQuery(true)
			->select('id')
			->from('#__sellacious_categories')
			->where('id = ' . (int) $categoryId);

		$this->dbo->setQuery($query);

		if (!$this->dbo->loadResult())
		{
			throw new Exception(JText::_('COM_SELLACIOUS_CUSTOM_FIELDS_CATEGORY_INVALID'));
		}

		return true;
	}
}
