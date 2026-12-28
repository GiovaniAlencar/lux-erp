-- Inventário 26/12/2026: sobras e faltas a preço de custo (produtos.valor_compra)
-- Rodar no banco do ERP (phpMyAdmin ou: docker exec -i erp_db mysql -u USUARIO -p erp < inventario_diferencas.sql)
-- Só consulta: não altera nada.

-- ======================= 1) DETALHE: falta e a mais, produto a produto =======================
SELECT
  i.tipo,
  i.codigo,
  i.descricao_contagem                                  AS descricao_na_contagem,
  COALESCE(p.nome, '*** CÓDIGO NÃO ENCONTRADO ***')     AS descricao_no_erp,
  i.qtd,
  ROUND(COALESCE(p.valor_compra, 0), 2)                 AS custo_unit,
  ROUND(i.qtd * COALESCE(p.valor_compra, 0), 2)         AS custo_total,
  CASE
    WHEN p.id IS NULL THEN 'conferir: código não existe'
    WHEN COALESCE(p.valor_compra, 0) = 0 THEN 'conferir: produto sem custo'
    WHEN (SELECT COUNT(*) FROM (
  SELECT 1 AS ordem, 'A MAIS' AS tipo, 750 AS codigo, 'AL LAYL' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 2 AS ordem, 'A MAIS' AS tipo, 847 AS codigo, 'SABAH GARDEN OF EDEN' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 3 AS ordem, 'A MAIS' AS tipo, 351 AS codigo, 'SABAH SUGAR' AS descricao_contagem, 11 AS qtd
  UNION ALL
  SELECT 4 AS ordem, 'A MAIS' AS tipo, 492 AS codigo, 'SABAH VALENTINE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 5 AS ordem, 'A MAIS' AS tipo, 188 AS codigo, 'WATANI INTENSE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 6 AS ordem, 'A MAIS' AS tipo, 813 AS codigo, 'jazzab elixir edp 100ml' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 7 AS ordem, 'A MAIS' AS tipo, 223 AS codigo, 'CLUB DE NUIT IMPERIALE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 8 AS ordem, 'A MAIS' AS tipo, 896 AS codigo, 'ODYSSEY LIMONI FRESH 200ML' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 9 AS ordem, 'A MAIS' AS tipo, 146 AS codigo, 'ODYSSEY MANDARIN SKY 100ML' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 10 AS ordem, 'A MAIS' AS tipo, 891 AS codigo, 'ODYSSEY MANDARIN SKY 200ML' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 11 AS ordem, 'A MAIS' AS tipo, 753 AS codigo, 'CLEOPATRA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 12 AS ordem, 'A MAIS' AS tipo, 535 AS codigo, 'SPECTRE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 13 AS ordem, 'A MAIS' AS tipo, 29 AS codigo, 'ISABELLE LA BELLE ANGEL' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 14 AS ordem, 'A MAIS' AS tipo, 451 AS codigo, 'AJWAD PINK TO PINK' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 15 AS ordem, 'A MAIS' AS tipo, 481 AS codigo, 'AL NASHAMA CAPRICE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 16 AS ordem, 'A MAIS' AS tipo, 43 AS codigo, 'AL NOBLE SAFEER' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 17 AS ordem, 'A MAIS' AS tipo, 3 AS codigo, 'ASAD' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 18 AS ordem, 'A MAIS' AS tipo, 295 AS codigo, 'FAKHAR PLATIN' AS descricao_contagem, 4 AS qtd
  UNION ALL
  SELECT 19 AS ordem, 'A MAIS' AS tipo, 10 AS codigo, 'MAYAR' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 20 AS ordem, 'A MAIS' AS tipo, 41 AS codigo, 'TERIAQ' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 21 AS ordem, 'A MAIS' AS tipo, 350 AS codigo, 'DARK DOOR SPORT' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 22 AS ordem, 'A MAIS' AS tipo, 835 AS codigo, 'DECADENT WONDER' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 23 AS ordem, 'A MAIS' AS tipo, 36 AS codigo, 'GLACIER POUR HOMME' AS descricao_contagem, 3 AS qtd
  UNION ALL
  SELECT 24 AS ordem, 'A MAIS' AS tipo, 349 AS codigo, 'LA VIVACITE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 25 AS ordem, 'A MAIS' AS tipo, 910 AS codigo, 'PHILOS OPUR NOIR' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 26 AS ordem, 'A MAIS' AS tipo, 708 AS codigo, 'ROSE SEDUCTION VIP' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 27 AS ordem, 'A MAIS' AS tipo, 374 AS codigo, 'hawas for her' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 28 AS ordem, 'A MAIS' AS tipo, 375 AS codigo, 'hawas for him' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 29 AS ordem, 'A MAIS' AS tipo, 373 AS codigo, 'hawas ice' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 30 AS ordem, 'A MAIS' AS tipo, 512 AS codigo, 'hawas tropical' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 31 AS ordem, 'A MAIS' AS tipo, 883 AS codigo, 'rayhaan aquatrica' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 32 AS ordem, 'A MAIS' AS tipo, 467 AS codigo, 'pretty in pink' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 33 AS ordem, 'A MAIS' AS tipo, 489 AS codigo, 'FERRARI RED' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 34 AS ordem, 'A MAIS' AS tipo, 615 AS codigo, 'JOOP HOMME' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 35 AS ordem, 'A MAIS' AS tipo, 549 AS codigo, '*065' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 36 AS ordem, 'A MAIS' AS tipo, 304 AS codigo, '*153' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 37 AS ordem, 'A MAIS' AS tipo, 323 AS codigo, '*202' AS descricao_contagem, 12 AS qtd
  UNION ALL
  SELECT 38 AS ordem, 'A MAIS' AS tipo, 656 AS codigo, '*256' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 39 AS ordem, 'A MAIS' AS tipo, 409 AS codigo, '*325' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 40 AS ordem, 'A MAIS' AS tipo, 397 AS codigo, '*365' AS descricao_contagem, 4 AS qtd
  UNION ALL
  SELECT 41 AS ordem, 'A MAIS' AS tipo, 1015 AS codigo, '*375' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 42 AS ordem, 'A MAIS' AS tipo, 1001 AS codigo, 'ISABELLE SPLASH DALAL' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 43 AS ordem, 'A MAIS' AS tipo, 585 AS codigo, 'ISABELLE SPLASH FAKHAR GOLD' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 44 AS ordem, 'A MAIS' AS tipo, 1060 AS codigo, 'SPLASY CICI BELA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 45 AS ordem, 'A MAIS' AS tipo, 932 AS codigo, 'GLOW BUBBLE SERUM' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 46 AS ordem, 'A MAIS' AS tipo, 912 AS codigo, 'JELLY CREAM 110ML' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 47 AS ordem, 'A MAIS' AS tipo, 920 AS codigo, 'PINK PEPETIDE SERUM 6PCS' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 48 AS ordem, 'A MAIS' AS tipo, 926 AS codigo, 'ZERO P PAD MILD' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 49 AS ordem, 'A MAIS' AS tipo, 980 AS codigo, 'RETINAL SHOT TIG' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 50 AS ordem, 'A MAIS' AS tipo, 525 AS codigo, 'LOTION AMBER ROMANCE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 51 AS ordem, 'A MAIS' AS tipo, 529 AS codigo, 'LOTION MINIGHT BLOO' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 52 AS ordem, 'A MAIS' AS tipo, 633 AS codigo, 'LOTION SHIMMER TEMPATION' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 53 AS ordem, 'A MAIS' AS tipo, 449 AS codigo, 'ASDAAF RANEEN EDP 80ML' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 54 AS ordem, 'FALTA' AS tipo, 774 AS codigo, 'SUPREMACY COLLECTORS EDITION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 55 AS ordem, 'FALTA' AS tipo, 973 AS codigo, 'SUPREMACY GOLD' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 56 AS ordem, 'FALTA' AS tipo, 79 AS codigo, 'SABAH AL WARD' AS descricao_contagem, 11 AS qtd
  UNION ALL
  SELECT 57 AS ordem, 'FALTA' AS tipo, 55 AS codigo, 'DELILAH' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 58 AS ordem, 'FALTA' AS tipo, 172 AS codigo, 'WATANI PURPLE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 59 AS ordem, 'FALTA' AS tipo, 786 AS codigo, 'ODYSSEY BAHAMAS' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 60 AS ordem, 'FALTA' AS tipo, 864 AS codigo, 'ODYSSEY MANDARIN SKY' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 61 AS ordem, 'FALTA' AS tipo, 900 AS codigo, 'ASDAAF REEM' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 62 AS ordem, 'FALTA' AS tipo, 604 AS codigo, 'BIDAYA AISHA ELLIUR' AS descricao_contagem, 3 AS qtd
  UNION ALL
  SELECT 63 AS ordem, 'FALTA' AS tipo, 881 AS codigo, 'BIDAYA GRIS' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 64 AS ordem, 'FALTA' AS tipo, 789 AS codigo, 'BIDAYA HABIBI PRINCE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 65 AS ordem, 'FALTA' AS tipo, 790 AS codigo, 'BIDAYA MAKTUB GOLD' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 66 AS ordem, 'FALTA' AS tipo, 606 AS codigo, 'BIDAYA MAKTUB LA VIE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 67 AS ordem, 'FALTA' AS tipo, 413 AS codigo, 'SPECTRE GHOST' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 68 AS ordem, 'FALTA' AS tipo, 355 AS codigo, 'VULCAN BLACK' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 69 AS ordem, 'FALTA' AS tipo, 727 AS codigo, 'ISABELLE LA BELLE ANGEL FANSTASMA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 70 AS ordem, 'FALTA' AS tipo, 116 AS codigo, 'ASAD BOURBON' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 71 AS ordem, 'FALTA' AS tipo, 242 AS codigo, 'BADEE HONOR GLORY' AS descricao_contagem, 5 AS qtd
  UNION ALL
  SELECT 72 AS ordem, 'FALTA' AS tipo, 38 AS codigo, 'FAKHAR PRETO' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 73 AS ordem, 'FALTA' AS tipo, 652 AS codigo, 'ANGHAM SECOND SONG' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 74 AS ordem, 'FALTA' AS tipo, 80 AS codigo, 'MAAHIR' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 75 AS ordem, 'FALTA' AS tipo, 863 AS codigo, 'MAAHIR HONOR' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 76 AS ordem, 'FALTA' AS tipo, 119 AS codigo, 'MAAHIR LEGACY' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 77 AS ordem, 'FALTA' AS tipo, 84 AS codigo, 'QAED AL FURSAN UNLIMITED' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 78 AS ordem, 'FALTA' AS tipo, 87 AS codigo, 'SAKEENA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 79 AS ordem, 'FALTA' AS tipo, 834 AS codigo, 'DECADENT DREAM' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 80 AS ordem, 'FALTA' AS tipo, 412 AS codigo, 'PINK ECLIPSE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 81 AS ordem, 'FALTA' AS tipo, 899 AS codigo, 'VOGUE PARTY' AS descricao_contagem, 3 AS qtd
  UNION ALL
  SELECT 82 AS ordem, 'FALTA' AS tipo, 359 AS codigo, 'YOUR TOUCH EXTRAIT' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 83 AS ordem, 'FALTA' AS tipo, 174 AS codigo, 'ATHENA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 84 AS ordem, 'FALTA' AS tipo, 714 AS codigo, 'marshmellow blush' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 85 AS ordem, 'FALTA' AS tipo, 333 AS codigo, 'hawas black' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 86 AS ordem, 'FALTA' AS tipo, 850 AS codigo, 'hawas fire' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 87 AS ordem, 'FALTA' AS tipo, 465 AS codigo, 'rayhaan nocturno' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 88 AS ordem, 'FALTA' AS tipo, 888 AS codigo, 'tropical vibes' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 89 AS ordem, 'FALTA' AS tipo, 879 AS codigo, 'cabotine rose' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 90 AS ordem, 'FALTA' AS tipo, 673 AS codigo, '212 sexy edt m QUEBRADO' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 91 AS ordem, 'FALTA' AS tipo, 565 AS codigo, 'JOOP FEMME' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 92 AS ordem, 'FALTA' AS tipo, 279 AS codigo, 'a004' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 93 AS ordem, 'FALTA' AS tipo, 321 AS codigo, '*007' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 94 AS ordem, 'FALTA' AS tipo, 73 AS codigo, '*100' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 95 AS ordem, 'FALTA' AS tipo, 937 AS codigo, '*225' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 96 AS ordem, 'FALTA' AS tipo, 502 AS codigo, '*247' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 97 AS ordem, 'FALTA' AS tipo, 659 AS codigo, '*356' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 98 AS ordem, 'FALTA' AS tipo, 1017 AS codigo, '*420' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 99 AS ordem, 'FALTA' AS tipo, 995 AS codigo, 'ISABELLE SPLASH DELILAH BLANC' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 100 AS ordem, 'FALTA' AS tipo, 584 AS codigo, 'ISABELLE SPLASH FAKHAR FEM' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 101 AS ordem, 'FALTA' AS tipo, 185 AS codigo, 'CREME GOOD GIRL' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 102 AS ordem, 'FALTA' AS tipo, 803 AS codigo, 'CREME SCANDALL' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 103 AS ordem, 'FALTA' AS tipo, 1046 AS codigo, 'COLONIA CICI BELA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 104 AS ordem, 'FALTA' AS tipo, 914 AS codigo, 'TRIPLE SERUM 55ML' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 105 AS ordem, 'FALTA' AS tipo, 925 AS codigo, 'ZERO P PAD 2.0' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 106 AS ordem, 'FALTA' AS tipo, 521 AS codigo, 'SPLASH AMBER ROMANCE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 107 AS ordem, 'FALTA' AS tipo, 523 AS codigo, 'SPLASH MINIGHT BLOOM' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 108 AS ordem, 'FALTA' AS tipo, 518 AS codigo, 'SPLASH PURE SEDUCTION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 109 AS ordem, 'FALTA' AS tipo, 960 AS codigo, 'SPLASH TEMPTATION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 110 AS ordem, 'FALTA' AS tipo, 627 AS codigo, 'SPLASH SHIMMER TEMPTATION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 111 AS ordem, 'FALTA' AS tipo, 723 AS codigo, 'KIT SPLASH + LOCAO PURE SEDUCTION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 112 AS ordem, 'FALTA' AS tipo, 1064 AS codigo, 'kiss you more' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 113 AS ordem, 'FALTA' AS tipo, 1057 AS codigo, 'hello hello muse' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 114 AS ordem, 'FALTA' AS tipo, 1036 AS codigo, 'locao hidratante kiss' AS descricao_contagem, 1 AS qtd
) d WHERE d.codigo = i.codigo) > 1 THEN 'conferir: código aparece mais de uma vez'
    ELSE ''
  END                                                   AS observacao
