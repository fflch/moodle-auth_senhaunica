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

namespace auth_senhaunica;

use moodle_exception;

/**
 * Cliente OAuth 1.0a (HMAC-SHA1) para o servidor da Senha Única USP.
 *
 * Reproduz as chamadas de uspdev/senhaunica (league/oauth1-client + ServerUSP):
 * request_token, authorize (com callback_id), access_token (verifier na URL e
 * no corpo) e usuariousp (POST).
 *
 * @package    auth_senhaunica
 * @copyright  2026 FFLCH STI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class oauth_client {

    /**
     * Construtor.
     *
     * @param string $baseurl ex.: https://uspdigital.usp.br/wsusuario/oauth
     * @param string $key consumer key (SENHAUNICA_KEY)
     * @param string $secret consumer secret (SENHAUNICA_SECRET)
     * @param string $callbackid id do callback cadastrado na USP (SENHAUNICA_CALLBACK_ID)
     */
    public function __construct(
        protected string $baseurl,
        protected string $key,
        protected string $secret,
        protected string $callbackid
    ) {
        $this->baseurl = rtrim($baseurl, '/');
    }

    /**
     * Passo 1: credenciais temporárias.
     *
     * @return array [oauth_token, oauth_token_secret]
     */
    public function request_token(): array {
        // Como o league/oauth1-client: oauth_callback vai vazio (o callback é o do callback_id).
        $body = $this->post($this->baseurl . '/request_token', ['oauth_callback' => ''], [], '');
        parse_str($body, $data);
        if (empty($data['oauth_token']) || !isset($data['oauth_token_secret'])) {
            throw new moodle_exception('erroroauth', 'auth_senhaunica', '', 'request_token: ' . s(substr($body, 0, 200)));
        }
        return [$data['oauth_token'], $data['oauth_token_secret']];
    }

    /**
     * Passo 2: URL da tela de login da USP.
     *
     * @param string $token credencial temporária
     * @return string
     */
    public function authorize_url(string $token): string {
        return $this->baseurl . '/authorize?' . http_build_query([
            'oauth_token' => $token,
            'callback_id' => $this->callbackid,
        ]);
    }

    /**
     * Passo 3: troca o verifier pelas credenciais de acesso.
     *
     * @param string $token credencial temporária
     * @param string $tokensecret segredo da credencial temporária
     * @param string $verifier oauth_verifier recebido no callback
     * @return array [oauth_token, oauth_token_secret]
     */
    public function access_token(string $token, string $tokensecret, string $verifier): array {
        $url = $this->baseurl . '/access_token?oauth_verifier=' . rawurlencode($verifier);
        $body = $this->post($url, ['oauth_token' => $token], ['oauth_verifier' => $verifier, 'oauth_token' => $token],
            $tokensecret);
        parse_str($body, $data);
        if (empty($data['oauth_token']) || !isset($data['oauth_token_secret'])) {
            throw new moodle_exception('erroroauth', 'auth_senhaunica', '', 'access_token: ' . s(substr($body, 0, 200)));
        }
        return [$data['oauth_token'], $data['oauth_token_secret']];
    }

    /**
     * Passo 4: dados do usuário (loginUsuario, nomeUsuario, vinculo...).
     *
     * @param string $token credencial de acesso
     * @param string $tokensecret segredo da credencial de acesso
     * @return array
     */
    public function user_details(string $token, string $tokensecret): array {
        $body = $this->post($this->baseurl . '/usuariousp', ['oauth_token' => $token], [], $tokensecret);
        $data = json_decode($body, true);
        if (!is_array($data) || empty($data['loginUsuario'])) {
            throw new moodle_exception('erroroauth', 'auth_senhaunica', '', 'usuariousp: ' . s(substr($body, 0, 200)));
        }
        return $data;
    }

    /**
     * POST assinado: parâmetros oauth no cabeçalho Authorization.
     *
     * @param string $url
     * @param array $oauthextra parâmetros oauth além dos básicos (oauth_token, oauth_callback)
     * @param array $body corpo (form-urlencoded), também entra na assinatura
     * @param string $tokensecret segredo do token ('' no request_token)
     * @return string corpo da resposta
     */
    protected function post(string $url, array $oauthextra, array $body, string $tokensecret): string {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $oauth = array_merge([
            'oauth_consumer_key' => $this->key,
            'oauth_nonce' => bin2hex(random_bytes(16)),
            'oauth_signature_method' => 'HMAC-SHA1',
            'oauth_timestamp' => (string) time(),
            'oauth_version' => '1.0',
        ], $oauthextra);
        $oauth['oauth_signature'] = $this->sign('POST', $url, array_merge($oauth, $body), $tokensecret);

        $header = [];
        foreach ($oauth as $k => $v) {
            $header[] = rawurlencode($k) . '="' . rawurlencode($v) . '"';
        }

        // O servidor é o configurado pelo administrador (pode ser interno, ex.: o
        // faker na rede do docker): ignora a lista de hosts bloqueados do Moodle.
        $curl = new \curl(['ignoresecurity' => true]);
        $curl->setHeader('Authorization: OAuth ' . implode(', ', $header));
        $curl->setHeader('Accept: application/json, application/x-www-form-urlencoded, */*');
        $response = $curl->post($url, $body ? http_build_query($body, '', '&', PHP_QUERY_RFC3986) : '', [
            'CURLOPT_TIMEOUT' => 20,
            'CURLOPT_CONNECTTIMEOUT' => 10,
        ]);
        $info = $curl->get_info();
        $status = (int) ($info['http_code'] ?? 0);
        if ($curl->get_errno() || $status < 200 || $status >= 300) {
            $erro = $curl->get_errno() ? $curl->error : "HTTP $status " . substr((string) $response, 0, 200);
            throw new moodle_exception('erroroauth', 'auth_senhaunica', '', s($url . ': ' . $erro));
        }
        return (string) $response;
    }

    /**
     * Assinatura HMAC-SHA1 (RFC 5849), com os parâmetros da query da URL.
     *
     * @param string $method
     * @param string $url
     * @param array $params parâmetros oauth + corpo
     * @param string $tokensecret
     * @return string
     */
    protected function sign(string $method, string $url, array $params, string $tokensecret): string {
        $parts = parse_url($url);
        $query = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }
        // Como o league/oauth1-client: chaves repetidas (query e corpo) entram uma vez só.
        $params = array_merge($query, $params);
        ksort($params);
        $pares = [];
        foreach ($params as $k => $v) {
            $pares[] = rawurlencode($k) . '=' . rawurlencode((string) $v);
        }
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $baseuri = strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . $port . ($parts['path'] ?? '');
        $basestring = strtoupper($method) . '&' . rawurlencode($baseuri) . '&' . rawurlencode(implode('&', $pares));
        $chave = rawurlencode($this->secret) . '&' . rawurlencode($tokensecret);
        return base64_encode(hash_hmac('sha1', $basestring, $chave, true));
    }
}
