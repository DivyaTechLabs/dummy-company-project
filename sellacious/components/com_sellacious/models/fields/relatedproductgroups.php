<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;
use Sellacious\Marketplace\CrossReference\RelatedGroups;

/**
 * Form Field class for Related Product Groups.
 *
 */
class JFormFieldRelatedProductGroups extends JFormField
{
	/**
	 * The field type.
	 *
	 * @var  string
	 */
	protected $type = 'RelatedProductGroups';

	/**
	 * Name of the layout being used to render the field
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $layout = 'com_sellacious.formfield.relatedproductgroups';

	/**
	 * Method to get the data to be passed to the layout for rendering.
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getLayoutData()
	{
		$data      = parent::getLayoutData();
		$allowed   = AccessHelper::getAllowed('com_sellacious');
		$productId = (int) $this->element['product_id'];
		$groups    = $productId > 0 ? RelatedGroups::getList($productId) : array();

		$data['allow_add']              = $allowed->get('relatedproductgroup.create');
		$data['allow_edit']             = $allowed->get('relatedproductgroup.edit');
		$data['allow_edit_own']         = $allowed->get('relatedproductgroup.edit.own');
		$data['related_product_groups'] = $groups;
		$data['product_id']             = $productId;

		return $data;
	}
}