FROM (
  SELECT 1 AS ordem, 'A MAIS' AS tipo, 750 AS codigo, 'AL LAYL' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 2 AS ordem, 'A MAIS' AS tipo, 847 AS codigo, 'SABAH GARDEN OF EDEN' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 3 AS ordem, 'A MAIS' AS tipo, 351 AS codigo, 'SABAH SUGAR' AS descricao_contagem, 11 AS qtd
  UNION ALL
  SELECT 4 AS ordem, 'A MAIS' AS tipo, 492 AS codigo, 'SABAH VALENTINE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 5 AS ordem, 'A MAIS' AS tipo, 188 AS codigo, 'WATANI INTENSE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 6 AS ordem, 'A MAIS' AS tipo, 813 AS codigo, 'jazzab elixir edp 100ml' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 7 AS ordem, 'A MAIS' AS tipo, 223 AS codigo, 'CLUB DE NUIT IMPERIALE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 8 AS ordem, 'A MAIS' AS tipo, 896 AS codigo, 'ODYSSEY LIMONI FRESH 200ML' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 9 AS ordem, 'A MAIS' AS tipo, 146 AS codigo, 'ODYSSEY MANDARIN SKY 100ML' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 10 AS ordem, 'A MAIS' AS tipo, 891 AS codigo, 'ODYSSEY MANDARIN SKY 200ML' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 11 AS ordem, 'A MAIS' AS tipo, 753 AS codigo, 'CLEOPATRA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 12 AS ordem, 'A MAIS' AS tipo, 535 AS codigo, 'SPECTRE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 13 AS ordem, 'A MAIS' AS tipo, 29 AS codigo, 'ISABELLE LA BELLE ANGEL' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 14 AS ordem, 'A MAIS' AS tipo, 451 AS codigo, 'AJWAD PINK TO PINK' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 15 AS ordem, 'A MAIS' AS tipo, 481 AS codigo, 'AL NASHAMA CAPRICE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 16 AS ordem, 'A MAIS' AS tipo, 43 AS codigo, 'AL NOBLE SAFEER' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 17 AS ordem, 'A MAIS' AS tipo, 3 AS codigo, 'ASAD' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 18 AS ordem, 'A MAIS' AS tipo, 295 AS codigo, 'FAKHAR PLATIN' AS descricao_contagem, 4 AS qtd
  UNION ALL
  SELECT 19 AS ordem, 'A MAIS' AS tipo, 10 AS codigo, 'MAYAR' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 20 AS ordem, 'A MAIS' AS tipo, 41 AS codigo, 'TERIAQ' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 21 AS ordem, 'A MAIS' AS tipo, 350 AS codigo, 'DARK DOOR SPORT' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 22 AS ordem, 'A MAIS' AS tipo, 835 AS codigo, 'DECADENT WONDER' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 23 AS ordem, 'A MAIS' AS tipo, 36 AS codigo, 'GLACIER POUR HOMME' AS descricao_contagem, 3 AS qtd
  UNION ALL
  SELECT 24 AS ordem, 'A MAIS' AS tipo, 349 AS codigo, 'LA VIVACITE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 25 AS ordem, 'A MAIS' AS tipo, 910 AS codigo, 'PHILOS OPUR NOIR' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 26 AS ordem, 'A MAIS' AS tipo, 708 AS codigo, 'ROSE SEDUCTION VIP' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 27 AS ordem, 'A MAIS' AS tipo, 374 AS codigo, 'hawas for her' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 28 AS ordem, 'A MAIS' AS tipo, 375 AS codigo, 'hawas for him' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 29 AS ordem, 'A MAIS' AS tipo, 373 AS codigo, 'hawas ice' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 30 AS ordem, 'A MAIS' AS tipo, 512 AS codigo, 'hawas tropical' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 31 AS ordem, 'A MAIS' AS tipo, 883 AS codigo, 'rayhaan aquatrica' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 32 AS ordem, 'A MAIS' AS tipo, 467 AS codigo, 'pretty in pink' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 33 AS ordem, 'A MAIS' AS tipo, 489 AS codigo, 'FERRARI RED' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 34 AS ordem, 'A MAIS' AS tipo, 615 AS codigo, 'JOOP HOMME' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 35 AS ordem, 'A MAIS' AS tipo, 549 AS codigo, '*065' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 36 AS ordem, 'A MAIS' AS tipo, 304 AS codigo, '*153' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 37 AS ordem, 'A MAIS' AS tipo, 323 AS codigo, '*202' AS descricao_contagem, 12 AS qtd
  UNION ALL
  SELECT 38 AS ordem, 'A MAIS' AS tipo, 656 AS codigo, '*256' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 39 AS ordem, 'A MAIS' AS tipo, 409 AS codigo, '*325' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 40 AS ordem, 'A MAIS' AS tipo, 397 AS codigo, '*365' AS descricao_contagem, 4 AS qtd
  UNION ALL
  SELECT 41 AS ordem, 'A MAIS' AS tipo, 1015 AS codigo, '*375' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 42 AS ordem, 'A MAIS' AS tipo, 1001 AS codigo, 'ISABELLE SPLASH DALAL' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 43 AS ordem, 'A MAIS' AS tipo, 585 AS codigo, 'ISABELLE SPLASH FAKHAR GOLD' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 44 AS ordem, 'A MAIS' AS tipo, 1060 AS codigo, 'SPLASY CICI BELA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 45 AS ordem, 'A MAIS' AS tipo, 932 AS codigo, 'GLOW BUBBLE SERUM' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 46 AS ordem, 'A MAIS' AS tipo, 912 AS codigo, 'JELLY CREAM 110ML' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 47 AS ordem, 'A MAIS' AS tipo, 920 AS codigo, 'PINK PEPETIDE SERUM 6PCS' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 48 AS ordem, 'A MAIS' AS tipo, 926 AS codigo, 'ZERO P PAD MILD' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 49 AS ordem, 'A MAIS' AS tipo, 980 AS codigo, 'RETINAL SHOT TIG' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 50 AS ordem, 'A MAIS' AS tipo, 525 AS codigo, 'LOTION AMBER ROMANCE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 51 AS ordem, 'A MAIS' AS tipo, 529 AS codigo, 'LOTION MINIGHT BLOO' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 52 AS ordem, 'A MAIS' AS tipo, 633 AS codigo, 'LOTION SHIMMER TEMPATION' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 53 AS ordem, 'A MAIS' AS tipo, 449 AS codigo, 'ASDAAF RANEEN EDP 80ML' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 54 AS ordem, 'FALTA' AS tipo, 774 AS codigo, 'SUPREMACY COLLECTORS EDITION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 55 AS ordem, 'FALTA' AS tipo, 973 AS codigo, 'SUPREMACY GOLD' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 56 AS ordem, 'FALTA' AS tipo, 79 AS codigo, 'SABAH AL WARD' AS descricao_contagem, 11 AS qtd
  UNION ALL
  SELECT 57 AS ordem, 'FALTA' AS tipo, 55 AS codigo, 'DELILAH' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 58 AS ordem, 'FALTA' AS tipo, 172 AS codigo, 'WATANI PURPLE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 59 AS ordem, 'FALTA' AS tipo, 786 AS codigo, 'ODYSSEY BAHAMAS' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 60 AS ordem, 'FALTA' AS tipo, 864 AS codigo, 'ODYSSEY MANDARIN SKY' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 61 AS ordem, 'FALTA' AS tipo, 900 AS codigo, 'ASDAAF REEM' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 62 AS ordem, 'FALTA' AS tipo, 604 AS codigo, 'BIDAYA AISHA ELLIUR' AS descricao_contagem, 3 AS qtd
  UNION ALL
  SELECT 63 AS ordem, 'FALTA' AS tipo, 881 AS codigo, 'BIDAYA GRIS' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 64 AS ordem, 'FALTA' AS tipo, 789 AS codigo, 'BIDAYA HABIBI PRINCE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 65 AS ordem, 'FALTA' AS tipo, 790 AS codigo, 'BIDAYA MAKTUB GOLD' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 66 AS ordem, 'FALTA' AS tipo, 606 AS codigo, 'BIDAYA MAKTUB LA VIE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 67 AS ordem, 'FALTA' AS tipo, 413 AS codigo, 'SPECTRE GHOST' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 68 AS ordem, 'FALTA' AS tipo, 355 AS codigo, 'VULCAN BLACK' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 69 AS ordem, 'FALTA' AS tipo, 727 AS codigo, 'ISABELLE LA BELLE ANGEL FANSTASMA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 70 AS ordem, 'FALTA' AS tipo, 116 AS codigo, 'ASAD BOURBON' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 71 AS ordem, 'FALTA' AS tipo, 242 AS codigo, 'BADEE HONOR GLORY' AS descricao_contagem, 5 AS qtd
  UNION ALL
  SELECT 72 AS ordem, 'FALTA' AS tipo, 38 AS codigo, 'FAKHAR PRETO' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 73 AS ordem, 'FALTA' AS tipo, 652 AS codigo, 'ANGHAM SECOND SONG' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 74 AS ordem, 'FALTA' AS tipo, 80 AS codigo, 'MAAHIR' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 75 AS ordem, 'FALTA' AS tipo, 863 AS codigo, 'MAAHIR HONOR' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 76 AS ordem, 'FALTA' AS tipo, 119 AS codigo, 'MAAHIR LEGACY' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 77 AS ordem, 'FALTA' AS tipo, 84 AS codigo, 'QAED AL FURSAN UNLIMITED' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 78 AS ordem, 'FALTA' AS tipo, 87 AS codigo, 'SAKEENA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 79 AS ordem, 'FALTA' AS tipo, 834 AS codigo, 'DECADENT DREAM' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 80 AS ordem, 'FALTA' AS tipo, 412 AS codigo, 'PINK ECLIPSE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 81 AS ordem, 'FALTA' AS tipo, 899 AS codigo, 'VOGUE PARTY' AS descricao_contagem, 3 AS qtd
  UNION ALL
  SELECT 82 AS ordem, 'FALTA' AS tipo, 359 AS codigo, 'YOUR TOUCH EXTRAIT' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 83 AS ordem, 'FALTA' AS tipo, 174 AS codigo, 'ATHENA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 84 AS ordem, 'FALTA' AS tipo, 714 AS codigo, 'marshmellow blush' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 85 AS ordem, 'FALTA' AS tipo, 333 AS codigo, 'hawas black' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 86 AS ordem, 'FALTA' AS tipo, 850 AS codigo, 'hawas fire' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 87 AS ordem, 'FALTA' AS tipo, 465 AS codigo, 'rayhaan nocturno' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 88 AS ordem, 'FALTA' AS tipo, 888 AS codigo, 'tropical vibes' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 89 AS ordem, 'FALTA' AS tipo, 879 AS codigo, 'cabotine rose' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 90 AS ordem, 'FALTA' AS tipo, 673 AS codigo, '212 sexy edt m QUEBRADO' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 91 AS ordem, 'FALTA' AS tipo, 565 AS codigo, 'JOOP FEMME' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 92 AS ordem, 'FALTA' AS tipo, 279 AS codigo, 'a004' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 93 AS ordem, 'FALTA' AS tipo, 321 AS codigo, '*007' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 94 AS ordem, 'FALTA' AS tipo, 73 AS codigo, '*100' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 95 AS ordem, 'FALTA' AS tipo, 937 AS codigo, '*225' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 96 AS ordem, 'FALTA' AS tipo, 502 AS codigo, '*247' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 97 AS ordem, 'FALTA' AS tipo, 659 AS codigo, '*356' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 98 AS ordem, 'FALTA' AS tipo, 1017 AS codigo, '*420' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 99 AS ordem, 'FALTA' AS tipo, 995 AS codigo, 'ISABELLE SPLASH DELILAH BLANC' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 100 AS ordem, 'FALTA' AS tipo, 584 AS codigo, 'ISABELLE SPLASH FAKHAR FEM' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 101 AS ordem, 'FALTA' AS tipo, 185 AS codigo, 'CREME GOOD GIRL' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 102 AS ordem, 'FALTA' AS tipo, 803 AS codigo, 'CREME SCANDALL' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 103 AS ordem, 'FALTA' AS tipo, 1046 AS codigo, 'COLONIA CICI BELA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 104 AS ordem, 'FALTA' AS tipo, 914 AS codigo, 'TRIPLE SERUM 55ML' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 105 AS ordem, 'FALTA' AS tipo, 925 AS codigo, 'ZERO P PAD 2.0' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 106 AS ordem, 'FALTA' AS tipo, 521 AS codigo, 'SPLASH AMBER ROMANCE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 107 AS ordem, 'FALTA' AS tipo, 523 AS codigo, 'SPLASH MINIGHT BLOOM' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 108 AS ordem, 'FALTA' AS tipo, 518 AS codigo, 'SPLASH PURE SEDUCTION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 109 AS ordem, 'FALTA' AS tipo, 960 AS codigo, 'SPLASH TEMPTATION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 110 AS ordem, 'FALTA' AS tipo, 627 AS codigo, 'SPLASH SHIMMER TEMPTATION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 111 AS ordem, 'FALTA' AS tipo, 723 AS codigo, 'KIT SPLASH + LOCAO PURE SEDUCTION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 112 AS ordem, 'FALTA' AS tipo, 1064 AS codigo, 'kiss you more' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 113 AS ordem, 'FALTA' AS tipo, 1057 AS codigo, 'hello hello muse' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 114 AS ordem, 'FALTA' AS tipo, 1036 AS codigo, 'locao hidratante kiss' AS descricao_contagem, 1 AS qtd
) i
LEFT JOIN produtos p ON p.id = i.codigo
ORDER BY CASE WHEN i.tipo = 'FALTA' THEN 0 ELSE 1 END, i.ordem;

