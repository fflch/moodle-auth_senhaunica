<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Configuração do plugin (Administração > Plugins > Autenticação > Senha Única USP).
 *
 * @package    auth_senhaunica
 * @copyright  2026 FFLCH STI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $callback = (new moodle_url('/auth/senhaunica/login.php'))->out(false);
    $settings->add(new admin_setting_heading('auth_senhaunica/info', '',
        get_string('info', 'auth_senhaunica', $callback)));

    // SENHAUNICA_KEY / SENHAUNICA_SECRET / SENHAUNICA_CALLBACK_ID.
    $settings->add(new admin_setting_configtext('auth_senhaunica/key',
        get_string('key', 'auth_senhaunica'), get_string('key_desc', 'auth_senhaunica'), '', PARAM_RAW_TRIMMED));
    $settings->add(new admin_setting_configpasswordunmask('auth_senhaunica/secret',
        get_string('secret', 'auth_senhaunica'), get_string('secret_desc', 'auth_senhaunica'), ''));
    $settings->add(new admin_setting_configtext('auth_senhaunica/callbackid',
        get_string('callbackid', 'auth_senhaunica'), get_string('callbackid_desc', 'auth_senhaunica'), '', PARAM_ALPHANUM));

    // SENHAUNICA_DEV.
    $settings->add(new admin_setting_configtext('auth_senhaunica/devurl',
        get_string('devurl', 'auth_senhaunica'), get_string('devurl_desc', 'auth_senhaunica'), '', PARAM_URL));

    // SENHAUNICA_ADMINS.
    $settings->add(new admin_setting_configtext('auth_senhaunica/admins',
        get_string('admins', 'auth_senhaunica'), get_string('admins_desc', 'auth_senhaunica'), '', PARAM_SEQUENCE));

    // onlyLocalUsers.
    $settings->add(new admin_setting_configcheckbox('auth_senhaunica/onlylocalusers',
        get_string('onlylocalusers', 'auth_senhaunica'), get_string('onlylocalusers_desc', 'auth_senhaunica'), 0));
}
