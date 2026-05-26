<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Schema\Schema;

/**
 * Class to get the table and schema list for an installed extension
 *
 * @since   2.6.0
 */
class JoomlaSchemaReader extends AbstractSchemaReader
{
	/**
	 * Constructor
	 *
	 * @since   2.6.0
	 */
	public function __construct()
	{
		parent::__construct('joomla-cms');
	}

	/**
	 * Get the path to schema file for current extension
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	public function getSchemaPath(): string
	{
		return JPATH_SELLACIOUS . '/schema/joomla-cms/structure.xml';
	}

	/**
	 * Get list of table names for the joomla cms
	 *
	 * @return  string[]
	 *
	 * @since   2.6.0
	 */
	public function getTables(): array
	{
		// NOTE: These are hardcoded table names for Joomla 3.10.12
		// We would need to manually add any new tables in the upcoming versions when we migrate.
		return [
			'#__action_logs',
			'#__action_logs_extensions',
			'#__action_logs_users',
			'#__action_log_config',
			'#__assets',
			'#__associations',
			'#__banners',
			'#__banner_clients',
			'#__banner_tracks',
			'#__categories',
			'#__contact_details',
			'#__content',
			'#__contentitem_tag_map',
			'#__content_frontpage',
			'#__content_rating',
			'#__content_types',
			'#__core_log_searches',
			'#__extensions',
			'#__fields',
			'#__fields_categories',
			'#__fields_groups',
			'#__fields_values',
			'#__finder_filters',
			'#__finder_links',
			'#__finder_links_terms0',
			'#__finder_links_terms1',
			'#__finder_links_terms2',
			'#__finder_links_terms3',
			'#__finder_links_terms4',
			'#__finder_links_terms5',
			'#__finder_links_terms6',
			'#__finder_links_terms7',
			'#__finder_links_terms8',
			'#__finder_links_terms9',
			'#__finder_links_termsa',
			'#__finder_links_termsb',
			'#__finder_links_termsc',
			'#__finder_links_termsd',
			'#__finder_links_termse',
			'#__finder_links_termsf',
			'#__finder_taxonomy',
			'#__finder_taxonomy_map',
			'#__finder_terms',
			'#__finder_terms_common',
			'#__finder_tokens',
			'#__finder_tokens_aggregate',
			'#__finder_types',
			'#__languages',
			'#__menu',
			'#__menu_types',
			'#__messages',
			'#__messages_cfg',
			'#__modules',
			'#__modules_menu',
			'#__newsfeeds',
			'#__overrider',
			'#__postinstall_messages',
			'#__privacy_consents',
			'#__privacy_requests',
			'#__redirect_links',
			'#__schemas',
			'#__session',
			'#__tags',
			'#__template_styles',
			'#__ucm_base',
			'#__ucm_content',
			'#__ucm_history',
			'#__updates',
			'#__update_sites',
			'#__update_sites_extensions',
			'#__usergroups',
			'#__users',
			'#__user_keys',
			'#__user_notes',
			'#__user_profiles',
			'#__user_usergroup_map',
			'#__utf8_conversion',
			'#__viewlevels',
		];
	}

	/**
	 * Get the installation sql file path for auto-detection
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	public function getInstallSqlPath(): string
	{
		return '';
	}
}
