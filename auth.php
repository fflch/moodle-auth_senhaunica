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
 * Autenticação pela Senha Única USP (OAuth 1.0a).
 *
 * @package    auth_senhaunica
 * @copyright  2026 FFLCH STI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/authlib.php');

/**
 * Plugin de autenticação Senha Única USP.
 *
 * Não há login por senha no Moodle: o botão da tela de login leva ao
 * login.php, que faz o fluxo OAuth com o servidor da USP.
 */
class auth_plugin_senhaunica extends auth_plugin_base {

    /** @var array|null Dados do usuário vindos do oauth, usados por get_userinfo(). */
    protected static $oauthuser = null;

    /**
     * Campos que vêm da Senha Única: travados no perfil (user/edit.php) e
     * atualizados a cada login.
     */
    const CAMPOS_USP = ['firstname', 'lastname', 'email', 'idnumber'];

    /**
     * Construtor.
     *
     * O travamento dos campos é fixo (não depende da configuração salva):
     * o formulário de perfil lê field_lock_* do plugin e congela o campo.
     */
    public function __construct() {
        $this->authtype = 'senhaunica';
        $this->config = get_config('auth_senhaunica');
        foreach (self::CAMPOS_USP as $campo) {
            $this->config->{'field_lock_' . $campo} = 'locked';
            $this->config->{'field_updatelocal_' . $campo} = 'onlogin';
        }
    }

    /**
     * Login por usuário e senha no formulário do Moodle: nunca aceito.
     *
     * @param string $username
     * @param string $password
     * @return bool
     */
    public function user_login($username, $password) {
        return false;
    }

    /**
     * A senha fica na USP, não no Moodle.
     *
     * @return bool
     */
    public function prevent_local_passwords() {
        return true;
    }

    /**
     * Autenticação externa.
     *
     * @return bool
     */
    public function is_internal() {
        return false;
    }

    /**
     * A senha é trocada no sistema da USP.
     *
     * @return bool
     */
    public function can_change_password() {
        return false;
    }

    /**
     * Link para trocar a senha (página da USP).
     *
     * @return moodle_url|null
     */
    public function change_password_url() {
        return new moodle_url('https://uspdigital.usp.br/webusuario');
    }

    /**
     * Botão "Entrar com a Senha Única USP" na tela de login.
     *
     * A URL termina em "/" de propósito (ver login.php): o senhaunica-faker monta
     * o callback como referer + "callback".
     *
     * @param string|moodle_url $wantsurl
     * @return array
     */
    public function loginpage_idp_list($wantsurl) {
        global $CFG;
        if (empty($this->config->key) || empty($this->config->secret)) {
            return [];
        }
        return [[
            'url' => new moodle_url($CFG->wwwroot . '/auth/senhaunica/login.php/'),
            'iconurl' => new moodle_url('/auth/senhaunica/pix/usp.svg'),
            'name' => get_string('loginbutton', 'auth_senhaunica'),
        ]];
    }

    /**
     * URL base do servidor oauth: produção da USP ou a de dev/faker configurada.
     *
     * @return string
     */
    public function get_base_url(): string {
        $dev = trim($this->config->devurl ?? '');
        return rtrim($dev !== '' ? $dev : 'https://uspdigital.usp.br/wsusuario/oauth', '/');
    }

    /**
     * Guarda os dados do oauth para get_userinfo() (usado por create_user_record()).
     *
     * @param array $oauthuser
     */
    public static function set_oauth_user(array $oauthuser): void {
        self::$oauthuser = $oauthuser;
    }

    /**
     * Dados do usuário no formato do Moodle, a partir do retorno do oauth.
     *
     * @param string $username número USP
     * @return array|false
     */
    public function get_userinfo($username) {
        $u = self::$oauthuser;
        if (empty($u) || (string) $u['loginUsuario'] !== (string) $username) {
            return false;
        }
        // Só é usado na criação da conta: o usuário novo fica em português,
        // independente do idioma escolhido na tela de login. Depois ele pode
        // trocar no perfil (lang não está em CAMPOS_USP, não é travado nem
        // sobrescrito nos logins seguintes). Se o pacote pt_br não estiver
        // instalado, o create_user_record() usa o idioma padrão do site.
        return self::map_userinfo($u) + ['lang' => 'pt_br'];
    }

