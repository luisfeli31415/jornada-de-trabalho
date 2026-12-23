# Jornada de trabalho

Aplicação web gratuita para acompanhamento de horários, escalas e fechamento mensal de pequenas empresas. Desenvolvida por Luis Felipi, com apoio de Codex, Claude e Gemini (Antigravity).

**Versão hospedada:** https://grupoaegix.com/controle-de-ponto

## Recursos

- Cadastro de empresas e colaboradores; código da empresa e PIN individual.
- Registro de entrada, intervalo e saída, com histórico de correções.
- Escalas, folgas, feriados, pendências e fechamento mensal versionado.
- Calculadora de horas extras, relatórios mensais em CSV e PDF e estimativas opcionais de valores.
- Interface responsiva para gestores e colaboradores.

Não é um registrador de ponto oficial homologado nem substitui a folha de pagamento, holerite ou obrigações trabalhistas. Estimativas são para conferência.

## Stack

PHP 8.5, MySQL 8.4, HTML, CSS e JavaScript, sem dependências Composer ou Node para executar. Extensões PHP: PDO, pdo_mysql, mbstring, iconv, openssl. SQLite (pdo_sqlite) pode ser usado em desenvolvimento.

## Instalação local

1. Crie um banco MySQL vazio chamado `jornada` e uma conta dedicada com acesso somente a esse banco. Não use a conta root no aplicativo.
2. Copie `config.example.php` para `config.php`. Preencha as credenciais locais (ou use as variáveis JORNADA_DB_DSN, JORNADA_DB_USER e JORNADA_DB_PASSWORD).
3. A partir da raiz do projeto:

```sh
export AEGIX_JORNADA_CONFIG_FILE="$PWD/config.php"
php bin/migrate.php
php -S 127.0.0.1:8080 -t public router.php
```

Abra http://127.0.0.1:8080/ e cadastre uma empresa de teste. Para administração global, opcionalmente execute em outro terminal:

```sh
export AEGIX_JORNADA_CONFIG_FILE="$PWD/config.php"
read -rs -p 'Senha master: ' MASTER_PASSWORD; echo
printf '%s\n' "$MASTER_PASSWORD" | php bin/bootstrap-master.php meuadmin
unset MASTER_PASSWORD
```

Escolha uma senha forte (12–72 bytes, maiúscula, minúscula, número e símbolo). A conta exige troca no primeiro acesso. Não há credenciais padrão. O acesso master é `/app/?acesso=master`.

## Implantação própria

A raiz pública do servidor deve ser exclusivamente `public/`. Mantenha configurações e logs fora dela, com permissões restritas. Para HTTPS ajuste `secure=true`, `ambiente=producao`, URL pública, canonical e base_path; revise o cadastro aberto, limites, backup e privacidade. O servidor embutido PHP é apenas para desenvolvimento. O envio de feedback ao painel e qualquer integração externa estão desabilitados por padrão. A instalação não inclui dados, credenciais ou serviços internos da versão hospedada. A recuperação automática por WhatsApp não está implementada.

## Licença

Código e documentação distribuídos sob [MIT](LICENSE). A licença não concede direitos sobre as marcas, logotipos ou identidade visual do Grupo Aegix; os elementos identificados em [BRAND.md](BRAND.md) são reservados. Uma instalação independente não representa o serviço oficial do Grupo Aegix.
