<?php
namespace Joomla\Component\Telegramimporterds\Administrator\View\Config;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;

class HtmlView extends BaseHtmlView
{
    protected $form;
    protected $item;
    protected $state;

    public function display($tpl = null)
    {
        $this->form = $this->get('Form');
        $this->item = $this->get('Item');
        
        $this->addToolbar();
        $this->addScripts();
        
        parent::display($tpl);
    }

    protected function addToolbar()
    {
        ToolbarHelper::title(Text::_('COM_TELEGRAMIMPORTERDS_CONFIGURATION'), 'cog');

        $toolbar = Toolbar::getInstance('toolbar');

        $toolbar->apply('config.save');
        $toolbar->save('config.save');
        $toolbar->cancel('config.cancel');
        
        $toolbar->linkButton('primary', 'COM_TELEGRAMIMPORTERDS_TEST_CONNECTION')
            ->url('#')
            ->icon('icon-plug')
            ->onclick('testTelegramConnection()');

        $toolbar->linkButton('info', 'COM_TELEGRAMIMPORTERDS_DASHBOARD')
            ->url('index.php?option=com_telegramimporterds&view=dashboard')
            ->icon('icon-dashboard');

        ToolbarHelper::preferences('com_telegramimporterds');
    }

    protected function addScripts()
    {
        HTMLHelper::_('jquery.framework');
        HTMLHelper::_('behavior.core');
        HTMLHelper::_('formbehavior.chosen', 'select');

        $doc = Factory::getDocument();
        $doc->addScriptDeclaration("
            function testTelegramConnection() {
                const botToken = document.getElementById('jform_bot_token').value;
                const channelId = document.getElementById('jform_test_channel').value;

                if (!botToken) {
                    alert('" . Text::_('COM_TELEGRAMIMPORTERDS_ERROR_BOT_TOKEN_EMPTY') . "');
                    return;
                }

                const button = event.target;
                const originalText = button.innerHTML;
                button.innerHTML = '<span class=\"icon-spinner icon-spin\"></span> " . Text::_('COM_TELEGRAMIMPORTERDS_TESTING') . "';
                button.disabled = true;

                const formData = new FormData();
                formData.append('bot_token', botToken);
                if (channelId) {
                    formData.append('channel_id', channelId);
                }
                formData.append('" . \JSession::getFormToken() . "', 1);

                fetch('index.php?option=com_telegramimporterds&task=config.testConnection&format=json', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    button.innerHTML = originalText;
                    button.disabled = false;

                    if (data.success) {
                        let message = '" . Text::_('COM_TELEGRAMIMPORTERDS_CONNECTION_SUCCESS') . "';
                        message += '\\\\n' + '" . Text::_('COM_TELEGRAMIMPORTERDS_BOT_NAME') . ": ' + data.bot_name;
                        message += '\\\\n' + '" . Text::_('COM_TELEGRAMIMPORTERDS_BOT_USERNAME') . ": ' + data.bot_username;
                        
                        if (data.channel) {
                            message += '\\\\n' + '" . Text::_('COM_TELEGRAMIMPORTERDS_CHANNEL_ACCESS') . ": ' + data.channel.channel_title;
                        }
                        
                        alert(message);
                    } else {
                        alert('" . Text::_('COM_TELEGRAMIMPORTERDS_CONNECTION_FAILED') . ": ' + data.error);
                    }
                })
                .catch(error => {
                    button.innerHTML = originalText;
                    button.disabled = false;
                    alert('" . Text::_('COM_TELEGRAMIMPORTERDS_CONNECTION_ERROR') . ": ' + error);
                });
            }

            function addChannel() {
                const channelsContainer = document.getElementById('channels-container');
                const channelCount = channelsContainer.children.length;
                const newChannel = document.createElement('div');
                newChannel.className = 'channel-row card mb-3';
                newChannel.innerHTML = `
                    <div class='card-body'>
                        <div class='row'>
                            <div class='col-md-3'>
                                <label>" . Text::_('COM_TELEGRAMIMPORTERDS_CHANNEL_ID') . "</label>
                                <input type='text' name='jform[channels][${channelCount}][channel_id]' class='form-control' placeholder='@channelname' />
                            </div>
                            <div class='col-md-3'>
                                <label>" . Text::_('COM_TELEGRAMIMPORTERDS_CHANNEL_NAME') . "</label>
                                <input type='text' name='jform[channels][${channelCount}][channel_name]' class='form-control' placeholder='" . Text::_('COM_TELEGRAMIMPORTERDS_CHANNEL_NAME_PLACEHOLDER') . "' />
                            </div>
                            <div class='col-md-3'>
                                <label>" . Text::_('COM_TELEGRAMIMPORTERDS_CATEGORY') . "</label>
                                " . $this->getCategoriesSelect($channelCount) . "
                            </div>
                            <div class='col-md-2'>
                                <label>" . Text::_('COM_TELEGRAMIMPORTERDS_AUTHOR') . "</label>
                                " . $this->getUsersSelect($channelCount) . "
                            </div>
                            <div class='col-md-1'>
                                <label>&nbsp;</label>
                                <button type='button' class='btn btn-danger btn-block' onclick='removeChannel(this)'>
                                    <span class='icon-minus'></span>
                                </button>
                            </div>
                        </div>
                        <div class='row mt-2'>
                            <div class='col-md-12'>
                                <label class='checkbox-inline'>
                                    <input type='checkbox' name='jform[channels][${channelCount}][is_active]' value='1' checked /> 
                                    " . Text::_('COM_TELEGRAMIMPORTERDS_ACTIVE') . "
                                </label>
                            </div>
                        </div>
                    </div>
                `;
                channelsContainer.appendChild(newChannel);
                jQuery('select').chosen();
            }

            function removeChannel(button) {
                button.closest('.channel-row').remove();
                reindexChannels();
            }

            function reindexChannels() {
                const container = document.getElementById('channels-container');
                const rows = container.getElementsByClassName('channel-row');
                Array.from(rows).forEach((row, index) => {
                    const inputs = row.getElementsByTagName('input');
                    const selects = row.getElementsByTagName('select');
                    
                    Array.from(inputs).forEach(input => {
                        input.name = input.name.replace(/\\[\\d+\\]/, '[' + index + ']');
                    });
                    
                    Array.from(selects).forEach(select => {
                        select.name = select.name.replace(/\\[\\d+\\]/, '[' + index + ']');
                    });
                });
            }
        ");
    }

    private function getCategoriesSelect($index)
    {
        $model = $this->getModel();
        $categories = $model->getCategories();
        
        $html = '<select name="jform[channels][' . $index . '][category_id]" class="form-control">';
        $html .= '<option value="">' . Text::_('JSELECT') . '</option>';
        
        foreach ($categories as $category) {
            $html .= '<option value="' . $category->id . '">' . htmlspecialchars($category->title) . '</option>';
        }
        
        $html .= '</select>';
        return $html;
    }

    private function getUsersSelect($index)
    {
        $model = $this->getModel();
        $users = $model->getUsers();
        
        $html = '<select name="jform[channels][' . $index . '][author_id]" class="form-control">';
        $html .= '<option value="">' . Text::_('JSELECT') . '</option>';
        
        foreach ($users as $user) {
            $html .= '<option value="' . $user->id . '">' . htmlspecialchars($user->name) . ' (' . $user->username . ')</option>';
        }
        
        $html .= '</select>';
        return $html;
    }
}