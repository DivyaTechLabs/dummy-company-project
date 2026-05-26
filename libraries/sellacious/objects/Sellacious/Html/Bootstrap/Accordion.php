<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Html\Bootstrap;

use JLayoutHelper;

/**
 * @package  Accordion class for ctech-bootstrap
 *
 * @since    2.4.0
 */

class Accordion
{

	protected static $active = '';

	/**
	 * Starts a ctech-bootstrap accordion
	 *
	 * @param   int    $id       Id of the accordion
	 * @param   array  $options  Options for the accordion (Active)
	 *
	 * @return  string  HTML markup for start of a ctech-bootstrap accordion
	 *
	 * @since   2.4.0
	 */
	public static function startAccordion($id, $options)
	{
		self::$active = $options['active'];

		$params = array(
			'id' => $id,
		);

		return JLayoutHelper::render('sellacious.ctech-bootstrap.startAccordion', $params);
	}

	/**
	 * Adds a ctech-bootstrap accordion slide
	 *
	 * @param   int     $id      Id of the accordion slide
	 * @param   int     $parent  Id of the parent accordion
	 * @param   string  $label   Label of the accordion slide
	 *
	 * @return  string  HTML markup for adding a ctech-bootstrap accordion slide
	 *
	 * @since   2.4.0
	 */
	public static function addAccordionSlide($id, $parent, $label)
	{
		$params = array(
			'id'     => $id,
			'parent' => $parent,
			'label'  => $label,
			'active' => self::$active
		);

		return JLayoutHelper::render('sellacious.ctech-bootstrap.addAccordionSlide', $params);
	}

	/**
	 * Ends a ctech-bootstrap accordion
	 *
	 * @return  string  HTML markup for end of a ctech-bootstrap accordion
	 *
	 * @since   2.4.0
	 */
	public static function endAccordionSlide()
	{
		return JLayoutHelper::render('sellacious.ctech-bootstrap.endAccordionSlide');
	}

	/**
	 * Ends a ctech-bootstrap accordion
	 *
	 * @return  string  HTML markup for end of a ctech-bootstrap accordion
	 *
	 * @since   2.4.0
	 */
	public static function endAccordion()
	{
		return JLayoutHelper::render('sellacious.ctech-bootstrap.endAccordion');
	}
}