-- ======================= 2) RESUMO: total de faltas, total a mais e a diferença =======================
SELECT
  SUM(CASE WHEN i.tipo = 'FALTA'  THEN i.qtd ELSE 0 END)                                           AS faltas_unidades,
  ROUND(SUM(CASE WHEN i.tipo = 'FALTA'  THEN i.qtd * COALESCE(p.valor_compra, 0) ELSE 0 END), 2)  AS faltas_custo,
  SUM(CASE WHEN i.tipo = 'A MAIS' THEN i.qtd ELSE 0 END)                                           AS a_mais_unidades,
  ROUND(SUM(CASE WHEN i.tipo = 'A MAIS' THEN i.qtd * COALESCE(p.valor_compra, 0) ELSE 0 END), 2)  AS a_mais_custo,
  SUM(CASE WHEN i.tipo = 'A MAIS' THEN i.qtd ELSE -i.qtd END)                                      AS diferenca_unidades,
  ROUND(SUM(CASE WHEN i.tipo = 'A MAIS' THEN 1 ELSE -1 END * i.qtd * COALESCE(p.valor_compra, 0)), 2) AS diferenca_custo
FROM (
  SELECT 1 AS ordem, 'A MAIS' AS tipo, 750 AS codigo, 'AL LAYL' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 2 AS ordem, 'A MAIS' AS tipo, 847 AS codigo, 'SABAH GARDEN OF EDEN' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 3 AS ordem, 'A MAIS' AS tipo, 351 AS codigo, 'SABAH SUGAR' AS descricao_contagem, 11 AS qtd
  UNION ALL
  SELECT 4 AS ordem, 'A MAIS' AS tipo, 492 AS codigo, 'SABAH VALENTINE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 5 AS ordem, 'A MAIS' AS tipo, 188 AS codigo, 'WATANI INTENSE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 6 AS ordem, 'A MAIS' AS tipo, 813 AS codigo, 'jazzab elixir edp 100ml' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 7 AS ordem, 'A MAIS' AS tipo, 223 AS codigo, 'CLUB DE NUIT IMPERIALE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 8 AS ordem, 'A MAIS' AS tipo, 896 AS codigo, 'ODYSSEY LIMONI FRESH 200ML' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 9 AS ordem, 'A MAIS' AS tipo, 146 AS codigo, 'ODYSSEY MANDARIN SKY 100ML' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 10 AS ordem, 'A MAIS' AS tipo, 891 AS codigo, 'ODYSSEY MANDARIN SKY 200ML' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 11 AS ordem, 'A MAIS' AS tipo, 753 AS codigo, 'CLEOPATRA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 12 AS ordem, 'A MAIS' AS tipo, 535 AS codigo, 'SPECTRE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 13 AS ordem, 'A MAIS' AS tipo, 29 AS codigo, 'ISABELLE LA BELLE ANGEL' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 14 AS ordem, 'A MAIS' AS tipo, 451 AS codigo, 'AJWAD PINK TO PINK' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 15 AS ordem, 'A MAIS' AS tipo, 481 AS codigo, 'AL NASHAMA CAPRICE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 16 AS ordem, 'A MAIS' AS tipo, 43 AS codigo, 'AL NOBLE SAFEER' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 17 AS ordem, 'A MAIS' AS tipo, 3 AS codigo, 'ASAD' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 18 AS ordem, 'A MAIS' AS tipo, 295 AS codigo, 'FAKHAR PLATIN' AS descricao_contagem, 4 AS qtd
  UNION ALL
  SELECT 19 AS ordem, 'A MAIS' AS tipo, 10 AS codigo, 'MAYAR' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 20 AS ordem, 'A MAIS' AS tipo, 41 AS codigo, 'TERIAQ' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 21 AS ordem, 'A MAIS' AS tipo, 350 AS codigo, 'DARK DOOR SPORT' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 22 AS ordem, 'A MAIS' AS tipo, 835 AS codigo, 'DECADENT WONDER' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 23 AS ordem, 'A MAIS' AS tipo, 36 AS codigo, 'GLACIER POUR HOMME' AS descricao_contagem, 3 AS qtd
  UNION ALL
  SELECT 24 AS ordem, 'A MAIS' AS tipo, 349 AS codigo, 'LA VIVACITE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 25 AS ordem, 'A MAIS' AS tipo, 910 AS codigo, 'PHILOS OPUR NOIR' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 26 AS ordem, 'A MAIS' AS tipo, 708 AS codigo, 'ROSE SEDUCTION VIP' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 27 AS ordem, 'A MAIS' AS tipo, 374 AS codigo, 'hawas for her' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 28 AS ordem, 'A MAIS' AS tipo, 375 AS codigo, 'hawas for him' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 29 AS ordem, 'A MAIS' AS tipo, 373 AS codigo, 'hawas ice' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 30 AS ordem, 'A MAIS' AS tipo, 512 AS codigo, 'hawas tropical' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 31 AS ordem, 'A MAIS' AS tipo, 883 AS codigo, 'rayhaan aquatrica' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 32 AS ordem, 'A MAIS' AS tipo, 467 AS codigo, 'pretty in pink' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 33 AS ordem, 'A MAIS' AS tipo, 489 AS codigo, 'FERRARI RED' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 34 AS ordem, 'A MAIS' AS tipo, 615 AS codigo, 'JOOP HOMME' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 35 AS ordem, 'A MAIS' AS tipo, 549 AS codigo, '*065' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 36 AS ordem, 'A MAIS' AS tipo, 304 AS codigo, '*153' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 37 AS ordem, 'A MAIS' AS tipo, 323 AS codigo, '*202' AS descricao_contagem, 12 AS qtd
  UNION ALL
  SELECT 38 AS ordem, 'A MAIS' AS tipo, 656 AS codigo, '*256' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 39 AS ordem, 'A MAIS' AS tipo, 409 AS codigo, '*325' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 40 AS ordem, 'A MAIS' AS tipo, 397 AS codigo, '*365' AS descricao_contagem, 4 AS qtd
  UNION ALL
  SELECT 41 AS ordem, 'A MAIS' AS tipo, 1015 AS codigo, '*375' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 42 AS ordem, 'A MAIS' AS tipo, 1001 AS codigo, 'ISABELLE SPLASH DALAL' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 43 AS ordem, 'A MAIS' AS tipo, 585 AS codigo, 'ISABELLE SPLASH FAKHAR GOLD' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 44 AS ordem, 'A MAIS' AS tipo, 1060 AS codigo, 'SPLASY CICI BELA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 45 AS ordem, 'A MAIS' AS tipo, 932 AS codigo, 'GLOW BUBBLE SERUM' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 46 AS ordem, 'A MAIS' AS tipo, 912 AS codigo, 'JELLY CREAM 110ML' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 47 AS ordem, 'A MAIS' AS tipo, 920 AS codigo, 'PINK PEPETIDE SERUM 6PCS' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 48 AS ordem, 'A MAIS' AS tipo, 926 AS codigo, 'ZERO P PAD MILD' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 49 AS ordem, 'A MAIS' AS tipo, 980 AS codigo, 'RETINAL SHOT TIG' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 50 AS ordem, 'A MAIS' AS tipo, 525 AS codigo, 'LOTION AMBER ROMANCE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 51 AS ordem, 'A MAIS' AS tipo, 529 AS codigo, 'LOTION MINIGHT BLOO' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 52 AS ordem, 'A MAIS' AS tipo, 633 AS codigo, 'LOTION SHIMMER TEMPATION' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 53 AS ordem, 'A MAIS' AS tipo, 449 AS codigo, 'ASDAAF RANEEN EDP 80ML' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 54 AS ordem, 'FALTA' AS tipo, 774 AS codigo, 'SUPREMACY COLLECTORS EDITION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 55 AS ordem, 'FALTA' AS tipo, 973 AS codigo, 'SUPREMACY GOLD' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 56 AS ordem, 'FALTA' AS tipo, 79 AS codigo, 'SABAH AL WARD' AS descricao_contagem, 11 AS qtd
  UNION ALL
  SELECT 57 AS ordem, 'FALTA' AS tipo, 55 AS codigo, 'DELILAH' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 58 AS ordem, 'FALTA' AS tipo, 172 AS codigo, 'WATANI PURPLE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 59 AS ordem, 'FALTA' AS tipo, 786 AS codigo, 'ODYSSEY BAHAMAS' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 60 AS ordem, 'FALTA' AS tipo, 864 AS codigo, 'ODYSSEY MANDARIN SKY' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 61 AS ordem, 'FALTA' AS tipo, 900 AS codigo, 'ASDAAF REEM' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 62 AS ordem, 'FALTA' AS tipo, 604 AS codigo, 'BIDAYA AISHA ELLIUR' AS descricao_contagem, 3 AS qtd
  UNION ALL
  SELECT 63 AS ordem, 'FALTA' AS tipo, 881 AS codigo, 'BIDAYA GRIS' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 64 AS ordem, 'FALTA' AS tipo, 789 AS codigo, 'BIDAYA HABIBI PRINCE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 65 AS ordem, 'FALTA' AS tipo, 790 AS codigo, 'BIDAYA MAKTUB GOLD' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 66 AS ordem, 'FALTA' AS tipo, 606 AS codigo, 'BIDAYA MAKTUB LA VIE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 67 AS ordem, 'FALTA' AS tipo, 413 AS codigo, 'SPECTRE GHOST' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 68 AS ordem, 'FALTA' AS tipo, 355 AS codigo, 'VULCAN BLACK' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 69 AS ordem, 'FALTA' AS tipo, 727 AS codigo, 'ISABELLE LA BELLE ANGEL FANSTASMA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 70 AS ordem, 'FALTA' AS tipo, 116 AS codigo, 'ASAD BOURBON' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 71 AS ordem, 'FALTA' AS tipo, 242 AS codigo, 'BADEE HONOR GLORY' AS descricao_contagem, 5 AS qtd
  UNION ALL
  SELECT 72 AS ordem, 'FALTA' AS tipo, 38 AS codigo, 'FAKHAR PRETO' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 73 AS ordem, 'FALTA' AS tipo, 652 AS codigo, 'ANGHAM SECOND SONG' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 74 AS ordem, 'FALTA' AS tipo, 80 AS codigo, 'MAAHIR' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 75 AS ordem, 'FALTA' AS tipo, 863 AS codigo, 'MAAHIR HONOR' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 76 AS ordem, 'FALTA' AS tipo, 119 AS codigo, 'MAAHIR LEGACY' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 77 AS ordem, 'FALTA' AS tipo, 84 AS codigo, 'QAED AL FURSAN UNLIMITED' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 78 AS ordem, 'FALTA' AS tipo, 87 AS codigo, 'SAKEENA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 79 AS ordem, 'FALTA' AS tipo, 834 AS codigo, 'DECADENT DREAM' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 80 AS ordem, 'FALTA' AS tipo, 412 AS codigo, 'PINK ECLIPSE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 81 AS ordem, 'FALTA' AS tipo, 899 AS codigo, 'VOGUE PARTY' AS descricao_contagem, 3 AS qtd
  UNION ALL
  SELECT 82 AS ordem, 'FALTA' AS tipo, 359 AS codigo, 'YOUR TOUCH EXTRAIT' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 83 AS ordem, 'FALTA' AS tipo, 174 AS codigo, 'ATHENA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 84 AS ordem, 'FALTA' AS tipo, 714 AS codigo, 'marshmellow blush' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 85 AS ordem, 'FALTA' AS tipo, 333 AS codigo, 'hawas black' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 86 AS ordem, 'FALTA' AS tipo, 850 AS codigo, 'hawas fire' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 87 AS ordem, 'FALTA' AS tipo, 465 AS codigo, 'rayhaan nocturno' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 88 AS ordem, 'FALTA' AS tipo, 888 AS codigo, 'tropical vibes' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 89 AS ordem, 'FALTA' AS tipo, 879 AS codigo, 'cabotine rose' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 90 AS ordem, 'FALTA' AS tipo, 673 AS codigo, '212 sexy edt m QUEBRADO' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 91 AS ordem, 'FALTA' AS tipo, 565 AS codigo, 'JOOP FEMME' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 92 AS ordem, 'FALTA' AS tipo, 279 AS codigo, 'a004' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 93 AS ordem, 'FALTA' AS tipo, 321 AS codigo, '*007' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 94 AS ordem, 'FALTA' AS tipo, 73 AS codigo, '*100' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 95 AS ordem, 'FALTA' AS tipo, 937 AS codigo, '*225' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 96 AS ordem, 'FALTA' AS tipo, 502 AS codigo, '*247' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 97 AS ordem, 'FALTA' AS tipo, 659 AS codigo, '*356' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 98 AS ordem, 'FALTA' AS tipo, 1017 AS codigo, '*420' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 99 AS ordem, 'FALTA' AS tipo, 995 AS codigo, 'ISABELLE SPLASH DELILAH BLANC' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 100 AS ordem, 'FALTA' AS tipo, 584 AS codigo, 'ISABELLE SPLASH FAKHAR FEM' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 101 AS ordem, 'FALTA' AS tipo, 185 AS codigo, 'CREME GOOD GIRL' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 102 AS ordem, 'FALTA' AS tipo, 803 AS codigo, 'CREME SCANDALL' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 103 AS ordem, 'FALTA' AS tipo, 1046 AS codigo, 'COLONIA CICI BELA' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 104 AS ordem, 'FALTA' AS tipo, 914 AS codigo, 'TRIPLE SERUM 55ML' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 105 AS ordem, 'FALTA' AS tipo, 925 AS codigo, 'ZERO P PAD 2.0' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 106 AS ordem, 'FALTA' AS tipo, 521 AS codigo, 'SPLASH AMBER ROMANCE' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 107 AS ordem, 'FALTA' AS tipo, 523 AS codigo, 'SPLASH MINIGHT BLOOM' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 108 AS ordem, 'FALTA' AS tipo, 518 AS codigo, 'SPLASH PURE SEDUCTION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 109 AS ordem, 'FALTA' AS tipo, 960 AS codigo, 'SPLASH TEMPTATION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 110 AS ordem, 'FALTA' AS tipo, 627 AS codigo, 'SPLASH SHIMMER TEMPTATION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 111 AS ordem, 'FALTA' AS tipo, 723 AS codigo, 'KIT SPLASH + LOCAO PURE SEDUCTION' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 112 AS ordem, 'FALTA' AS tipo, 1064 AS codigo, 'kiss you more' AS descricao_contagem, 1 AS qtd
  UNION ALL
  SELECT 113 AS ordem, 'FALTA' AS tipo, 1057 AS codigo, 'hello hello muse' AS descricao_contagem, 2 AS qtd
  UNION ALL
  SELECT 114 AS ordem, 'FALTA' AS tipo, 1036 AS codigo, 'locao hidratante kiss' AS descricao_contagem, 1 AS qtd
) i
LEFT JOIN produtos p ON p.id = i.codigo;
-- diferenca_custo negativa = perdeu (faltou mais do que sobrou); positiva = sobrou mais do que faltou.
