<?php
/**
 * @package        DistyParts.Cli
 *
 * @copyright  (C) 2025 DistyParts. All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * CLI script to add and populate search_sku column in sellacious products table.
 *
 * This script:
 * 1. Adds a new 'search_sku' column to the products table if it doesn't exist
 * 2. Populates it with normalized local_sku values in batches
 * 3. Handles over 13 million products efficiently
 *
 * Usage: /usr/bin/php /path/to/site/cli/update_products_search_sku.php [--batch-size=10000] [--dry-run]
 */

// Configure error reporting to maximum for CLI output.
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load configuration
require_once dirname(__DIR__) . '/configuration.php';
$config = new JConfig;

// Configuration constants
const DEFAULT_BATCH_SIZE = 10000;
const MAX_BATCH_SIZE     = 50000;
const BATCH_SLEEP        = 100000; // 0.1 seconds

// Global variables
/** @var  PDO $db */
$db        = null;
$batchSize = DEFAULT_BATCH_SIZE;
$dryRun    = false;
$tableName = '';

/**
 * Parse command line arguments
 */
function parseArguments()
{
	global $batchSize, $dryRun;

	$options = getopt('', ['batch-size:', 'dry-run']);

	// Get batch size
	if (isset($options['batch-size']))
	{
		$batchSize = min((int) $options['batch-size'], MAX_BATCH_SIZE);
	}

	// Check for dry run
	$dryRun = isset($options['dry-run']);

	echo "Configuration:\n";
	echo "  Batch Size: " . $batchSize . "\n";
	echo "  Dry Run: " . ($dryRun ? 'Yes' : 'No') . "\n\n";
}

/**
 * Initialize database connection
 */
function initDatabase()
{
	global $db, $tableName, $config;

	try
	{
		$dsn = "mysql:host=$config->host;dbname=$config->db;charset=utf8mb4";
		$db  = new PDO($dsn, $config->user, $config->password, [
			PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
		]);

		// Set SQL mode to be more permissive
		$db->exec("SET SQL_MODE=0");

		$tableName = $config->dbprefix . 'sellacious_products';

		echo "Database connected successfully.\n\n";
	}
	catch (PDOException $e)
	{
		die("Database connection failed: " . $e->getMessage() . "\n");
	}
}

/**
 * Add search_sku column if it doesn't exist
 */
function addSearchSkuColumn()
{
	global $db, $tableName, $dryRun;

	echo "Checking if search_sku column exists...\n";

	// Check if column exists
	$query  = "SHOW COLUMNS FROM `$tableName` LIKE 'search_sku'";
	$stmt   = $db->query($query);
	$column = $stmt->fetchColumn();

	if (!$column)
	{
		echo "Adding search_sku column...\n";

		if (!$dryRun)
		{
			$query = "ALTER TABLE `$tableName` ADD COLUMN `search_sku` VARCHAR(50) NULL AFTER `local_sku`";
			$db->exec($query);

			// Add index for better performance
			$query = "ALTER TABLE `$tableName` ADD INDEX `idx_search_sku` (`search_sku`)";
			$db->exec($query);
		}

		echo "search_sku column added successfully.\n";
	}
	else
	{
		echo "search_sku column already exists.\n";
	}

	echo "\n";
}

/**
 * Get total count of products that need search_sku update
 */
function getTotalProductsCount(): int
{
	global $db, $tableName;

	// First check if search_sku column exists
	$query        = "SHOW COLUMNS FROM `$tableName` LIKE 'search_sku'";
	$stmt         = $db->query($query);
	$columnExists = $stmt->fetchColumn();

	if (!$columnExists)
	{
		// If column doesn't exist, count all products with local_sku
		$query = "SELECT COUNT(*) FROM `$tableName` WHERE `local_sku` IS NOT NULL AND `local_sku` != ''";
	}
	else
	{
		// If column exists, count only those that need updating
		$query = "SELECT COUNT(*) FROM `$tableName` WHERE `local_sku` IS NOT NULL AND `local_sku` != '' AND `search_sku` IS NULL";
	}

	$stmt = $db->query($query);

	return (int) $stmt->fetchColumn();
}

