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
 * Trigger to send/receive data and is registered on the system for GTM
 *
 * @since   2.5.3
 */
abstract class AbstractTrigger
{
	/**
	 * @var     string
	 *
	 * @since   2.5.3
	 */
	protected $label;

	/**
	 * @var     array
	 *
	 * @since   2.5.3
	 */
	protected $configurations = array();

	/**
	 * @var     array
	 *
	 * @since   2.5.3
	 */
	protected $gtmConfigs = array();

	/**
	 * @param   string  $label The label associated with this type of the trigger
	 *
	 * @since   2.5.3
	 */
	public function __construct($label)
	{
		$this->label          = $label;
		$this->configurations = $this->getConfigurations();
	}

	/**
	 * Get the label associated with this trigger
	 *
	 * @return  string
	 *
	 * @since   2.5.3
	 */
	public function getLabel()
	{
		return $this->label;
	}

	/**
	 * Load configurations that are returned from GTM when created this trigger
	 *
	 * @param   array  $configurations  The GTM configuration to set up this trigger
	 *
	 * @return  void
	 *
	 * @since   2.5.3
	 */
	public function setGTMConfigurations($configurations)
	{
		$this->gtmConfigs = $configurations;
	}

	/**
	 * Get configurations that will be used on api to create new trigger
	 *
	 * @return  array
	 *
	 * @since   2.5.3
	 */
	abstract public function getConfigurations();

	/**
	 * Whether trigger is successfully created on GTM, and we have its ID stored
	 *
	 * @return   boolean
	 *
	 * @since    2.5.3
	 */
	public function isEnabled()
	{
		return !empty($this->gtmConfigs) && isset($this->gtmConfigs['path']);
	}

	/**
	 * Get stored gtm id for this associated trigger
	 *
	 * @return   string
	 *
	 * @since    2.5.3
	 */
	public function getGTMId()
	{
		return $this->gtmConfigs['path'];
	}

	/**
	 * Get list of gtm tags for which this trigger will send data
	 *
	 * @return   string[]
	 *
	 * @since    2.5.3
	 */
	public function getTags()
	{
		return isset($this->gtmConfigs['tags']) ? $this->gtmConfigs['tags'] : [];
	}
}
