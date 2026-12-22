<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die();

jimport('joomla.application.component.view');
class JoomcckViewGroup extends MViewBase
{

	public function display($tpl = null)
	{
		$app = \Joomla\CMS\Factory::getApplication();

		$this->state = $this->get('State');
		$this->item = $this->get('Item');

		$app->input->set('type_id', $this->state->get('groups.type'));
		$app->input->set('return', $this->state->get('groups.return'));

		$this->form = $this->get('Form');

		if(count($errors = $this->get('Errors')))
		{
			throw new Exception( implode("\n", $errors),500);

		}

		parent::display($tpl);
	}

	protected function addToolbar()
	{
		\Joomla\CMS\Factory::getApplication()->input->set('hidemainmenu', true);

		$user		= \Joomla\CMS\Factory::getApplication()->getIdentity();
		$isNew		= ($this->item->id == 0);
		$checkedOut	= !($this->item->checked_out == 0 || $this->item->checked_out == $user->get('id'));

		\Joomla\CMS\Toolbar\ToolbarHelper::title(($isNew ? \Joomla\CMS\Language\Text::_('CNEWGROUP') : \Joomla\CMS\Language\Text::_('CEDITGROUP')), ($isNew ? 'field_new.png' : 'field_edit.png'));

		if (!$checkedOut){
			\Joomla\CMS\Toolbar\ToolbarHelper::apply('group.apply', 'JTOOLBAR_APPLY');
			\Joomla\CMS\Toolbar\ToolbarHelper::save('group.save', 'JTOOLBAR_SAVE');
			\Joomla\CMS\Toolbar\ToolbarHelper::custom('group.save2new', 'save-new.png', 'save-new_f2.png', 'JTOOLBAR_SAVE_AND_NEW', false);
			if(!$isNew) \Joomla\CMS\Toolbar\ToolbarHelper::custom('group.save2copy', 'save-copy.png', 'save-copy_f2.png', 'JTOOLBAR_SAVE_AS_COPY', false);
		}
		if($isNew)
		{
			$bar = \Joomla\CMS\Toolbar\Toolbar::getInstance();
			$bar->appendButton('Custom', '<a class="btn btn-sm btn-light border" href="'.\Joomla\CMS\Router\Route::_('index.php?option=com_joomcck&view=groups').'"><i class="icon-cancel "></i> '.\Joomla\CMS\Language\Text::_('JTOOLBAR_CANCEL').'</a>', 'cancel');
		}
		else
		{
			\Joomla\CMS\Toolbar\ToolbarHelper::cancel('group.cancel', 'JTOOLBAR_CANCEL');
		}
		\Joomla\CMS\Toolbar\ToolbarHelper::divider();
	}
}
