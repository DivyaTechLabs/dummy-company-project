<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var  PlgEditorCKInlineEditor4  $this */

/** @var  stdClass  $displayData */
$tmpl = $displayData;

$options  = $tmpl->options;
$name     = $tmpl->name;
$id       = $tmpl->id;
$content  = $tmpl->content;

?>
<textarea contenteditable="true" name="<?php echo $name ?>" id="<?php echo $id ?>"
		  data-ckeditor="<?php echo htmlspecialchars(json_encode($options)) ?>"><?php echo $content ?></textarea>
