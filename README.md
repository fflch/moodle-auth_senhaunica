# moodle-auth_senhaunica

Plugin de autenticação do Moodle pela **Senha Única USP** (OAuth 1.0a), no mesmo
protocolo de [uspdev/senhaunica](https://github.com/uspdev/senhaunica) e
[uspdev/senhaunica-socialite](https://github.com/uspdev/senhaunica-socialite).

- Coloca o botão **Entrar com a Senha Única USP** na tela de login (lista de provedores
  de identidade do Moodle: funciona com qualquer tema que use o `core/loginform`).
- No primeiro acesso cria a conta com o número USP como `username` (auth `senhaunica`);
  a cada login atualiza nome, e-mail e ID number com o que vem da Senha Única.
- Nome, sobrenome, e-mail e ID number ficam travados no perfil (`user/edit.php`):
  o usuário não consegue alterá-los.
- Não há senha local: o login por usuário/senha do formulário é recusado para essas contas.

Requer Moodle 5.0+. Sem dependências externas (o OAuth 1.0a é feito pelo próprio plugin,
com o curl do Moodle).

## Instalação

    composer require fflch/moodle-auth_senhaunica

O pacote é do tipo `moodle-auth` e vai para `auth/senhaunica` (com `moodle/composer-installer`).
Sem composer: copie a pasta para `auth/senhaunica`.

Depois rode o upgrade e habilite em *Administração do site > Plugins > Autenticação >
Gerenciar autenticação*.

## Configuração

*Administração do site > Plugins > Autenticação > Senha Única USP*

| Campo                         | Equivalente no senhaunica-socialite | Exemplo                                   |
|-------------------------------|-------------------------------------|-------------------------------------------|
| Chave                         | `SENHAUNICA_KEY`                    | `fflch_sti`                               |
| Segredo                       | `SENHAUNICA_SECRET`                 |                                           |
| ID do callback                | `SENHAUNICA_CALLBACK_ID`            | `85`                                      |
| URL do oauth de dev           | `SENHAUNICA_DEV`                    | vazio = produção (`https://uspdigital.usp.br/wsusuario/oauth`) |
| Administradores (números USP) | `SENHAUNICA_ADMINS`                 | `11111,22222`                             |
| Somente usuários cadastrados  | `onlyLocalUsers`                    | desligado: cria a conta no primeiro login |

### Página de retorno (callback)

Na USP você cadastra a **URL de retorno** e recebe em troca um **ID de callback** (ex.: `85`).
Esse ID vai no campo *ID do callback*; depois do login na USP o usuário volta para a URL
cadastrada com esse ID. A URL a cadastrar é sempre o `login.php` do plugin (ela também
aparece na página de configuração):

    https://<seu-moodle>/auth/senhaunica/login.php

Exemplos:

| `wwwroot` do Moodle          | URL de retorno a cadastrar                              |
|------------------------------|---------------------------------------------------------|
| `https://moodle.fflch.usp.br` | `https://moodle.fflch.usp.br/auth/senhaunica/login.php` |
| `http://localhost:8000`      | `http://localhost:8000/auth/senhaunica/login.php`       |

Não existe `callback.php` nem `/callback` na raiz: o mesmo `login.php` inicia o login
(sem `oauth_verifier`) e recebe o retorno (com `oauth_token` e `oauth_verifier`).

Também dá para fixar a configuração no `config.php`:

```php
$CFG->forced_plugin_settings['auth_senhaunica'] = [
    'key' => 'fflch_sti',
    'secret' => '...',
    'callbackid' => '85',
    'devurl' => '',
    'admins' => '11111,22222',
];
```

## Desenvolvimento com o senhaunica-faker

No `docker-compose.yml` do Moodle:

```yaml
  # No /etc/hosts do seu computador colocar a linha `127.0.0.1 auth.local`
  senhaunica-faker:
    image: uspdev/senhaunica-faker
    ports:
      - "3141:3141"
    environment:
      - APP_URL=http://auth.local:3141
    networks:
      moodle-network:
        aliases:
          - auth.local
```

E na configuração do plugin: **URL do oauth de dev** = `http://auth.local:3141/wsusuario/oauth`
(chave, segredo e callback podem ser quaisquer valores). O mesmo endereço serve para o
navegador (via `/etc/hosts`) e para o Moodle (alias na rede do docker).

O faker não usa o callback cadastrado: ele sugere `referer + "callback"`. Por isso o botão
aponta para `auth/senhaunica/login.php/` e, com URL de dev configurada, o redirecionamento
para o faker passa por uma página com `Referrer-Policy: unsafe-url`; o callback sugerido
vira `login.php/callback?...`, tratado pelo próprio `login.php`.

Se após o login no faker aparecer **404 em `http://<moodle>/callback?oauth_token=...`**, o
faker recebeu só a origem como referer (`http://<moodle>/` + `callback`). Isso acontece
quando a **URL do oauth de dev** está vazia (o plugin então redireciona direto, sem a página
com `Referrer-Policy: unsafe-url`). Preencha a URL de dev e comece o login de novo pelo
botão **Entrar com a Senha Única USP**. Com o servidor real da USP isso não ocorre: lá vale a
URL cadastrada para o ID do callback.

## Dados recebidos

O retorno de `usuariousp` (loginUsuario, nomeUsuario, emailPrincipalUsuario, vinculo...)
é mapeado assim:

| Moodle       | Senha Única                                                   |
|--------------|---------------------------------------------------------------|
| `username`   | `loginUsuario` (número USP)                                   |
| `idnumber`   | `loginUsuario`                                                |
| `firstname`  | primeiro nome de `nomeUsuario`                                |
| `lastname`   | restante de `nomeUsuario`                                     |
| `email`      | `emailPrincipalUsuario` (ou `emailUspUsuario`/`emailAlternativoUsuario`) |

Telefone, instituição e departamento não são mapeados. Os campos acima (menos `username`)
ficam travados no perfil do usuário e são atualizados a cada login. Administradores ainda
podem editá-los em `user/editadvanced.php` (comportamento do Moodle), mas o valor volta ao
da Senha Única no próximo login.

O retorno completo fica disponível no evento de login (`extrauserinfo['senhaunica']`).

## Licença

GPL-3.0-or-later.
