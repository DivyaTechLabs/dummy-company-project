<?php

/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Google\TagManager\Triggers;

/**
 * On click event trigger to send/receive data in GTM
 *
 * @since   2.5.3
 */
class OnClickTrigger extends AbstractTrigger
{
	/**
	 * @var     string
	 *
	 * @since   2.5.3
	 */
	protected $classSelector;

	/**
	 * @param   string  $label          The label associated with this type of the trigger
	 * @param   string  $classSelector  The css class selector of element
	 *
	 * @since   2.5.3
	 */
	public function __construct($label, $classSelector)
	{
		$this->classSelector = $classSelector;

		parent::__construct($label);
	}

	/**
	 * Get configurations that will be used on api to create new trigger
	 *
	 * @return  array
	 *
	 * @since   2.5.3
	 */
	public function getConfigurations()
	{
		return array(
			'name'      => $this->label,
			'type'      => 'click',
			'filter'    => array(
				array(
					'type'      => 'contains',
					'parameter' => array(
						array(
							'type'  => 'template',
							'key'   => 'arg0',
							'value' => '{{Click Classes}}',
						),
						array(
							'type'  => 'template',
							'key'   => 'arg1',
							'value' => $this->classSelector,
						)
					)
				)
			)
		);
	}
}
