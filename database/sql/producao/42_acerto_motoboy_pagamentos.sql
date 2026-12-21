-- Acerto do motoboy: pagamento em partes (PIX + dinheiro), desconto (perfume que o motoboy levou, sem precisar de venda)
-- e saldo a abater no próximo acerto (pagou a mais / desconto maior que o acerto). Requer 39.
--
-- O saldo dos motoboys fica numa conta financeira própria, "Saldo dos motoboys (acertos)" (criada sozinha, inativa):
--   pagou a mais  → transferência da conta usada para ela; usar o saldo → sai dela para quitar o acerto;
--   desconto      → entra nela o valor do que o motoboy levou e sai para quitar o acerto.
-- Assim o saldo dessa conta é sempre o total que os motoboys têm a abater, e nada disso vira despesa em dobro.

CREATE TABLE IF NOT EXISTS `entregador_acerto_pagamentos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` int unsigned NOT NULL,
  `acerto_id` int unsigned NOT NULL,
  `tipo` varchar(10) NOT NULL,                   -- conta | saldo | desconto
  `fin_conta_id` int unsigned NULL,               -- conta de onde saiu (tipo conta)
  `forma` varchar(30) NULL,                       -- PIX | Dinheiro | Transferência
  `valor` decimal(12,2) NOT NULL,
  `excedente` decimal(12,2) NOT NULL DEFAULT 0,   -- parte que passou do acerto e virou saldo do motoboy
  `descricao` varchar(255) NULL,                  -- desconto: o que o motoboy levou
  `produto_id` int unsigned NULL,                 -- desconto: produto que saiu do estoque (opcional)
  `quantidade` decimal(10,2) NULL,
  `data` date NOT NULL,
  `movimentos` text NULL,                         -- ids dos lançamentos do extrato (para desfazer)
  `usuario_id` int unsigned NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_eap_acerto` (`acerto_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- saldo do motoboy a abater nos próximos acertos: crédito (pagou a mais / desconto maior) e débito (usou o saldo)
CREATE TABLE IF NOT EXISTS `entregador_saldo_movimentos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `empresa_id` int unsigned NOT NULL,
  `entregador_id` int unsigned NOT NULL,
  `acerto_id` int unsigned NULL,
  `pagamento_id` int unsigned NULL,               -- linha de pagamento que gerou/usou (desfazer o pagamento desfaz)
  `tipo` varchar(10) NOT NULL,                    -- credito | debito
  `valor` decimal(12,2) NOT NULL,
  `descricao` varchar(255) NULL,
  `usuario_id` int unsigned NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_esm_motoboy` (`empresa_id`, `entregador_id`),
  KEY `idx_esm_pagamento` (`pagamento_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
