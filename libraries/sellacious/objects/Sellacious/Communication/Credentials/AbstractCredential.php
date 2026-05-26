<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Communication\Credentials;

defined('_JEXEC') or die;

/**
 * Base class for credentials
 *
 * @since   2.5.2
 */
abstract class AbstractCredential
{
	/**
	 * Whether this credential object is valid and can be used
	 *
	 * @return  bool
	 *
	 * @since   2.5.2
	 */
	abstract public function canConnect(): bool;

	/**
	 * Get hash key to identify this credentials
	 *
	 * @return  string
	 *
	 * @since   2.5.2
	 */
	abstract public function getHashKey(): string;
}
