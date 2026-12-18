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
 * Login pela Senha Única USP: inicia o fluxo OAuth e recebe o callback.
 *
 * - Sem oauth_verifier: pede as credenciais temporárias e manda o usuário para
 *   a tela de login da USP (authorize?oauth_token=...&callback_id=...).
 * - Com oauth_verifier (callback): troca pelas credenciais de acesso, busca os
 *   dados do usuário, cria/atualiza a conta e faz o login no Moodle.
 *
 * Callback a cadastrar na USP: https://<moodle>/auth/senhaunica/login.php
 *
 * O senhaunica-faker (dev) não usa o callback cadastrado: monta-o como
 * referer + "callback". Por isso o botão aponta para "login.php/" e, com URL de
 * dev configurada, o redirecionamento é feito por uma página com
 * referrer-policy que envia a URL completa: o callback vira
 * "login.php/callback?oauth_token=...", que cai neste mesmo arquivo (PATH_INFO).
 *
 * @package    auth_senhaunica
 * @copyright  2026 FFLCH STI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing
require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/login/lib.php');

use auth_senhaunica\oauth_client;

$PAGE->set_url(new moodle_url('/auth/senhaunica/login.php'));
$PAGE->set_context(context_system::instance());

if (!is_enabled_auth('senhaunica')) {
    throw new moodle_exception('errordesabilitado', 'auth_senhaunica');
}

/** @var auth_plugin_senhaunica $auth */
$auth = get_auth_plugin('senhaunica');
$config = get_config('auth_senhaunica');
if (empty($config->key) || empty($config->secret)) {
    throw new moodle_exception('errornaoconfigurado', 'auth_senhaunica');
}
$client = new oauth_client($auth->get_base_url(), $config->key, $config->secret, (string) ($config->callbackid ?? ''));

$verifier = optional_param('oauth_verifier', '', PARAM_RAW_TRIMMED);
$token = optional_param('oauth_token', '', PARAM_RAW_TRIMMED);

if ($verifier === '') {
    // Passo 1: credenciais temporárias e redirecionamento para o login da USP.
    if (isloggedin() && !isguestuser()) {
        redirect(core_login_get_return_url());
    }
    [$rtoken, $rsecret] = $client->request_token();
    $SESSION->auth_senhaunica = ['token' => $rtoken, 'secret' => $rsecret];
    $url = $client->authorize_url($rtoken);

    if (trim($config->devurl ?? '') === '') {
        redirect($url);
    }

    // Dev/faker: página com referrer-policy que envia a URL completa (ver acima).
    header('Content-Type: text/html; charset=utf-8');
    header('Referrer-Policy: unsafe-url');
    $urljs = json_encode($url, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $urlhtml = s($url);
    echo "<!DOCTYPE html><html><head><meta charset=\"utf-8\"><meta name=\"referrer\" content=\"unsafe-url\">"
        . "<title>Senha Única USP</title></head><body>"
        . "<p><a href=\"{$urlhtml}\">Senha Única USP</a></p>"
        . "<script>window.location.replace({$urljs});</script></body></html>";
    exit;
}

// Passo 2: callback.
$temp = $SESSION->auth_senhaunica ?? null;
unset($SESSION->auth_senhaunica);
if (empty($temp['token']) || ($token !== '' && !hash_equals($temp['token'], $token))) {
    // Sessão expirada, callback repetido ou token de outro login.
    redirect(new moodle_url('/login/index.php'), get_string('errorsessao', 'auth_senhaunica'), null,
        \core\output\notification::NOTIFY_ERROR);
}

[$atoken, $asecret] = $client->access_token($temp['token'], $temp['secret'], $verifier);
$oauthuser = $client->user_details($atoken, $asecret);

try {
    $auth->login_oauth_user($oauthuser);
} catch (moodle_exception $e) {
    // O debuginfo (SQL e erro do banco, por exemplo) não aparece na tela: vai para o log.
    error_log('auth_senhaunica: ' . $e->getMessage() . (empty($e->debuginfo) ? '' : ' | ' . $e->debuginfo)
        . ' | loginUsuario=' . ($oauthuser['loginUsuario'] ?? '?'));
    redirect(new moodle_url('/login/index.php'), $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
}

redirect(core_login_get_return_url());
