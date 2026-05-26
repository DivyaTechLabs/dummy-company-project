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

/**
 * Fields controller class
 *
 * @since  2.4.0
 */
class SellaciousControllerField extends SellaciousControllerBase
{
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
			$query    = $this->input->getString('query');
			$offset   = $this->input->getInt('list_start');
			$limit    = $this->input->getInt('list_limit');
			$showAll  = $this->input->getString('show_all') == 'true';
			$tags     = $this->input->getString('tags') == 'true';
			$global   = $this->input->getString('global') == 'true';
			$context  = $this->input->getString('context');
			$contexts = $context ? explode(',', $context) : array();
			$filledBy = $this->input->getString('filled_by');

			$options = array(
				'show_all'  => $showAll,
				'tags'      => $tags,
				'contexts'  => $contexts,
				'global'    => $global,
				'filled_by' => $filledBy
			);

			/** @var  SellaciousModelField $model */
			$model = $this->getModel('Field', 'SellaciousModel');
			$data  = $model->suggest(trim($query), null, array($offset, $limit), $options);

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

			/** @var  SellaciousModelField $model */
			$model = $this->getModel('Field', 'SellaciousModel');
			$items = $model->suggest('', $keys, null, array());

			echo new JResponseJson($items);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}
}
