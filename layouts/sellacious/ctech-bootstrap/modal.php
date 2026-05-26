<?php
/**
 * @version     2.6.2
 * @package     Sellacious.ctech-bootstrap.modal
 * @subpackage  Layout
 *
 * @author      Saurabh Sabharwal <hello@codeacious.tech>
 * @copyright   Copyright (C) 2005 - 2019 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('JPATH_BASE') or die;

/** @var array $displayData */
extract($displayData);

$iframe    = '';

if (isset($url) && $url != '')
{
	$iframe = '<div class="ctech-embed-responsive ctech-embed-responsive-16by9">';
	$iframe .= '<iframe class="ctech-embed-responsive-item" src="' . $url . '" width="800" height="600"></iframe>';
	$iframe .= '</div>';
}

?>
<div class="ctech-wrapper">
	<div class="ctech-modal <?php echo (isset($animation)) ? $animation : ''; ?>" id="<?php echo (isset($id)) ? $id : ''; ?>" role="dialog" aria-hidden="true" <?php echo (isset($backdrop)) ? $backdrop : ''; ?>>
		<div class="ctech-modal-dialog <?php echo (isset($classes)) ? $classes : ''; ?>" role="document">
			<div class="ctech-modal-content <?php echo (isset($contentClass)) ? $contentClass : ''; ?>">
				<?php
				if (isset($showHeader) && (isset($header) && $header != ''))
				{
					?>
					<div class="ctech-modal-header">
						<h5 class="ctech-modal-title"><?php echo (isset($header)) ? $header : ''; ?></h5>
						<button type="button" class="ctech-close" data-dismiss="ctech-modal" aria-label="close">
							<span aria-hidden="true">&times;</span>
						</button>
					</div>
					<?php
				}
				?>
				<div class="ctech-modal-body">
					<?php
					if (isset($body) && $body != '')
					{
						echo $body;
					}
					elseif (isset($url) && $url != '')
					{
						echo $iframe;
					}
					?>
				</div>
				<?php
				if (isset($footer) && $footer != '')
				{
					?>
					<div class="ctech-modal-footer">
						<?php echo $footer; ?>
					</div>
					<?php
				}
				?>
			</div>
		</div>
	</div>
</div>
