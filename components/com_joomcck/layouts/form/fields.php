<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/**
 * Where the questions of a form are on the page. Copy this file to place them yourself, with any HTML around them:
 *
 *     <jcck-field name="title"></jcck-field>        one question; a field of the content type is "fields.price"
 *     <jcck-errors></jcck-errors>                   what is wrong, after a try to save
 *     <jcck-buttons></jcck-buttons>                 The buttons, also more than once
 *     <jcck-fields></jcck-fields>                   all questions that have no other place, in the usual order
 *
 * What you leave out is added at the end, so nothing gets lost. A copy with the name form/fields/<alias>.php is
 * only for the content type with that alias.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array $displayData
 */
?>
<jcck-fields></jcck-fields>
