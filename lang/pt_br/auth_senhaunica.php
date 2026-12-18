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
 * Strings (pt_br).
 *
 * @package    auth_senhaunica
 * @copyright  2026 FFLCH STI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['admins'] = 'Administradores do site (números USP)';
$string['admins_desc'] = 'Números USP separados por vírgula (SENHAUNICA_ADMINS). Ao entrar, esses usuários viram administradores do site. Ninguém é removido automaticamente.';
$string['auth_senhaunicadescription'] = 'Login com a Senha Única USP (OAuth 1.0a).';
$string['callbackid'] = 'ID do callback';
$string['callbackid_desc'] = 'ID do callback cadastrado na USP (SENHAUNICA_CALLBACK_ID).';
$string['devurl'] = 'URL do oauth de desenvolvimento';
$string['devurl_desc'] = 'Deixe vazio para usar o servidor de produção (https://uspdigital.usp.br/wsusuario/oauth). Servidor de dev da USP: https://dev.uspdigital.usp.br/wsusuario/oauth. senhaunica-faker (docker): http://auth.local:3141/wsusuario/oauth';
$string['errordesabilitado'] = 'A autenticação Senha Única USP não está habilitada.';
$string['errornaocadastrado'] = 'O número USP {$a} não está cadastrado neste Moodle.';
$string['errornaoconfigurado'] = 'A autenticação Senha Única USP não está configurada (chave e segredo).';
$string['errornologin'] = 'O servidor da USP não devolveu o login do usuário.';
$string['erroroauth'] = 'Erro na comunicação com o servidor da Senha Única USP: {$a}';
$string['erroroutraauth'] = 'Esta conta usa outro método de autenticação ({$a}). Procure a administração do site.';
$string['errorsessao'] = 'O login pela Senha Única USP expirou ou já foi usado. Tente de novo.';
$string['errorsuspenso'] = 'Esta conta está suspensa.';
$string['info'] = 'URL de callback a cadastrar na USP: <code>{$a}</code>';
$string['key'] = 'Chave';
$string['key_desc'] = 'Consumer key do oauth (SENHAUNICA_KEY), ex.: fflch_sti.';
$string['loginbutton'] = 'Entrar com a Senha Única USP';
$string['onlylocalusers'] = 'Somente usuários cadastrados';
$string['onlylocalusers_desc'] = 'Se ligado, só entram usuários já cadastrados com este método de autenticação. Senão, a conta é criada no primeiro acesso.';
$string['pluginname'] = 'Senha Única USP';
$string['privacy:metadata'] = 'O plugin Senha Única USP não guarda dados pessoais próprios; usa a tabela de usuários do Moodle.';
$string['secret'] = 'Segredo';
$string['secret_desc'] = 'Consumer secret do oauth (SENHAUNICA_SECRET).';
