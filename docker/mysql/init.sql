-- Script de inicialização do banco
CREATE DATABASE IF NOT EXISTS top5_tiao_carreiro;
USE top5_tiao_carreiro;

-- Garantir que o usuário tenha privilégios
GRANT ALL PRIVILEGES ON top5_tiao_carreiro.* TO 'root'@'%';
FLUSH PRIVILEGES;