-- ============================================================
-- TeamVision - Módulo 6 - Base de Dados Completa
-- Execute este ficheiro na base de dados app_db
-- ============================================================

USE app_db;

-- Adicionar coluna reset_token à tabela app_users (se não existir)
ALTER TABLE `app_users` ADD COLUMN IF NOT EXISTS `reset_token` varchar(64) DEFAULT NULL;

-- Tabela para notícias (NOVA - Módulo 6)
CREATE TABLE IF NOT EXISTS `app_noticias` (
    `id` int NOT NULL AUTO_INCREMENT,
    `titulo` varchar(255) NOT NULL,
    `resumo` text NOT NULL,
    `categoria` varchar(50) DEFAULT 'Geral',
    `user_id` int NOT NULL,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela para mensagens de contacto (NOVA - Módulo 6)
CREATE TABLE IF NOT EXISTS `app_contactos` (
    `id` int NOT NULL AUTO_INCREMENT,
    `name` varchar(100) NOT NULL,
    `email` varchar(150) NOT NULL,
    `subject` varchar(255) DEFAULT NULL,
    `message` text NOT NULL,
    `lida` tinyint(1) NOT NULL DEFAULT '0',
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela para o Chat (NOVA - Módulo 6)
CREATE TABLE IF NOT EXISTS `app_chat` (
    `id` int NOT NULL AUTO_INCREMENT,
    `user_id` int NOT NULL,
    `user_name` varchar(100) NOT NULL,
    `mensagem` text NOT NULL,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela para ficheiros uploaded (NOVA - Módulo 6)
CREATE TABLE IF NOT EXISTS `app_ficheiros` (
    `id` int NOT NULL AUTO_INCREMENT,
    `user_id` int NOT NULL,
    `nome_original` varchar(255) NOT NULL,
    `nome_ficheiro` varchar(255) NOT NULL,
    `tipo` varchar(100) DEFAULT NULL,
    `tamanho` int DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela para newsletter (NOVA - Módulo 6)
CREATE TABLE IF NOT EXISTS `app_newsletter` (
    `id` int NOT NULL AUTO_INCREMENT,
    `email` varchar(150) NOT NULL,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dados de exemplo para notícias
INSERT IGNORE INTO `app_noticias` (`titulo`, `resumo`, `categoria`, `user_id`) VALUES
('Vitória na Liga', 'A equipa conseguiu uma vitória importante no campeonato nacional, consolidando a posição no topo da tabela.', 'Competição', 12),
('Novo Reforço', 'O clube anunciou a contratação de um novo médio para reforçar o plantel para a segunda metade da época.', 'Transferências', 12),
('Treino Aberto', 'O clube irá realizar um treino aberto à comunidade na próxima semana. A entrada é gratuita para todos os adeptos.', 'Clube', 12);

-- Tabela para jogadores do plantel (CRUD completo via Fetch API)
CREATE TABLE IF NOT EXISTS `app_jogadores` (
    `id` int NOT NULL AUTO_INCREMENT,
    `nome` varchar(100) NOT NULL,
    `posicao` varchar(5) NOT NULL DEFAULT 'MC',
    `numero` int NOT NULL DEFAULT 0,
    `tipo` enum('titular','suplente') NOT NULL DEFAULT 'titular',
    `golos` int NOT NULL DEFAULT 0,
    `jogos` int NOT NULL DEFAULT 0,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dados iniciais do plantel
INSERT IGNORE INTO `app_jogadores` (`nome`,`posicao`,`numero`,`tipo`,`golos`,`jogos`) VALUES
('Rui Silva','GR',1,'titular',0,25),
('João Costa','DC',4,'titular',2,24),
('Miguel Pinto','DC',5,'titular',1,22),
('André Lopes','LA',3,'titular',3,23),
('Pedro Santos','LD',2,'titular',2,24),
('Carlos Dias','MC',8,'titular',5,25),
('Bruno Reis','MC',6,'titular',4,23),
('Ricardo Neves','MA',10,'titular',8,24),
('Filipe Rocha','PL',7,'titular',12,25),
('Tiago Melo','PL',9,'titular',18,25),
('Gonçalo Faria','PL',11,'titular',10,22),
('Luís Moreira','GR',12,'suplente',0,3),
('Vasco Pereira','DC',13,'suplente',1,10),
('Nuno Alves','MC',14,'suplente',2,15),
('Hugo Ferreira','PL',15,'suplente',5,12),
('Diogo Silva','PL',16,'suplente',3,8);
