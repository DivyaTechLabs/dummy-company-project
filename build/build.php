<?php
/**
 * @version     1.5.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2017 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
define('_JEXEC', 1);

define('JOOMLA_MINIMUM_PHP', '7.4.27');

if (version_compare(PHP_VERSION, JOOMLA_MINIMUM_PHP, '<'))
{
	echo sprintf("You have PHP %s, but you need to use PHP %s or higher.", PHP_VERSION, JOOMLA_MINIMUM_PHP);

	exit(1);
}

/**
 * REQUIREMENTS FOR THIS SCRIPT:
 *
 * 0. Read the README.md file to know how to use this script correctly.
 * 1. All extension's manifests should be up to date except for the version number, Copyright year and release date.
 * 2. All files must be UTF8 encoded without BOM
 * 3. All files must strictly use CR (Unix Line Endings). Do not use LF (Mac) or CRLF (Windows).
 * 4. Non core extensions should not be present in this repo during the build process, otherwise they would be included if matched.
 * 5. All the SQL files for all included components, joomla.sql and sample_*.sql files in installation folder are up to date.
 */
define('BUILD_AUTHOR_EMAIL', 'info@sellacious.com');
define('BUILD_AUTHOR_URL', 'https://www.sellacious.com');

/* ######### DO NOT EDIT BELOW THIS LINE ######### */
require_once __DIR__ . '/includes/helper.php';
require_once __DIR__ . '/includes/build.php';
require_once __DIR__ . '/includes/component.php';
require_once __DIR__ . '/includes/file.php';
require_once __DIR__ . '/includes/library.php';
require_once __DIR__ . '/includes/module.php';
require_once __DIR__ . '/includes/package.php';
require_once __DIR__ . '/includes/plugin.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/quickstart.php';

setlocale(LC_ALL, 'en_GB');
date_default_timezone_set('Europe/London');
umask(022);

define('BUILD_CLI_COMMAND', $argv[0]);
define('JPATH_ROOT', dirname(__DIR__));
define('JPATH_INDEX_DIR', 'build/index');
define('PHP_TAB', "\t");

$opts = getopt('v:q:d:');

if (empty($opts['v']))
{
	BuildHelper::usage();

	exit;
}

$ts = isset($opts['d']) ? $opts['d'] : 'now';

$version = BuildHelper::setVersion($opts['v'], $ts);

if (!$version)
{
	BuildHelper::usage();

	exit;
}

/**
 * Quite mode options: 0 = ASK ALWAYS, 1 = DO NOT UPDATE FILES, 2 = UPDATE ALL FILES
 */
define('BUILD_QUITE_MODE', isset($opts['q']) && in_array($opts['q'], array(0, 1, 2)) ? $opts['q'] : 0);
define('BUILD_PATH_TEMP', __DIR__ . '/tmp/' . $version->full);

////// FOR MAIN SELLACIOUS REPOSITORIES FOLLOWING WOULD BE USED TO CREATE RELEASE PACKAGES //////
$extension = new SellaciousBuildPackage('pkg_sellacious');
$extension->build();

$extension = new SellaciousBuildPackage('pkg_sellacious_extended');
$extension->build();

////// FOLLOWING ARE THE OTHER PACKAGES, THESE ALREADY EXIST IN THE CORE/EXTENDED PACKAGES //////
$extension = new SellaciousBuildPackage('pkg_sellacious_hyperlocal');
$extension->build();

$extension = new SellaciousBuildPackage('pkg_sellacious_templates');
$extension->build();

////// FOR TEMPLATE QUICKSTART REPOSITORIES FOLLOWING WOULD BE USED ONLY AND NOT THE ABOVE //////
$extension = new SellaciousBuildQuickStart('Sellacious-Quickstart');
$extension->build();
