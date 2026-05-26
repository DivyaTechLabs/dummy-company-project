<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Sellacious\CustomField\Migration\CategoryCustomFieldMigration;

/**
 * Category controller class
 *
 * @since  2.4.0
 */
class SellaciousControllerCategory extends SellaciousControllerBase
{
	/**
	 * AJAX method to migrate old custom fields into new table
	 *
	 * @since   2.4.0
	 */
	public function migrateFieldsAjax()
	{
		try
		{
			$catId    = $this->input->getInt('category_id');
			$migrated = 0;

			if (CategoryCustomFieldMigration::isDue($catId))
			{
				$migrated = CategoryCustomFieldMigration::executeForCategory($catId);
			}

			$data = array('is_due' => (int) CategoryCustomFieldMigration::isDue($catId));

			echo new JResponseJson($data, JText::sprintf('COM_SELLACIOUS_CUSTOM_FIELDS_MIGRATE_SUCCESS', $migrated));
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * Provides autocomplete interface to javascript functions
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function autoComplete()
	{
		try
		{
			$query      = $this->input->getString('query');
			$offset     = $this->input->getInt('list_start');
			$limit      = $this->input->getInt('list_limit');
			$disabledId = $this->input->getInt('disabled_id');
			$showAll    = $this->input->getString('show_all') == 'true';
			$maxLevel   = abs($this->input->getInt('max_level')) ?: 0;
			$language   = $this->input->getString('language');
			$types      = $this->input->getString('types', '');
			$types      = explode(',', $types);

			$defaultOptions = $this->input->get('default_options', array(), 'Array');

			$options = array(
				'show_all'        => $showAll,
				'max_level'       => $maxLevel,
				'language'        => $language,
				'disabled_id'     => $disabledId,
				'default_options' => array_filter($defaultOptions),
			);

			/** @var  SellaciousModelCategory $model */
			$model = $this->getModel('Category', 'SellaciousModel');
			$data  = $model->suggest(trim($query), null, array($offset, $limit), $types, $options);

			echo new JResponseJson($data);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * Get details of given item
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getInfoAjax()
	{
		try
		{
			$keys = $this->input->get('id', array(), 'array');

			$defaultOptions = $this->input->get('default_options', array(), 'Array');
			$options        = array(
				'default_options' => array_filter($defaultOptions),
			);

			/** @var  SellaciousModelCategory $model */
			$model = $this->getModel('Category', 'SellaciousModel');
			$items = $model->suggest('', $keys, null, array(), $options);

			echo new JResponseJson($items);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}
}
