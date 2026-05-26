<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/**
 * Product controller class.
 *
 * @since   2.4.0
 */
class SellaciousControllerProduct extends SellaciousControllerForm
{
	/**
	 * Provides autocomplete interface to javascript functions
	 * supported contexts are: title, manufacturer
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function autoComplete()
	{
		$query     = $this->input->get('query');
		$context   = $this->input->get('context');
		$separate  = $this->input->get('separate');
		$types     = array_filter(explode(',', $this->input->getString('type')));
		$exclude   = array_filter(explode(',', $this->input->getString('exclude_ids')));
		$sellerUid = $this->input->getInt('seller_uid');

		/** @var  SellaciousModelProduct  $model */
		$model = $this->getModel();
		$data  = $model->suggest($context, trim($query), null, $sellerUid, $separate, $types, $exclude);

		echo new JResponseJson($data);

		jexit();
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
		$context   = $this->input->getString('context');
		$separate  = $this->input->get('separate');
		$keys      = $this->input->get('id', array(), 'array');
		$sellerUid = $this->input->getInt('seller_uid', 0);
		$types     = array_filter(explode(',', $this->input->getString('type')));

		/** @var  SellaciousModelProduct $model */
		$model = $this->getModel();
		$items = $model->suggest($context, '', $keys, $sellerUid, $separate, $types);

		echo new JResponseJson($items);

		jexit();
	}
}
