<?php
defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Factory;

class JFormFieldChannelField extends FormField
{
    protected $type = 'ChannelField';

    protected function getInput()
    {
        $html = [];
        $html[] = '<div class="input-group">';
        $html[] = '<span class="input-group-text">@</span>';
        $html[] = '<input type="text" name="' . $this->name . '" id="' . $this->id . '" ';
        $html[] = 'value="' . htmlspecialchars($this->value, ENT_COMPAT, 'UTF-8') . '" ';
        $html[] = 'class="form-control" placeholder="username" />';
        $html[] = '</div>';
        $html[] = '<small class="form-text text-muted">Введите username канала (без @)</small>';

        return implode('', $html);
    }
}