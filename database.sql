-- =================================================================
-- CRIAÇÃO DO BANCO DE DADOS
-- =================================================================
CREATE DATABASE IF NOT EXISTS urbanstyle;
USE urbanstyle;

-- =================================================================
-- CRIAÇÃO DAS TABELAS
-- =================================================================

-- Tabela de Usuários
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    telefone VARCHAR(20),
    endereco VARCHAR(50),
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    tipo ENUM('admin', 'comum') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'comum'
);

-- Tabela de Categorias de Produtos
CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    ativo BOOLEAN DEFAULT TRUE,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Tipos de Produto (Masculino, Feminino, etc.)
CREATE TABLE tipos_produto (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    ativo BOOLEAN DEFAULT TRUE,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Produtos (com a coluna 'tamanhos' incluída)
CREATE TABLE produtos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    preco DECIMAL(10,2) NOT NULL,
    imagem VARCHAR(255) DEFAULT '',
    categoria_id INT NOT NULL,
    tipo_id INT NOT NULL,
    descricao TEXT,
    estoque INT DEFAULT 0,
    tamanhos VARCHAR(100) NULL DEFAULT 'P,M,G,GG',
    ativo BOOLEAN DEFAULT TRUE,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE RESTRICT,
    FOREIGN KEY (tipo_id) REFERENCES tipos_produto(id) ON DELETE RESTRICT
);

-- Tabela de Favoritos
CREATE TABLE favoritos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    produto_id INT NOT NULL,
    data_adicionado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product_favorite (usuario_id, produto_id)
);

-- Tabela do Carrinho de Compras (com 'tamanho' e chave única atualizada)
CREATE TABLE carrinho (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    produto_id INT NOT NULL,
    quantidade INT DEFAULT 1,
    tamanho VARCHAR(10) NULL,
    data_adicionado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product_size (usuario_id, produto_id, tamanho)
);

-- Tabela de Pedidos
CREATE TABLE pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    status ENUM('pendente', 'processando', 'enviado', 'entregue', 'cancelado') DEFAULT 'pendente',
    endereco_entrega TEXT NOT NULL,
    metodo_pagamento VARCHAR(50) NOT NULL DEFAULT 'pix',
    pix_qrcode_url TEXT NULL,
    pix_copia_e_cola TEXT NULL,
    pix_data_expiracao DATETIME NULL,
    txid VARCHAR(255) NULL,
    data_pedido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Tabela de Itens do Pedido (com a coluna 'tamanho' incluída)
CREATE TABLE pedido_itens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    produto_id INT NOT NULL,
    quantidade INT NOT NULL,
    preco_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    tamanho VARCHAR(10) NULL,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
);

-- =================================================================
-- INSERÇÃO DE DADOS INICIAIS (SEEDING)
-- =================================================================

-- Inserir usuário administrador
INSERT INTO usuarios (nome, email, senha, tipo) VALUES
('Admin', 'admin@admin.com', '$2y$10$D54AYPIkxVjccNsdqrjBuOgYObOBL8SWuHClaMwtYPstiR7.qVH4G', 'admin');

-- Inserir categorias
INSERT INTO categorias (nome) VALUES
('Camisetas'),
('Moletons'),
('Calças'),
('Jaquetas'),
('Calçados'),
('Acessórios');

-- Inserir tipos de produto
INSERT INTO tipos_produto (nome) VALUES
('Masculino'),
('Feminino'),
('Unissex'),
('Infantil');

-- Inserir produtos de exemplo
INSERT INTO produtos (nome, preco, imagem, categoria_id, tipo_id, descricao, estoque) VALUES
('Camiseta Oversized', 129.00, 'img/item-1.webp', 1, 3, 'Camiseta oversized com estilo urbano moderno', 50),
('Manguito Genesis', 189.00, 'img/item-2.webp', 2, 1, 'Manguito Genesis com design exclusivo', 30),
('Calça Tática', 259.00, 'img/item-3.webp', 3, 1, 'Calça tática resistente para o dia a dia', 25),
('Jaqueta Street', 299.00, 'img/jaqueta-street.webp', 4, 3, 'Jaqueta street com proteção e estilo', 20),
('Calça Streetwear', 249.00, 'img/calca-street.webp', 3, 3, 'Calça Streetwear com design novo', 40),
('Kimono Preto', 159.00, 'img/kimono.webp', 4, 3, 'Kimono Preto com design moderno', 10);

-- =================================================================
-- ATUALIZAÇÃO DE DADOS
-- =================================================================

-- Atualizar os tamanhos dos produtos existentes
UPDATE `produtos` SET `tamanhos` = 'P,M,G,GG' WHERE `id` IN (1, 2, 4);
UPDATE `produtos` SET `tamanhos` = '38,40,42,44' WHERE `id` = 3;
UPDATE `produtos` SET `tamanhos` = '39,40,41,42,43' WHERE `id` = 5;
UPDATE `produtos` SET `tamanhos` = 'U' WHERE `id` = 6;

ALTER TABLE `pedidos`
CHANGE COLUMN `status` `status` ENUM(
    'pendente',
    'aguardando_pagamento',
    'pago',
    'processando',
    'enviado',
    'entregue',
    'cancelado'
) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pendente';