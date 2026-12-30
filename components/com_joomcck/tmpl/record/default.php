<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

if ($this->wrong !== []) {
    echo '<div class="com-joomcck"><p class="jcck-badge jcck-badge-warning">'
        . htmlspecialchars(Text::sprintf('COM_JOOMCCK_PREVIEW_WITHOUT', implode(', ', $this->wrong)), ENT_QUOTES, 'UTF-8') . '</p></div>';
}

// Only the entry point: the page itself is the overridable layout record/page.php.
echo $this->ui->render('record.page', $this->data);