/**
 * Main execution function
 */
function main()
{
	echo "Starting products search_sku update process...\n\n";

	try
	{
		// Step 1: Check if column exists, add if not
		addSearchSkuColumn();

		// Step 2: Get total count of products to process
		$totalProducts = getTotalProductsCount();
		echo "Total products to process: " . number_format($totalProducts) . "\n\n";

		if ($totalProducts == 0)
		{
			echo "No products found to process.\n";

			return;
		}

		// Step 3: Process products in batches
		processProductsInBatches($totalProducts);

		echo "\nProcess completed successfully!\n";
	}
	catch (Exception $e)
	{
		echo "Error: " . $e->getMessage() . "\n";
		echo "Stack trace: " . $e->getTraceAsString() . "\n";
		exit(1);
	}
}

/**
 * Process products in batches using in-place database updates
 */
function processProductsInBatches($totalProducts)
{
	$processed = 0;
	$startTime = microtime(true);

	echo "Starting batch processing...\n\n";

	do
	{
		$batchStartTime = microtime(true);

		// Process batch using in-place SQL update
		$batchProcessed = processBatchInPlace();

		if ($batchProcessed == 0)
		{
			break;
		}

		$processed += $batchProcessed;

		// Calculate timing
		$batchTime              = microtime(true) - $batchStartTime;
		$totalTime              = microtime(true) - $startTime;
		$avgTimePerProduct      = $totalTime / max($processed, 1);
		$remainingProducts      = $totalProducts - $processed;
		$estimatedTimeRemaining = $remainingProducts * $avgTimePerProduct;

		// Progress output
		$progress = ($processed / $totalProducts) * 100;
		printf(
			"Processed: %s/%s (%.1f%%) | Batch: %s products in %.2fs | Total time: %s | ETA: %s\n",
			number_format($processed),
			number_format($totalProducts),
			$progress,
			number_format($batchProcessed),
			$batchTime,
			formatTime($totalTime),
			formatTime($estimatedTimeRemaining)
		);

		// Sleep between batches to prevent overwhelming the database
		usleep(BATCH_SLEEP);

	} while ($processed < $totalProducts);

	echo "\nBatch processing completed!\n";
	echo "Total processed: " . number_format($processed) . " products\n";
	echo "Total time: " . formatTime(microtime(true) - $startTime) . "\n";
}

/**
 * Process a batch of products using in-place SQL update
 */
function processBatchInPlace(): int
{
	global $db, $tableName, $batchSize, $dryRun;

	// Check if search_sku column exists
	$query        = "SHOW COLUMNS FROM `$tableName` LIKE 'search_sku'";
	$stmt         = $db->query($query);
	$columnExists = $stmt->fetchColumn();

	if (!$columnExists)
	{
		// Column doesn't exist yet, return 0
		return 0;
	}

	if ($dryRun)
	{
		// In dry run mode, simulate processing
		$query = "SELECT COUNT(*) FROM `$tableName` WHERE `local_sku` IS NOT NULL AND `local_sku` != '' AND `search_sku` IS NULL LIMIT " . $batchSize;
		$stmt  = $db->query($query);

		return (int) $stmt->fetchColumn();
	}

	// Use MySQL built-in string functions for normalization
	$query = "UPDATE `$tableName` 
		SET `search_sku` = LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(`local_sku`, '-', ''), '/', ''), '.', ''), '''', ''), ' ', ''), '_', ''))
		WHERE `local_sku` IS NOT NULL 
		AND `local_sku` != '' 
		AND `search_sku` IS NULL
		LIMIT " . $batchSize;

	$stmt = $db->prepare($query);
	$stmt->execute();

	return $stmt->rowCount();
}

/**
 * Format time in human-readable format
 */
function formatTime($seconds): string
{
	$hours   = floor($seconds / 3600);
	$minutes = floor(($seconds % 3600) / 60);
	$seconds = $seconds % 60;

	if ($hours > 0)
	{
		return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
	}
	else
	{
		return sprintf('%02d:%02d', $minutes, $seconds);
	}
}

// Main execution
parseArguments();
initDatabase();
main();
