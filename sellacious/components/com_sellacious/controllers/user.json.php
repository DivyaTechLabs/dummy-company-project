<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access.
defined('_JEXEC') or die;

use Sellacious\User\UserHelper;

/**
 * User controller class
 *
 * @since  2.4.0
 */
class SellaciousControllerUser extends SellaciousControllerBase
{
	/**
	 * Generates unique account number for a user
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function generateAccountNumberAjax()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$userId = $this->input->getInt('userId', 0);
			$accNum = UserHelper::generateAccountNumber($userId);

			echo new JResponseJson(['account_number' => $accNum]);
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
			$query  = $this->input->getString('query');
			$offset = $this->input->getInt('list_start');
			$limit  = $this->input->getInt('list_limit');
			$types  = $this->input->getString('types', '');
			$types  = explode(',', $types);

			$skipSuperUsers = $this->input->getInt('skip_superusers', 0);
			$defaultOptions = array_filter($this->input->get('default_options', array(), 'Array'));

			$data = UserHelper::suggest(trim($query), null, $types, $offset, $limit, $defaultOptions, ['skip_superusers' => $skipSuperUsers]);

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
			$keys  = $this->input->get('id', array(), 'array');
			$types = $this->input->getString('types', '');
			$types = explode(',', $types);

			$defaultOptions = $this->input->get('default_options', array(), 'Array');

			$items = UserHelper::suggest('', $keys, $types, null, null, $defaultOptions);

			echo new JResponseJson($items);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}
}
