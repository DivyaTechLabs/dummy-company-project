<?php
/**
 * @version    1.0.0
 * @package    IzDebug
 * @author     Izhar Aazmi <izharaazmi@gmail.com>
 * @copyright  2012 (c) Izhar Aazmi. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Display the content of a variable with <pre> tag wrapping for readability.
 * Uses print_r or var_dump functions of PHP internally.
 *
 * @param   mixed  $data  Data to display
 * @param   bool   $die   Stop script execution immediately after displaying
 * @param   bool   $dump  More verbose display (Use var_dump)
 *
 * @return  void
 *
 * @since   1.0.0
 */
function printr($data, $die = false, $dump = false)
{
	iz_debug_load();
	$trace = debug_backtrace();

	echo '<pre style="overflow-x: auto; white-space: nowrap;">'. '<a class="btn btn-sm btn-printr">SHOW/HIDE</a><div class="printr-content">';

	if (isset($trace[1]['class']))
	{
		echo sprintf('Called from context %s::%s()<br/>at %s:%d<br/><br/>', $trace[1]['class'], $trace[1]['function'], $trace[0]['file'], $trace[0]['line']);
	}
	elseif (isset($trace[1]['function']))
	{
		echo sprintf('Called from context %s()<br/>at %s:%d<br/><br/>', $trace[1]['function'], $trace[0]['file'], $trace[0]['line']);
	}
	else
	{
		echo sprintf('Called from global context at %s:%d<br/><br/>', $trace[0]['file'], $trace[0]['line']);
	}


	if ($dump)
	{
		var_dump($data);
	}
	else
	{
		echo str_replace(array("\n", ' '), array('<br/>', '&nbsp;'), htmlspecialchars(print_r($data, true)));
	}

	echo '</div></pre>';

	if ($die)
	{
		exit;
	}
}

/**
 * Display the call stack backtrace from the current scope with <pre> tag wrapping for readability.
 *
 * @param   int    $limit  Maximum level to go back in the trace.
 * @param   bool   $die    Stop script execution immediately after displaying
 * @param   mixed  $extra  Additional data to append to the trace display.
 *
 * @return  void
 *
 * @since   1.0.0
 */
function trace($limit = 1, $die = false, $extra = null)
{
	iz_debug_load();

	ob_start();
	debug_print_backtrace();
	$dump = ob_get_clean();

	if ($limit)
	{
		$offset = 1;
		$trace  = explode("\n#", $dump);
		$dump   = array_slice($trace, $offset, $limit + $offset);
		$dump   = implode("\n#", $dump);
	}

	echo '<pre style="overflow-x: auto; white-space: nowrap;">
				<a class="btn btn-sm btn-printr">SHOW/HIDE</a><div class="printr-content">';
	echo '#' . nl2br($dump) . "\n\n\n" . print_r($extra, true);
	echo '</div></pre>';

	if ($die)
	{
		exit;
	}
}

/**
 * Load the collapsing script
 *
 * @return  void
 *
 * @since   1.0.0
 */
function iz_debug_load()
{
	// Load only once
	static $loaded = false;

	if (!$loaded)
	{
		echo <<<S
			<script>
			jQuery(function($) {
				$(document).ready(function() {
					$('.btn-printr').click(function() {
						$(this).closest('pre').find('.printr-content').toggle();
					});
				});
			});
			</script>
S;
		$loaded = true;
	}
}