    /**
     * Converte o retorno do usuariousp nos campos do usuário do Moodle.
     *
     * @param array $u retorno do oauth
     * @return array
     */
    public static function map_userinfo(array $u): array {
        $nome = trim(preg_replace('/\s+/', ' ', $u['nomeUsuario'] ?? ''));
        $partes = explode(' ', $nome, 2);
        $email = $u['emailPrincipalUsuario'] ?? '';
        if (empty($email)) {
            $email = $u['emailUspUsuario'] ?? ($u['emailAlternativoUsuario'] ?? '');
        }

        // Cortados no tamanho das colunas da tabela user: um valor maior
        // faz o INSERT/UPDATE falhar com "Error writing to database".
        return [
            'firstname' => self::cortar($partes[0] ?: (string) $u['loginUsuario'], 100),
            'lastname' => self::cortar($partes[1] ?? '-', 100),
            'email' => self::cortar(core_text::strtolower(trim((string) $email)), 100),
            'idnumber' => self::cortar((string) $u['loginUsuario'], 255),
        ];
    }

    /**
     * Corta o texto no tamanho máximo da coluna.
     *
     * @param string $texto
     * @param int $max
     * @return string
     */
    protected static function cortar(string $texto, int $max): string {
        return trim(core_text::substr(trim($texto), 0, $max));
    }

    /**
     * Faz o login no Moodle com os dados vindos do oauth.
     *
     * Cria o usuário no primeiro acesso (a não ser que onlylocalusers esteja
     * ligado), atualiza nome, e-mail e número USP nos seguintes e dá administração do site
     * para os números USP da configuração "admins".
     *
     * @param array $oauthuser retorno do usuariousp
     * @return stdClass usuário logado
     */
    public function login_oauth_user(array $oauthuser): stdClass {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/lib.php');

        if (empty($oauthuser['loginUsuario'])) {
            throw new moodle_exception('errornologin', 'auth_senhaunica');
        }
        $username = (string) $oauthuser['loginUsuario'];
        self::set_oauth_user($oauthuser);

        $user = $DB->get_record('user', [
            'username' => $username,
            'mnethostid' => $CFG->mnet_localhost_id,
            'deleted' => 0,
        ]);

        if ($user && $user->auth !== 'senhaunica') {
            throw new moodle_exception('erroroutraauth', 'auth_senhaunica', '', $user->auth);
        }
        if ($user && $user->suspended) {
            throw new moodle_exception('errorsuspenso', 'auth_senhaunica');
        }

        if (!$user) {
            if (!empty($this->config->onlylocalusers)) {
                throw new moodle_exception('errornaocadastrado', 'auth_senhaunica', '', $username);
            }
            $user = create_user_record($username, '', 'senhaunica');
        } else {
            // Mantém nome, e-mail e número USP em dia com o sistema da USP.
            $info = self::map_userinfo($oauthuser);
            $mudou = false;
            foreach (self::CAMPOS_USP as $campo) {
                if ($info[$campo] !== '' && $user->$campo !== $info[$campo]) {
                    $user->$campo = $info[$campo];
                    $mudou = true;
                }
            }
            if ($mudou) {
                if (method_exists(\core\user::class, 'update_user')) {
                    \core\user::update_user($user, false, true); // Moodle 5.3+.
                } else {
                    user_update_user($user, false, true);
                }
            }
        }

        $this->sync_admin($user, $username);

        $user = get_complete_user_data('id', $user->id);
        complete_user_login($user, ['senhaunica' => $oauthuser]);
        return $user;
    }

    /**
     * Adiciona o usuário aos administradores do site se o número USP estiver
     * na configuração "admins". Não remove ninguém.
     *
     * @param stdClass $user
     * @param string $username número USP
     */
    protected function sync_admin(stdClass $user, string $username): void {
        global $CFG;
        $admins = array_filter(array_map('trim', explode(',', $this->config->admins ?? '')));
        if (!in_array($username, $admins, true)) {
            return;
        }
        $siteadmins = array_filter(explode(',', $CFG->siteadmins));
        if (!in_array($user->id, $siteadmins)) {
            $siteadmins[] = $user->id;
            set_config('siteadmins', implode(',', $siteadmins));
        }
    }
}
