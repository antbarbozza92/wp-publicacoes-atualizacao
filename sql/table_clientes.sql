CREATE TABLE $publicacoes_table_name_clientes ( 
    id MEDIUMINT(9) NOT NULL AUTO_INCREMENT, 
    arquivo_id VARCHAR (200) NOT NULL, 
    nome VARCHAR (200) NOT NULL, 
    email VARCHAR (200) NOT NULL, 
    _datahora DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL, 
    PRIMARY KEY id (id) 
) $charset_collate; 