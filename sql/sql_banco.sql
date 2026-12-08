-- phpMyAdmin SQL Dump
-- version 4.8.3
-- https://www.phpmyadmin.net/
--
-- Host: wp-db
-- Generation Time: 12-Nov-2019 às 15:28
-- Versão do servidor: 5.7.23
-- versão do PHP: 7.2.8

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

--
-- Database: `wordpress`
--

-- --------------------------------------------------------

--
-- Estrutura da tabela `us_publicacoes`
--

CREATE TABLE `us_publicacoes` (
  `id` int(11) NOT NULL,
  `titulo` varchar(100) DEFAULT NULL,
  `resumo` text,
  `data_inicio` date DEFAULT NULL,
  `data_termino` date DEFAULT NULL,
  `_datahora` datetime DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `tipo_documento_id` int(11) NOT NULL,
  `setor_id` int(11) NOT NULL,
  `_status` tinyint(4) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Estrutura da tabela `us_publicacoes_arquivos`
--

CREATE TABLE `us_publicacoes_arquivos` (
  `id` int(11) NOT NULL,
  `descricao` varchar(100) DEFAULT NULL,
  `nome_arquivo` varchar(45) DEFAULT NULL,
  `nome_fisico` varchar(45) DEFAULT NULL,
  `extensao` varchar(4) DEFAULT NULL,
  `tamanho` int(11) DEFAULT NULL,
  `_datahora` datetime DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `publicacao_id` int(11) NOT NULL,
  `_status` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Estrutura da tabela `us_publicacoes_publicados`
--

CREATE TABLE `us_publicacoes_publicados` (
  `id` int(11) NOT NULL,
  `nome_arquivo` varchar(45) DEFAULT NULL,
  `nome_fisico` varchar(45) DEFAULT NULL,
  `extensao` varchar(4) DEFAULT NULL,
  `tamanho` int(11) DEFAULT NULL,
  `_datahora` datetime DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `arquivos_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Estrutura da tabela `us_publicacoes_setor`
--

CREATE TABLE `us_publicacoes_setor` (
  `id` int(11) NOT NULL,
  `nome` varchar(45) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Estrutura da tabela `us_publicacoes_tipo_documento`
--

CREATE TABLE `us_publicacoes_tipo_documento` (
  `id` int(11) NOT NULL,
  `nome` varchar(45) DEFAULT NULL,
  `_status` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `us_publicacoes`
--
ALTER TABLE `us_publicacoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_publicacao_tipo_documento_idx` (`tipo_documento_id`),
  ADD KEY `fk_publicacao_setor1_idx` (`setor_id`);

--
-- Indexes for table `us_publicacoes_arquivos`
--
ALTER TABLE `us_publicacoes_arquivos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_arquivos_publicacao1_idx` (`publicacao_id`);

--
-- Indexes for table `us_publicacoes_publicados`
--
ALTER TABLE `us_publicacoes_publicados`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_arquivos_publicado_arquivos1_idx` (`arquivos_id`);

--
-- Indexes for table `us_publicacoes_setor`
--
ALTER TABLE `us_publicacoes_setor`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `us_publicacoes_tipo_documento`
--
ALTER TABLE `us_publicacoes_tipo_documento`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `us_publicacoes`
--
ALTER TABLE `us_publicacoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_publicacoes_arquivos`
--
ALTER TABLE `us_publicacoes_arquivos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_publicacoes_publicados`
--
ALTER TABLE `us_publicacoes_publicados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_publicacoes_setor`
--
ALTER TABLE `us_publicacoes_setor`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `us_publicacoes_tipo_documento`
--
ALTER TABLE `us_publicacoes_tipo_documento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Limitadores para a tabela `us_publicacoes`
--
ALTER TABLE `us_publicacoes`
  ADD CONSTRAINT `fk_publicacao_setor1` FOREIGN KEY (`setor_id`) REFERENCES `us_publicacoes_setor` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_publicacao_tipo_documento` FOREIGN KEY (`tipo_documento_id`) REFERENCES `us_publicacoes_tipo_documento` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Limitadores para a tabela `us_publicacoes_arquivos`
--
ALTER TABLE `us_publicacoes_arquivos`
  ADD CONSTRAINT `fk_arquivos_publicacao1` FOREIGN KEY (`publicacao_id`) REFERENCES `us_publicacoes` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Limitadores para a tabela `us_publicacoes_publicados`
--
ALTER TABLE `us_publicacoes_publicados`
  ADD CONSTRAINT `fk_arquivos_publicado_arquivos1` FOREIGN KEY (`arquivos_id`) REFERENCES `us_publicacoes_arquivos` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION;
COMMIT;
