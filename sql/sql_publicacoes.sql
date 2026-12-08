SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='TRADITIONAL,ALLOW_INVALID_DATES';

CREATE TABLE IF NOT EXISTS `__tipo_documento__` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(45) NULL,
  `_status` TINYINT(1) NULL DEFAULT 1,
  PRIMARY KEY (`id`))
ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS `__setor__` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(45) NOT NULL,
  PRIMARY KEY (`id`))
ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS `__publicacao__` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `titulo` VARCHAR(100) NOT NULL,
  `resumo` TEXT NULL,
  `data_inicio` DATE NULL,
  `data_termino` DATE NULL,
  `_datahora` DATETIME NOT NULL,
  `usuario_id` INT NOT NULL,
  `tipo_documento_id` INT NOT NULL,
  `setor_id` INT NOT NULL,
  `_status` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_publicacao_tipo_documento`
    FOREIGN KEY (`tipo_documento_id`)
    REFERENCES `__tipo_documento__` (`id`)
    ON DELETE NO ACTION
    ON UPDATE NO ACTION,
  CONSTRAINT `fk_publicacao_setor1`
    FOREIGN KEY (`setor_id`)
    REFERENCES `__setor__` (`id`)
    ON DELETE NO ACTION
    ON UPDATE NO ACTION)
ENGINE = InnoDB;

CREATE INDEX `fk_publicacao_tipo_documento_idx` ON `__publicacao__` (`tipo_documento_id` ASC);

CREATE INDEX `fk_publicacao_setor1_idx` ON `__publicacao__` (`setor_id` ASC);

CREATE TABLE IF NOT EXISTS `__arquivos__` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `descricao` VARCHAR(100) NULL,
  `nome_arquivo` VARCHAR(45) NULL,
  `nome_fisico` VARCHAR(45) NULL,
  `extensao` VARCHAR(4) NULL,
  `tamanho` INT NULL,
  `_datahora` DATETIME NULL,
  `_usuarioid` INT NULL,
  `publicacao_id` INT NOT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_arquivos_publicacao1`
    FOREIGN KEY (`publicacao_id`)
    REFERENCES `__publicacao__` (`id`)
    ON DELETE NO ACTION
    ON UPDATE NO ACTION)
ENGINE = InnoDB;

CREATE INDEX `fk_arquivos_publicacao1_idx` ON `__arquivos__` (`publicacao_id` ASC);

CREATE TABLE IF NOT EXISTS `__publicados__` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nome_arquivo` VARCHAR(45) NULL,
  `nome_fisico` VARCHAR(45) NULL,
  `extensao` VARCHAR(4) NULL,
  `tamanho` INT NULL,
  `_datahora` DATETIME NULL,
  `_usuarioid` INT NULL,
  `arquivos_id` INT NOT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_arquivos_publicado_arquivos1`
    FOREIGN KEY (`arquivos_id`)
    REFERENCES `__arquivos__` (`id`)
    ON DELETE NO ACTION
    ON UPDATE NO ACTION)
ENGINE = InnoDB;

CREATE INDEX `fk_arquivos_publicado_arquivos1_idx` ON `__publicados__` (`arquivos_id` ASC);

SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
