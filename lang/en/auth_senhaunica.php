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
 * Strings (en).
 *
 * @package    auth_senhaunica
 * @copyright  2026 FFLCH STI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['admins'] = 'Site administrators (USP numbers)';
$string['admins_desc'] = 'Comma-separated USP numbers (SENHAUNICA_ADMINS). On login, these users become site administrators. Nobody is removed automatically.';
$string['auth_senhaunicadescription'] = 'Log in with the USP single sign-on (Senha Única USP, OAuth 1.0a).';
$string['callbackid'] = 'Callback ID';
$string['callbackid_desc'] = 'ID of the callback registered at USP (SENHAUNICA_CALLBACK_ID).';
$string['devurl'] = 'Development OAuth URL';
$string['devurl_desc'] = 'Leave empty to use the production server (https://uspdigital.usp.br/wsusuario/oauth). USP development server: https://dev.uspdigital.usp.br/wsusuario/oauth. senhaunica-faker (docker): http://auth.local:3141/wsusuario/oauth';
$string['errordesabilitado'] = 'The Senha Única USP authentication is not enabled.';
$string['errornaocadastrado'] = 'The USP number {$a} is not registered in this Moodle.';
$string['errornaoconfigurado'] = 'The Senha Única USP authentication is not configured (key and secret).';
$string['errornologin'] = 'The USP server did not return the user login.';
$string['erroroauth'] = 'Error communicating with the Senha Única USP server: {$a}';
$string['erroroutraauth'] = 'This account uses another authentication method ({$a}). Ask the site administrator.';
$string['errorsessao'] = 'The Senha Única USP login expired or was already used. Please try again.';
$string['errorsuspenso'] = 'This account is suspended.';
$string['info'] = 'Callback URL to register at USP: <code>{$a}</code>';
$string['key'] = 'Key';
$string['key_desc'] = 'OAuth consumer key (SENHAUNICA_KEY), e.g. fflch_sti.';
$string['loginbutton'] = 'Log in with Senha Única USP';
$string['onlylocalusers'] = 'Only registered users';
$string['onlylocalusers_desc'] = 'If enabled, only users already registered with this authentication method can log in. Otherwise, the account is created on the first login.';
$string['pluginname'] = 'Senha Única USP';
$string['privacy:metadata'] = 'The Senha Única USP plugin does not store personal data of its own; it uses the Moodle user table.';
$string['secret'] = 'Secret';
$string['secret_desc'] = 'OAuth consumer secret (SENHAUNICA_SECRET).';
