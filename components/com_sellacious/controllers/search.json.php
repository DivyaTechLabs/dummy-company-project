<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
use Sellacious\Search\SearchHelper;

defined('_JEXEC') or die;

/**
 * Suggestions JSON controller for Finder.
 *
 * @since  1.5.2
 */
class SellaciousControllerSearch extends SellaciousControllerBase
{
	/**
	 * Method to find search query suggestions. Uses jQuery and autocomplete js
	 *
	 * @return  void
	 *
	 * @since   1.5.2
	 */
	public function suggest()
	{
		$this->app->mimeType = 'application/json';

		$query = $this->input->getString('q');
		$scope = $this->input->get('search', array(), 'array');
		$start = $this->input->getInt('limit_start', 0);
		$limit = $this->input->getInt('list_limit', 15);

		$filters = array(
			'seller'          => $this->input->getInt('seller'),
			'category'        => $this->input->getInt('category'),
			'parent_category' => $this->input->getInt('parent_category'),
			'scope'           => $scope,
		);

		$this->app->setHeader('Content-Type', $this->app->mimeType . '; charset=' . $this->app->charSet);
		$this->app->sendHeaders();

		try
		{
			$suggestions = SearchHelper::search($query, $start, $limit, $filters);

			echo json_encode(array('suggestions' => $suggestions));
		}
		catch (Exception $e)
		{
			echo json_encode(array('suggestions' => array()));
		}

		$this->app->close();
	}
}
