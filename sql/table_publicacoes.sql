CREATE TABLE $publicacoes_table_name ( 
    id MEDIUMINT(9) NOT NULL AUTO_INCREMENT, 
    titulo VARCHAR (200) NOT NULL, 
    processo VARCHAR (200) NOT NULL, 
    departamento VARCHAR (200) NOT NULL, 
    tipo_publicacao VARCHAR (50) NOT NULL, 
    objeto TEXT NOT NULL, 
    url VARCHAR(1024) NULL, 
    abertura DATETIME DEFAULT '0000-00-00 00:00:00' NOT NULL, 
    _usuario INT NOT NULL, 
    _status TINYINT(1) DEFAULT 1 NOT NULL, 
    _repeticao TINYINT(1) DEFAULT 0 NOT NULL, 
    _datahora DATETIME DEFAULT '0000-00-00 00:00:00' NOT NULL, 
    PRIMARY KEY id (id)
) $charset_collate;