-- Fechamento do mês: permite tirar um lançamento AVULSO do extrato (saída sem conta a pagar) das despesas,
-- sem mudar a categoria nem o valor. Ex.: DIFAL pago direto no extrato que já está no custo dos produtos.
-- (Para contas a pagar não precisa: elas já têm o "Entra como despesa?".)
ALTER TABLE fin_movimentos ADD COLUMN fora_despesa TINYINT(1) NOT NULL DEFAULT 0;
