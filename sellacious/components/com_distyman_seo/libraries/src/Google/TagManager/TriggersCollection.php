<?php

/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Google\TagManager;

use Exception;
use JText;
use Sellacious\SEO\Google\TagManager\Triggers\AbstractTrigger;
use Sellacious\Event\EventHelper;

/**
 * List of all events registered on the system for GTM triggers
 *
 * @since   2.5.3
 */
class TriggersCollection
{
	/**
	 * @var     static
	 *
	 * @since   2.5.3
	 */
	protected static $instance;

	/**
	 * @var     AbstractTrigger[]
	 *
	 * @since   2.5.3
	 */
	protected $triggers = array();

	/**
	 * @since    2.5.3
	 */
	private function __construct()
	{
		$this->triggers = array();
	}

	/**
	 * Get singleton instance
	 *
	 * @return  static
	 *
	 * @since   2.5.3
	 */
	public static function getInstance()
	{
		if (static::$instance)
		{
			return static::$instance;
		}

		$collection = new static;

		EventHelper::trigger('onLoadGTMTriggers', array('context' => 'com_distyman_seo.triggers', 'collection' => $collection));

		return static::$instance = $collection;
	}

	/**
	 * Add new trigger on list of supported events in gtm
	 *
	 * @param   string           $key      The unique key to identify this trigger
	 * @param   AbstractTrigger  $trigger  The gtm api trigger
	 *                                     Please refer [https://developers.google.com/tag-platform/tag-manager/api/v2/reference/accounts/containers/workspaces/triggers#resource]
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function registerTrigger($key, AbstractTrigger $trigger)
	{
		if (isset($this->triggers[$key]))
		{
			throw new Exception(JText::sprintf('COM_DISTYMAN_SEO_GTM_TRIGGERS_KEY_UNIQUE_EXCEPTION', $key));
		}

		$this->triggers[$key] = $trigger;
	}

	/**
	 * Get list of triggers with their configurations if created on GTM
	 *
	 * @return  AbstractTrigger[]
	 *
	 * @since   2.5.3
	 */
	public function getGTMConfiguredTriggers()
	{
		$triggers       = array();
		$configurations = WorkspaceHelper::getGTMTriggersConfigurations();

		foreach ($this->triggers as $key => $trigger)
		{
			$template = clone $trigger;

			$template->setGTMConfigurations(isset($configurations[$key]) ? $configurations[$key] : []);

			$triggers[$key] = $template;
		}

		return $triggers;
	}

	/**
	 * Find trigger based on key
	 *
	 * @param   string  $key  The key based on which to find trigger
	 *
	 * @return  AbstractTrigger
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function findByKey($key)
	{
		if (!isset($this->triggers[$key]))
		{
			throw new Exception(JText::sprintf('COM_DISTYMAN_SEO_GTM_TRIGGERS_KEY_NOT_FOUND_EXCEPTION', $key));
		}

		$trigger        = clone $this->triggers[$key];
		$configurations = WorkspaceHelper::getGTMTriggersConfigurations();

		$trigger->setGTMConfigurations(isset($configurations[$key]) ? $configurations[$key] : []);

		return $trigger;
	}
}
