-- =====================================================================
-- HÉROS PET - Banco de dados final (MySQL 8.x)
-- Cria o banco heros_pet, as 10 tabelas e os 19 produtos da loja.
-- Pode ser executado mais de uma vez: não apaga nada (usa IF NOT EXISTS
-- e INSERT IGNORE). Não tem clientes nem pedidos: eles nascem pelo site.
-- Como usar: MySQL Workbench > File > Open SQL Script > raio (Execute).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS heros_pet
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE heros_pet;

-- ---------------------------------------------------------------------
-- CLIENTE: quem compra. Entra com e-mail OU CPF/CNPJ (por isso email pode ser vazio)
-- senha guarda o HASH criado pelo PHP, nunca a senha digitada.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cliente (
  id_cliente    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome          VARCHAR(120) NOT NULL,
  email         VARCHAR(150) NULL,
  cpf_cnpj      VARCHAR(18)  NULL,
  senha         VARCHAR(255) NOT NULL,
  telefone      VARCHAR(20)  NULL,
  perfil        ENUM('cliente','administrador') NOT NULL DEFAULT 'cliente',
  assinante     BOOLEAN NOT NULL DEFAULT FALSE,
  data_cadastro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_cliente),
  UNIQUE KEY uq_cliente_email (email),
  UNIQUE KEY uq_cliente_cpf_cnpj (cpf_cnpj)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- ENDERECO: endereço de entrega do cliente
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS endereco (
  id_endereco  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_cliente   INT UNSIGNED NOT NULL,
  apelido      VARCHAR(40) NULL,
  cep          VARCHAR(9)  NOT NULL,
  logradouro   VARCHAR(150) NOT NULL,
  numero       VARCHAR(10) NOT NULL,
  complemento  VARCHAR(80) NULL,
  bairro       VARCHAR(80) NOT NULL,
  cidade       VARCHAR(80) NOT NULL,
  uf           CHAR(2) NOT NULL,
  principal    BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (id_endereco),
  KEY idx_endereco_cliente (id_cliente),
  CONSTRAINT fk_endereco_cliente FOREIGN KEY (id_cliente)
    REFERENCES cliente (id_cliente)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- CATEGORIA: tipo do produto (Rações, Brinquedos...)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categoria (
  id_categoria INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome         VARCHAR(50) NOT NULL,
  PRIMARY KEY (id_categoria),
  UNIQUE KEY uq_categoria_nome (nome)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- PRODUTO: slug é o nome do arquivo da imagem e o "id" usado pelo site
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS produto (
  id_produto       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo           VARCHAR(20)  NULL,
  slug             VARCHAR(60)  NULL,
  nome             VARCHAR(150) NOT NULL,
  descricao        TEXT NULL,
  preco            DECIMAL(10,2) NOT NULL,
  preco_assinante  DECIMAL(10,2) NULL,
  estoque          INT NOT NULL DEFAULT 0,
  id_categoria     INT UNSIGNED NOT NULL,
  imagem_url       VARCHAR(255) NULL,
  PRIMARY KEY (id_produto),
  UNIQUE KEY uq_produto_codigo (codigo),
  UNIQUE KEY uq_produto_slug (slug),
  KEY idx_produto_categoria (id_categoria),
  KEY idx_produto_nome (nome),
  CONSTRAINT fk_produto_categoria FOREIGN KEY (id_categoria)
    REFERENCES categoria (id_categoria)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_produto_preco   CHECK (preco >= 0),
  CONSTRAINT ck_produto_estoque CHECK (estoque >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- PEDIDO: o carrinho é o pedido com status 'carrinho'; ao confirmar vira 'pago'
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pedido (
  id_pedido              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_cliente             INT UNSIGNED NOT NULL,
  id_endereco            INT UNSIGNED NULL,
  data_pedido            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status                 ENUM('carrinho','aguardando_pagamento','pago','separando_pedido',
                              'enviado_correio','em_entrega','entregue','cancelado')
                         NOT NULL DEFAULT 'carrinho',
  forma_pagamento        ENUM('pix','boleto','debito','credito') NULL,
  valor_frete            DECIMAL(10,2) NOT NULL DEFAULT 0,
  valor_total            DECIMAL(10,2) NOT NULL DEFAULT 0,
  data_entrega_prevista  DATE NULL,
  -- garante no máximo 1 carrinho aberto por cliente
  carrinho_aberto        INT UNSIGNED GENERATED ALWAYS AS
                         (CASE WHEN status = 'carrinho' THEN id_cliente ELSE NULL END) STORED,
  PRIMARY KEY (id_pedido),
  UNIQUE KEY uq_um_carrinho_por_cliente (carrinho_aberto),
  KEY idx_pedido_cliente (id_cliente),
  CONSTRAINT fk_pedido_cliente FOREIGN KEY (id_cliente)
    REFERENCES cliente (id_cliente)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_pedido_endereco FOREIGN KEY (id_endereco)
    REFERENCES endereco (id_endereco)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- ITEM_PEDIDO: produtos de cada pedido (liga pedido e produto)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS item_pedido (
  id_item         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pedido       INT UNSIGNED NOT NULL,
  id_produto      INT UNSIGNED NOT NULL,
  quantidade      INT NOT NULL,
  preco_unitario  DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id_item),
  UNIQUE KEY uq_item_pedido_produto (id_pedido, id_produto),
  KEY idx_item_produto (id_produto),
  CONSTRAINT fk_item_pedido FOREIGN KEY (id_pedido)
    REFERENCES pedido (id_pedido)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_item_produto FOREIGN KEY (id_produto)
    REFERENCES produto (id_produto)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_item_quantidade CHECK (quantidade > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- FAVORITO: produtos favoritados por cada cliente
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS favorito (
  id_cliente      INT UNSIGNED NOT NULL,
  id_produto      INT UNSIGNED NOT NULL,
  data_favoritado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_cliente, id_produto),
  CONSTRAINT fk_fav_cliente FOREIGN KEY (id_cliente)
    REFERENCES cliente (id_cliente)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_fav_produto FOREIGN KEY (id_produto)
    REFERENCES produto (id_produto)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- PARTE VETERINÁRIA: animal, veterinario e agendamento
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS animal (
  id_animal       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_cliente      INT UNSIGNED NOT NULL,
  nome            VARCHAR(80) NOT NULL,
  especie         VARCHAR(40) NOT NULL,
  raca            VARCHAR(60) NULL,
  sexo            ENUM('macho','femea') NULL,
  data_nascimento DATE NULL,
  castrado        BOOLEAN NULL,
  PRIMARY KEY (id_animal),
  KEY idx_animal_cliente (id_cliente),
  CONSTRAINT fk_animal_cliente FOREIGN KEY (id_cliente)
    REFERENCES cliente (id_cliente)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS veterinario (
  id_veterinario INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome           VARCHAR(120) NOT NULL,
  telefone       VARCHAR(20) NULL,
  especialidade  VARCHAR(80) NULL,
  email          VARCHAR(150) NULL,
  senha          VARCHAR(255) NULL,
  crmv           VARCHAR(20) NULL,
  uf_crmv        CHAR(2) NULL,
  PRIMARY KEY (id_veterinario),
  UNIQUE KEY uq_vet_email (email),
  UNIQUE KEY uq_vet_crmv (crmv, uf_crmv)
) ENGINE=InnoDB;

-- um veterinário não pode ter 2 consultas ativas no mesmo horário
-- (consulta cancelada libera o horário)
CREATE TABLE IF NOT EXISTS agendamento (
  id_agendamento INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_animal      INT UNSIGNED NOT NULL,
  id_veterinario INT UNSIGNED NOT NULL,
  data_hora      DATETIME NOT NULL,
  status         ENUM('agendada','em_atendimento','concluida','cancelada','faltou')
                 NOT NULL DEFAULT 'agendada',
  motivo         VARCHAR(255) NULL,
  informacoes_atendimento TEXT NULL,
  horario_ativo  DATETIME GENERATED ALWAYS AS
                 (CASE WHEN status = 'cancelada' THEN NULL ELSE data_hora END) STORED,
  PRIMARY KEY (id_agendamento),
  UNIQUE KEY uq_vet_horario (id_veterinario, horario_ativo),
  KEY idx_agend_animal (id_animal),
  CONSTRAINT fk_agend_animal FOREIGN KEY (id_animal)
    REFERENCES animal (id_animal)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_agend_vet FOREIGN KEY (id_veterinario)
    REFERENCES veterinario (id_veterinario)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================================
-- DADOS DA LOJA: categorias e os 19 produtos do site
-- =====================================================================
INSERT IGNORE INTO categoria (nome) VALUES
  ('Rações'), ('Brinquedos'), ('Petiscos'), ('Aquários'), ('Saúde'), ('Acessórios');
-- ids numa instalação nova: 1 Rações, 2 Brinquedos, 3 Petiscos, 4 Aquários, 5 Saúde, 6 Acessórios

INSERT IGNORE INTO produto (slug, nome, preco, preco_assinante, estoque, id_categoria, imagem_url) VALUES
  ('racao-special-dog',   'Special Dog Adultos Premium',  39.90,  28.80, 50, 1, 'imagens/racao-special-dog.png'),
  ('racao-golden-gatos',  'Ração gato castrado',          32.90,  23.80, 50, 1, 'imagens/racao-golden-gatos.png'),
  ('racao-carpas',        'Ração para carpas',            14.90,  10.73, 50, 1, 'imagens/racao-carpas.png'),
  ('racao-golden-gatos2', 'Ração gato castrado (2)',      34.90,  25.13, 50, 1, 'imagens/racao-golden-gatos2.png'),
  ('milbemax',            'Milbemax para cães',           29.90,  21.53, 50, 5, 'imagens/milbemax.png'),
  ('inflamatorio',        'Anti-inflamatório para cães',  24.90,  17.93, 50, 5, 'imagens/inflamatorio.png'),
  ('spray',               'Spray antipulgas',             27.90,  20.09, 50, 5, 'imagens/spray.png'),
  ('biscrok',             'Sachê Especial Dog Ultralife',  5.90,   4.25, 50, 3, 'imagens/biscrok.png'),
  ('churu',               'Petisco Churu',                19.90,  13.80, 50, 3, 'imagens/churu.png'),
  ('petisco-carne',       'Petisco de carne',             12.90,   9.29, 50, 3, 'imagens/petisco-carne.png'),
  ('good-times',          'Petisco Good Times',           18.90,  13.61, 50, 3, 'imagens/good-times.png'),
  ('caixa-transporte',    'Caixa de transporte',          89.90,  64.73, 50, 6, 'imagens/caixa-transporte.png'),
  ('bolsa-gato',          'Bolsa de Gato',               119.90,  86.33, 50, 6, 'imagens/bolsa-gato.png'),
  ('peitoral',            'Peitoral',                     39.90,  28.73, 50, 6, 'imagens/peitoral.png'),
  ('sacos',               'Sacos de coleta',               9.90,   7.13, 50, 6, 'imagens/sacos.png'),
  ('bola',                'Brinquedo bola elétrica',      20.90,  15.50, 50, 2, 'imagens/bola.png'),
  ('macaco',              'Pelúcia de brinquedo',         16.90,  12.17, 50, 2, 'imagens/macaco.png'),
  ('playground',          'Playground para gato',        149.90, 107.93, 50, 2, 'imagens/playground.png'),
  ('ratinhos',            'Ratinhos de brinquedo',         8.90,   6.41, 50, 2, 'imagens/ratinhos.png');

-- Conferência: deve mostrar 10 tabelas e 19 produtos
SHOW TABLES;
SELECT COUNT(*) AS produtos FROM produto;
