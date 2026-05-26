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
use Sellacious\Marketplace\CrossReference\RelatedGroups;

defined('_JEXEC') or die;

/**
 * Related product group controller class
 *
 * @since  2.4.0
 */
class SellaciousControllerRelatedProductGroup extends SellaciousControllerBase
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
			$query   = $this->input->getString('query');
			$offset  = $this->input->getInt('list_start');
			$limit   = $this->input->getInt('list_limit');
			$exclude = array_filter(explode(',', $this->input->getString('exclude_ids')));

			$items = RelatedGroups::suggest(trim($query), null, array($offset, $limit), $exclude);

			echo new JResponseJson($items);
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
			$items = RelatedGroups::suggest('', $keys);

			echo new JResponseJson($items);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}
}
