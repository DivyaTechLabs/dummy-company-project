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
 * On Page View event trigger to send/receive data in GTM
 *
 * @since   2.5.3
 */
class OnPageViewTrigger extends AbstractTrigger
{
	/**
	 * @var     string
	 *
	 * @since   2.5.3
	 */
	protected $url;

	/**
	 * @param   string  $label  The label associated with this type of the trigger
	 * @param   string  $url    The url of the page that needs to be tracked
	 *
	 * @since   2.5.3
	 */
	public function __construct($label, $url)
	{
		$this->url = $url;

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
			'name'   => $this->label,
			'type'   => 'pageview',
			'filter' => array(
				'type'      => 'equals',
				'parameter' => array(
					array(
						'type'  => 'template',
						'key'   => 'arg0',
						'value' => '{{Page URL}}'
					),
					array(
						'type'  => 'template',
						'key'   => 'arg1',
						'value' => $this->url
					)
				)
			)
		);
	}
}
