<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Sellacious\Timeline\TimelineEvent;

/** @var TimelineEvent[] $displayData */
$events = $displayData;

if ($events):
	?>
	<div class="history-tl-container">
		<ul class="tl">
			<?php foreach ($events as $event): ?>
				<?php echo $event->render(); ?>
			<?php endforeach; ?>
		</ul>
	</div>
	<div class="history-event-response">
		<?php foreach ($events as $event):
			if ($resp = $event->getResponseJson(true)): ?>
				<pre class="hidden tl-response event-<?php echo $event->getEventId(); ?>">
					<code class="language-json"><?php echo $resp; ?></code>
				</pre>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

