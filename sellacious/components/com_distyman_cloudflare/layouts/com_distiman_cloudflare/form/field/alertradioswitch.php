<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */
// no direct access
defined('_JEXEC') or die;

/** @var array $displayData */
extract($displayData);

// Including fallback code for HTML5 non supported browsers.
JHtml::_('jquery.framework');
JHtml::_('script', 'system/html5fallback.js', ['version' => 'auto', 'relative' => true, 'conditional' => 'lt IE 9']);
JHtml::_('stylesheet', 'com_sellacious/field.switch.css', ['relative' => true, 'version' => S_VERSION_CORE]);
JHtml::_('script', 'com_sellacious/field.radioswitch.js', ['relative' => true, 'version' => S_VERSION_CORE]);

$checked  = $value == $trueValue ? ' checked' : '';
$disable  = $disabled ? ' disabled' : '';
$readonly = $readonly ? ' readonly' : '';
$change   = 'onchange="' . htmlspecialchars($onchange) . '"';

$lblTrue  = htmlspecialchars($trueLabel, ENT_COMPAT, 'UTF-8');
$lblFalse = htmlspecialchars($falseLabel, ENT_COMPAT, 'UTF-8');
?>
<script type="text/javascript">
  jQuery(document).ready(function ($) {
    $("#<?php echo $id; ?>_wrap .jff-radioswitch-ui").trigger('change');
    $("#<?php echo $id; ?>_wrap .jff-radioswitch-ui").on('change', function (e) {
      let msg = "<?php echo $confirmMsg ? \JText::sprintf($confirmMsg) : ''; ?>";
      let $this = $(this);
      let value = $(this).data(this.checked ? 'true' : 'false');

      if (msg !== '' && this.checked && !confirm(msg)) {
        $this.prop('checked', false)

        value = $(this).data('false');
      }

      $(this).closest('.jff-radioswitch').find('input[name]').val(value).trigger('change');

      return false;
    });
  })
</script>
<div id="<?php echo $id; ?>_wrap" class="jff-radioswitch <?php echo $class ?>">

	<label for="<?php echo $id; ?>_ui" class="radio-switch <?php echo $disable . $readonly ?>">
		<input type="checkbox" id="<?php echo $id; ?>_ui" value="1" class="jff-radioswitch-ui"
		       data-true="<?php echo $trueValue ?>" data-false="<?php echo $falseValue ?>" <?php echo $disable . $checked . $readonly ?>/>
		<span></span>
		<label class="radioswitch-label" data-true="<?php echo $lblTrue ?>" data-false="<?php echo $lblFalse ?>"></label>
	</label>
	<input type="hidden" name="<?php echo $name ?>" id="<?php echo $id ?>"
	       value="<?php echo $value ?>" <?php echo $change ?> <?php echo $disable ?> <?php echo $readonly ?>/><br/>
	<span class="text-<?php echo $alertType; ?>"><?php echo $message; ?></span>
</div>
