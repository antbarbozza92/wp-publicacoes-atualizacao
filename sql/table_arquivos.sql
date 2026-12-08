CREATE TABLE $publicacoes_table_name_arquivos ( 
    id MEDIUMINT(9) NOT NULL AUTO_INCREMENT, 
    publicacao_id MEDIUMINT(9) NOT NULL, 
    nome_arquivo VARCHAR (200) NOT NULL, 
    nome_fisico VARCHAR (200) NOT NULL, 
    descricao TEXT NOT NULL, 
    extensao VARCHAR(3) NOT NULL, 
    tamanho MEDIUMINT(9) NOT NULL, 
    _publicacao DATE DEFAULT '0000-00-00' NOT NULL, 
    _usuario INT NOT NULL, 
    _status TINYINT(1) DEFAULT 1 NOT NULL, 
    _datahora DATETIME DEFAULT '0000-00-00 00:00:00' NOT NULL, 
    PRIMARY KEY id (id)
) $charset_collate;