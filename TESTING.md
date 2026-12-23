# Validação técnica da edição comunitária

Rodada de preparação de 23/12/2026: PHP 8.5, MySQL 8.4.13, banco e contas descartáveis, servidor HTTP local.

- Migração limpa e segunda execução idempotente; bootstrap master com login escolhido.
- Cadastro livre de duas empresas, colaborador, login com PIN temporário e troca do PIN.
- Quatro registros na jornada, ajuste com justificativa e fechamento mensal versionado.
- PDF (assinatura do arquivo conferida) e CSV gerados.
- Tentativa de exportar relatório de outra empresa recusada.
- Calculadora: 30 min a R$ 15/h com 50% = R$ 11,25.
- Feedback desabilitado por padrão: formulário ausente e POST direto recusado.
- Rotas de arquivos internos retornam 404 no servidor local com router.php.
- Teste realizado com dados fictícios; não é homologação fiscal/trabalhista nem auditoria abrangente de segurança.

Ao alterar o sistema, repita esses cenários em uma base vazia e faça testes de acessibilidade e responsividade em dispositivos reais.
