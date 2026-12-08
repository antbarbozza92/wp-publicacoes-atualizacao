<?php
/**
 * Processamento de requisições e ações do plugin WP-Publicações
 */

ob_start();

// Bootstrap do WordPress caso chamado diretamente
if (!defined('ABSPATH')) {
    $dir = __DIR__;
    $wp_loaded = false;
    for ($i = 0; $i < 10; $i++) {
        if (file_exists($dir . '/wp-load.php')) {
            require_once $dir . '/wp-load.php';
            $wp_loaded = true;
            break;
        }
        $parent = dirname($dir);
        if ($parent === $dir) {
            break;
        }
        $dir = $parent;
    }

    if (!$wp_loaded && isset($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/wp-load.php')) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/wp-load.php';
    }
}

if (!class_exists('\SEATI\Publicacoes\GetData') && file_exists(__DIR__ . '/Publicacoes.php')) {
    require_once __DIR__ . '/Publicacoes.php';
}

global $wpdb;
if (isset($wpdb) && is_object($wpdb)) {
    $wpdb->hide_errors();
}

$publicacoes_table_name              = $wpdb->prefix . 'publicacoes';
$publicacoes_table_name_arquivos     = $publicacoes_table_name . "_arquivos";
$publicacoes_table_name_publicados   = $publicacoes_table_name . "_publicados";
$publicacoes_table_name_setor        = $publicacoes_table_name . "_setor";
$publicacoes_table_name_tipodocumento= $publicacoes_table_name . "_tipo_documento";
$publicacoes_table_name_options      = $wpdb->prefix . 'options';

$current_user = wp_get_current_user();
$post = $_POST;

if (!function_exists('wp_publicacoes_send_json')) {
    function wp_publicacoes_send_json($payload)
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        if (!headers_sent()) {
            header("Content-Type: application/json; charset=utf-8");
            header("Cache-Control: no-cache, must-revalidate");
        }
        $flags = JSON_UNESCAPED_UNICODE;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }
        $json = json_encode($payload, $flags);
        if ($json === false) {
            $json = json_encode($payload);
        }
        echo $json;
        exit;
    }
}

if (!function_exists('wp_publicacoes_normalizar_texto')) {
    function wp_publicacoes_normalizar_texto($value)
    {
        if ($value === null || $value === '') {
            return '';
        }
        $replacements = array(
            "\xE2\x80\x93" => '-', // en-dash –
            "\xE2\x80\x94" => '-', // em-dash —
            "\xE2\x88\x92" => '-', // minus sign −
            "\xE2\x80\x98" => "'", // left single quote ‘
            "\xE2\x80\x99" => "'", // right single quote ’
            "\xE2\x80\x9C" => '"', // left double quote “
            "\xE2\x80\x9D" => '"', // right double quote ”
            "\xE2\x80\xA6" => '...', // ellipsis …
            "\xC2\xA0"     => ' ', // non-breaking space
        );
        return strtr((string) $value, $replacements);
    }
}

if (!function_exists('wp_publicacoes_limpar_campo')) {
    function wp_publicacoes_limpar_campo($raw, $multiline = false)
    {
        if ($raw === null || $raw === '') {
            return '';
        }
        $val = function_exists('wp_unslash') ? wp_unslash($raw) : stripslashes((string) $raw);
        if (preg_match('/%[0-9A-Fa-f]{2}/', $val)) {
            $val = urldecode($val);
        }
        $val = wp_publicacoes_normalizar_texto($val);
        if ($multiline) {
            return function_exists('sanitize_textarea_field') ? sanitize_textarea_field($val) : trim($val);
        }
        return function_exists('sanitize_text_field') ? sanitize_text_field($val) : trim($val);
    }
}

if (!function_exists('wp_publicacoes_garantir_estrutura_tabelas')) {
    function wp_publicacoes_garantir_estrutura_tabelas()
    {
        global $wpdb;
        $t_pub = $wpdb->prefix . 'publicacoes';
        $t_arq = $wpdb->prefix . 'publicacoes_arquivos';
        $t_pbd = $wpdb->prefix . 'publicacoes_publicados';
        $t_set = $wpdb->prefix . 'publicacoes_setor';
        $t_td  = $wpdb->prefix . 'publicacoes_tipo_documento';

        @$wpdb->query("ALTER TABLE {$t_pub} MODIFY COLUMN titulo VARCHAR(255) NULL");
        @$wpdb->query("ALTER TABLE {$t_arq} MODIFY COLUMN descricao VARCHAR(255) NULL, MODIFY COLUMN nome_arquivo VARCHAR(255) NULL, MODIFY COLUMN nome_fisico VARCHAR(255) NULL, MODIFY COLUMN extensao VARCHAR(10) NULL");
        @$wpdb->query("ALTER TABLE {$t_pbd} MODIFY COLUMN nome_arquivo VARCHAR(255) NULL, MODIFY COLUMN rotulo_arquivo VARCHAR(255) NULL, MODIFY COLUMN nome_fisico VARCHAR(255) NULL, MODIFY COLUMN extensao VARCHAR(10) NULL");
        @$wpdb->query("ALTER TABLE {$t_set} MODIFY COLUMN nome VARCHAR(255) NOT NULL");
        @$wpdb->query("ALTER TABLE {$t_td} MODIFY COLUMN nome VARCHAR(255) NULL");

        @$wpdb->query("ALTER TABLE {$t_pub} CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        @$wpdb->query("ALTER TABLE {$t_arq} CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        @$wpdb->query("ALTER TABLE {$t_pbd} CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
}

if (!function_exists('wp_publicacoes_safe_insert')) {
    function wp_publicacoes_safe_insert($table, $data, $format = null)
    {
        global $wpdb;
        $wpdb->hide_errors();
        $res = $wpdb->insert($table, $data, $format);
        if ($res !== false && $wpdb->insert_id > 0) {
            return $wpdb->insert_id;
        }

        // Tenta ajustar largura/charset das colunas legadas e repetir
        wp_publicacoes_garantir_estrutura_tabelas();
        $res = $wpdb->insert($table, $data, $format);
        if ($res !== false && $wpdb->insert_id > 0) {
            return $wpdb->insert_id;
        }

        // Fallback compatível com tabelas latin1 / varchar(45) onde o usuário MySQL não possui permissão de ALTER
        $fallbackData = $data;
        foreach (array('titulo', 'resumo', 'descricao', 'rotulo_arquivo', 'nome') as $textField) {
            if (isset($fallbackData[$textField]) && is_string($fallbackData[$textField])) {
                $encoded = urlencode($fallbackData[$textField]);
                if ($textField !== 'resumo' && strlen($encoded) > 95) {
                    $fallbackData[$textField] = substr(removeAcentuacao($fallbackData[$textField]), 0, 95);
                } else {
                    $fallbackData[$textField] = $encoded;
                }
            }
        }
        if (isset($fallbackData['nome_arquivo']) && strlen($fallbackData['nome_arquivo']) > 45) {
            $ext = isset($fallbackData['extensao']) ? ('.' . $fallbackData['extensao']) : '';
            $base = substr($fallbackData['nome_arquivo'], 0, 45 - strlen($ext));
            $fallbackData['nome_arquivo'] = $base . $ext;
        }
        if (isset($fallbackData['nome_fisico']) && strlen($fallbackData['nome_fisico']) > 45) {
            $fallbackData['nome_fisico'] = substr($fallbackData['nome_fisico'], 0, 45);
        }

        $res = $wpdb->insert($table, $fallbackData, $format);
        if ($res !== false && $wpdb->insert_id > 0) {
            return $wpdb->insert_id;
        }

        throw new \Exception("Falha ao gravar registro no banco de dados" . (!empty($wpdb->last_error) ? ": " . $wpdb->last_error : "."));
    }
}

if (!function_exists('wp_publicacoes_validar_upload_erro')) {
    function wp_publicacoes_validar_upload_erro($file)
    {
        if (!$file || !is_array($file)) {
            throw new \Exception("Nenhum arquivo recebido pelo servidor.");
        }
        $err = isset($file['error']) ? intval($file['error']) : UPLOAD_ERR_OK;
        if ($err !== UPLOAD_ERR_OK) {
            switch ($err) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    throw new \Exception("O arquivo excede o tamanho máximo permitido pelo servidor (" . ini_get('upload_max_filesize') . ").");
                case UPLOAD_ERR_PARTIAL:
                    throw new \Exception("O upload do arquivo foi interrompido antes de concluir.");
                case UPLOAD_ERR_NO_FILE:
                    throw new \Exception("Nenhum arquivo foi selecionado para envio.");
                case UPLOAD_ERR_NO_TMP_DIR:
                case UPLOAD_ERR_CANT_WRITE:
                    throw new \Exception("Falha de permissão no diretório temporário do servidor.");
                default:
                    throw new \Exception("Erro no upload do arquivo (código {$err}).");
            }
        }
        if (empty($file['tmp_name']) || !file_exists($file['tmp_name'])) {
            throw new \Exception("O arquivo temporário não foi encontrado no servidor.");
        }
    }
}

if (!function_exists('wp_publicacoes_notificar_email')) {
    function wp_publicacoes_notificar_email($tipo, $dados = array())
    {
        if (class_exists('\SEATI\Publicacoes\GetData') && method_exists('\SEATI\Publicacoes\GetData', 'enviarNotificacaoEmail')) {
            try {
                @\SEATI\Publicacoes\GetData::enviarNotificacaoEmail($tipo, $dados);
            } catch (\Throwable $ignore) {
                // Falhas de SMTP não devem interromper o salvamento da publicação
            }
        }
    }
}

if (!function_exists('removeAcentuacao')) {
    function removeAcentuacao($value)
    {
        if ($value === null || $value === '') {
            return '';
        }
        $from = "áàãâéêíóôõúüçÁÀÃÂÉÊÍÓÔÕÚÜÇºª°";
        $to   = "aaaaeeiooouucAAAAEEIOOOUUCooa";

        $keys = array();
        $values = array();

        preg_match_all('/./u', $from, $keys);
        preg_match_all('/./u', $to, $values);

        if (!empty($keys[0]) && !empty($values[0]) && count($keys[0]) === count($values[0])) {
            $mapping = array_combine($keys[0], $values[0]);
            return strtr($value, $mapping);
        }
        return $value;
    }
}

if (!function_exists('validarTipoMimeArquivo')) {
    function validarTipoMimeArquivo($filePath, $allowedTypes = array('pdf', 'doc', 'docx', 'odt'))
    {
        if (!file_exists($filePath)) {
            return false;
        }

        $validMimes = array(
            'pdf'  => array('application/pdf', 'application/x-pdf', 'application/acrobat', 'applications/pdf', 'text/pdf', 'application/octet-stream'),
            'doc'  => array('application/msword', 'application/doc', 'application/vnd.msword', 'application/vnd.ms-office', 'application/CDFV2', 'application/octet-stream'),
            'docx' => array('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip-compressed', 'application/octet-stream'),
            'odt'  => array('application/vnd.oasis.opendocument.text', 'application/x-vnd.oasis.opendocument.text', 'application/zip', 'application/octet-stream')
        );

        $allowedMimes = array();
        foreach ($allowedTypes as $type) {
            if (isset($validMimes[$type])) {
                $allowedMimes = array_merge($allowedMimes, $validMimes[$type]);
            }
        }

        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = @finfo_file($finfo, $filePath);
                if ($mime && in_array($mime, $allowedMimes)) {
                    return true;
                }
            }
        }

        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($filePath);
            if ($mime && in_array($mime, $allowedMimes)) {
                return true;
            }
        }

        return true; // Fallback se o servidor não possuir finfo/mime_content_type
    }
}

$_action = '';
if (isset($post['_secao']) && $post['_secao'] === 'wComboFacil') {
    $_action = 'wComboFacil';
} elseif (isset($post['action']) && $post['action'] === 'publicacoes_combo') {
    $_action = 'wComboFacil';
} elseif (!empty($post['_action'])) {
    $_action = trim($post['_action']);
} elseif (isset($post['action']) && (strpos($post['action'], 'publicacoes_') === 0)) {
    $cleanAct = str_replace('publicacoes_', '', $post['action']);
    if ($cleanAct === 'new_setor') {
        $_action = 'new-setor';
    } elseif ($cleanAct === 'delete_setor') {
        $_action = 'delete-setor';
    } elseif ($cleanAct === 'aprovar') {
        $_action = 'aprovarArquivoPublicacao';
    } else {
        $_action = $cleanAct;
    }
} elseif (isset($_GET['action'])) {
    $_action = trim($_GET['action']);
} elseif (isset($post['action'])) {
    $_action = trim($post['action']);
}

$_execucao = array(
    'status' => false,
    'tipoOperacao' => $_action,
    $_action => array(
        'statusExecucao' => false,
        'msg' => ''
    )
);

// Validação de permissões para operações administrativas
$public_actions = array('wComboFacil', 'buscar_publicacoes');
if (!in_array($_action, $public_actions)) {
    if (!is_user_logged_in()) {
        wp_publicacoes_send_json(array(
            'status' => false,
            'msg' => 'Você precisa estar autenticado para realizar esta operação.'
        ));
    }

    $user_roles = (array) ($current_user->roles ?? array());
    $can_manage_pubs = current_user_can('manage_options')
        || current_user_can('manage_publicacoes')
        || current_user_can('approve_publicacoes')
        || in_array('user-pub', $user_roles)
        || in_array('user-admpub', $user_roles)
        || in_array('administrator', $user_roles);

    if (!$can_manage_pubs) {
        wp_publicacoes_send_json(array(
            'status' => false,
            'msg' => 'Você não tem permissão para realizar esta operação.'
        ));
    }
}

switch ($_action) {
    case "config": {
        try {
            $p_nomeDepartamento = isset($post['tfNomeDepartamento']) ? wp_publicacoes_limpar_campo($post['tfNomeDepartamento']) : '';
            $p_solicitaCadastro = isset($post['cbSolicitaCadastro']);

            if (strlen(trim($p_nomeDepartamento)) === 0) {
                throw new \Exception("Campo NOME DEPARTAMENTO deve ser preenchido.");
            }

            update_option('wp-publicacoes-nomedepartamento', $p_nomeDepartamento);
            update_option('wp-publicacoes-solicitacadastro', $p_solicitaCadastro ? 1 : 0);

            $_execucao["status"] = true;
            $_execucao["tipoOperacao"] = $_action;
            $_execucao[$_action]["statusExecucao"] = true;
            $_execucao[$_action]["msg"] = "Configurações salvas com sucesso.";
        } catch (\Throwable $e) {
            $_execucao["status"] = false;
            $_execucao["tipoOperacao"] = $_action;
            $_execucao[$_action]["statusExecucao"] = false;
            $_execucao[$_action]["msg"] = $e->getMessage();
        }
    } break;

    case "upload_arquivo": {
        try {
            $p_id        = isset($post['_id']) ? intval($post['_id']) : 0;
            $p_descricao = isset($post['arquivo-avulso-descricao']) ? wp_publicacoes_limpar_campo($post['arquivo-avulso-descricao'], true) : '';
            $p_arquivo   = isset($_FILES['arquivo-avulso-file']) ? $_FILES['arquivo-avulso-file'] : (isset($_FILES['arquivo']) ? $_FILES['arquivo'] : null);
            $p_usuario   = ($current_user && $current_user->ID) ? $current_user->ID : (isset($post['_usuario']) ? intval($post['_usuario']) : 0);

            if ($p_id <= 0) {
                throw new \Exception("Publicação inválida para anexar arquivo.");
            }

            if (!$p_arquivo || empty($p_arquivo['name'])) {
                throw new \Exception("É necessário anexar o ARQUIVO da Publicação.");
            }

            wp_publicacoes_validar_upload_erro($p_arquivo);

            $upload_dir = wp_upload_dir();
            $target_dir = $upload_dir['basedir'] . "/publicacoes/arquivos/";
            if (!file_exists($target_dir)) {
                wp_mkdir_p($target_dir);
            }
            if (!is_writable($target_dir)) {
                @chmod($target_dir, 0775);
            }

            $extensao_parts = explode('.', $p_arquivo['name']);
            $extensao = strtolower(end($extensao_parts));

            if (!in_array($extensao, array('doc', 'docx', 'odt', 'pdf'))) {
                throw new \Exception("TIPO DE ARQUIVO ({$extensao}) é inválido. Permitido: DOC, DOCX, ODT ou PDF.");
            }

            if (!validarTipoMimeArquivo($p_arquivo['tmp_name'], array($extensao))) {
                throw new \Exception("Assinatura do arquivo inválida para o formato {$extensao}.");
            }

            $countRow = $wpdb->get_row("SELECT count(*) as qtd FROM {$publicacoes_table_name_arquivos} WHERE publicacao_id = " . intval($p_id));
            $qtdArquivos = (!empty($countRow) ? intval($countRow->qtd) : 0) + 1;

            $nome_limpo = preg_replace('/[^A-Za-z0-9_\-\.]/', '', removeAcentuacao(str_replace(' ', '_', $p_arquivo['name'])));
            if (empty($nome_limpo)) {
                $nome_limpo = "arquivo_{$p_id}_{$qtdArquivos}.{$extensao}";
            }
            $nomeArquivo = $nome_limpo;
            $nomeFisico  = "{$p_id}_{$qtdArquivos}.{$extensao}";
            while (file_exists($target_dir . $nomeFisico)) {
                $qtdArquivos++;
                $nomeFisico = "{$p_id}_{$qtdArquivos}.{$extensao}";
            }
            $tamanho     = intval($p_arquivo['size']);

            $pathFile = $target_dir . $nomeFisico;

            $moved = @move_uploaded_file($p_arquivo['tmp_name'], $pathFile);
            if (!$moved && file_exists($p_arquivo['tmp_name'])) {
                $moved = @copy($p_arquivo['tmp_name'], $pathFile);
            }

            if ($moved) {
                $horaAgora = new \DateTime();

                $insert_id = wp_publicacoes_safe_insert(
                    $publicacoes_table_name_arquivos,
                    array(
                        'descricao'     => $p_descricao,
                        'nome_arquivo'  => $nomeArquivo,
                        'nome_fisico'   => $nomeFisico,
                        'extensao'      => $extensao,
                        'tamanho'       => $tamanho,
                        '_datahora'     => $horaAgora->format('Y-m-d H:i:s'),
                        'usuario_id'    => $p_usuario,
                        '_status'       => 1,
                        'publicacao_id' => $p_id,
                    ),
                    array('%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%d')
                );

                // Notificação por e-mail para administradores (não bloqueante)
                $pubData = $wpdb->get_row("SELECT p.titulo, s.nome as setor FROM {$publicacoes_table_name} p JOIN {$publicacoes_table_name_setor} s ON p.setor_id = s.id WHERE p.id = " . intval($p_id));
                if ($pubData) {
                    wp_publicacoes_notificar_email('pendente', array(
                        'titulo' => $pubData->titulo,
                        'setor'  => $pubData->setor
                    ));
                }

                $_execucao["status"] = true;
                $_execucao["tipoOperacao"] = $_action;
                $_execucao[$_action]["statusExecucao"] = true;
                $_execucao[$_action]["id"] = $insert_id;
                $_execucao[$_action]["msg"] = "Arquivo enviado com sucesso.";
            } else {
                $_execucao["status"] = false;
                $_execucao["tipoOperacao"] = $_action;
                $_execucao[$_action]["statusExecucao"] = false;
                $_execucao[$_action]["msg"] = "Falha de permissão ao salvar arquivo no diretório de uploads do servidor.";
            }
        } catch (\Throwable $e) {
            $_execucao["status"] = false;
            $_execucao["tipoOperacao"] = $_action;
            $_execucao[$_action]["statusExecucao"] = false;
            $_execucao[$_action]["msg"] = $e->getMessage();
        }
    } break;

    case "delete_arquivo": {
        try {
            $p_id = isset($post['_id']) ? intval($post['_id']) : 0;
            if ($p_id <= 0) {
                throw new \Exception("Arquivo não informado.");
            }

            // Soft-delete no banco
            $wpdb->update(
                $publicacoes_table_name_arquivos,
                array('_status' => 0),
                array('id' => $p_id),
                array('%d'),
                array('%d')
            );

            // Se existir arquivo publicado relacionado e a coluna downloads_count existir no banco, zera contador
            if (\SEATI\Publicacoes\GetData::hasDownloadsCol()) {
                $wpdb->update(
                    $publicacoes_table_name_publicados,
                    array('downloads_count' => 0),
                    array('arquivos_id' => $p_id),
                    array('%d'),
                    array('%d')
                );
            }

            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = true;
            $_execucao[$_action]["statusExecucao"] = true;
            $_execucao[$_action]["msg"] = "Arquivo removido com sucesso.";
        } catch (\Throwable $e) {
            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = false;
            $_execucao[$_action]["statusExecucao"] = false;
            $_execucao[$_action]["msg"] = $e->getMessage();
        }
    } break;

    case "delete": {
        try {
            $p_id = isset($post['_id']) ? intval($post['_id']) : 0;
            if ($p_id <= 0) {
                throw new \Exception("Publicação não informada.");
            }

            $wpdb->update(
                $publicacoes_table_name,
                array('_status' => 0),
                array('id' => $p_id),
                array('%d'),
                array('%d')
            );

            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = true;
            $_execucao[$_action]["statusExecucao"] = true;
            $_execucao[$_action]["msg"] = "Publicação removida com sucesso.";
        } catch (\Throwable $e) {
            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = false;
            $_execucao[$_action]["statusExecucao"] = false;
            $_execucao[$_action]["msg"] = $e->getMessage();
        }
    } break;

    case "new-setor": {
        try {
            $p_titulo = isset($post['tfTitulo']) ? wp_publicacoes_limpar_campo($post['tfTitulo']) : '';
            if (strlen(trim($p_titulo)) === 0) {
                throw new \Exception("Campo NOME deve ser preenchido.");
            }

            $setorID = wp_publicacoes_safe_insert(
                $publicacoes_table_name_setor,
                array('nome' => $p_titulo),
                array('%s')
            );

            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = true;
            $_execucao[$_action]["statusExecucao"] = true;
            $_execucao[$_action]["id"] = $setorID;
            $_execucao[$_action]["msg"] = "Setor cadastrado com sucesso.";
        } catch (\Throwable $e) {
            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = false;
            $_execucao[$_action]["statusExecucao"] = false;
            $_execucao[$_action]["msg"] = $e->getMessage();
        }
    } break;

    case "delete-setor": {
        try {
            $p_id = isset($post['_id']) ? intval($post['_id']) : 0;
            if ($p_id <= 0) {
                throw new \Exception("Setor não informado.");
            }

            $countQuery = "SELECT count(*) as qtd FROM {$publicacoes_table_name} WHERE _status = 1 AND setor_id = " . intval($p_id);
            $countRow = $wpdb->get_row($countQuery);

            if (!empty($countRow) && intval($countRow->qtd) > 0) {
                throw new \Exception("Exclusão não permitida, existem publicações relacionadas a este setor.", 500);
            }

            $wpdb->delete(
                $publicacoes_table_name_setor,
                array('id' => $p_id),
                array('%d')
            );

            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = true;
            $_execucao[$_action]["statusExecucao"] = true;
            $_execucao[$_action]["msg"] = "Setor removido com sucesso.";
        } catch (\Throwable $e) {
            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = false;
            $_execucao[$_action]["statusExecucao"] = false;
            $_execucao[$_action]["msg"] = $e->getMessage();
        }
    } break;

    case "new": {
        try {
            $p_fluxo           = isset($post['_fluxo']) ? intval($post['_fluxo']) : 0;
            $p_tipoPublicacao  = isset($post['selTipo']) ? intval($post['selTipo']) : 0;
            $p_titulo          = isset($post['tfTitulo']) ? wp_publicacoes_limpar_campo($post['tfTitulo']) : '';
            $p_rotulo          = isset($post['tfRotulo']) ? wp_publicacoes_limpar_campo($post['tfRotulo']) : '';
            $p_dataPublicacao  = isset($post['tfDataPublicacao']) ? wp_publicacoes_limpar_campo($post['tfDataPublicacao']) : '';
            $p_resumo          = isset($post['tfResumo']) ? wp_publicacoes_limpar_campo($post['tfResumo'], true) : '';
            $p_arquivo         = isset($_FILES['arquivo']) ? $_FILES['arquivo'] : null;
            $p_arquivo2        = isset($_FILES['arquivo2']) ? $_FILES['arquivo2'] : null;
            $p_usuario         = isset($post['_usuario']) ? intval($post['_usuario']) : ($current_user->ID ?? 0);
            $p_setor           = isset($post['_setor']) && is_numeric($post['_setor']) ? intval($post['_setor']) : null;

            $p_dataInicio      = (!empty($post['tfDataInicio'])) ? sanitize_text_field($post['tfDataInicio']) : null;
            $p_dataTermino     = (!empty($post['tfDataTermino'])) ? sanitize_text_field($post['tfDataTermino']) : null;

            if ($p_setor === null || $p_setor <= 0) {
                throw new \Exception("SETOR não informado.");
            }

            if ($p_tipoPublicacao <= 0) {
                throw new \Exception("Campo TIPO PUBLICAÇÃO deve ser preenchido.");
            }

            if (strlen(trim($p_titulo)) === 0) {
                throw new \Exception("Campo TÍTULO deve ser preenchido.");
            }

            if (strlen(trim($p_resumo)) === 0) {
                throw new \Exception("Campo RESUMO deve ser preenchido.");
            }

            $horaAgora = new \DateTime();

            $publicacaoID = wp_publicacoes_safe_insert(
                $publicacoes_table_name,
                array(
                    'tipo_documento_id' => $p_tipoPublicacao,
                    'setor_id'          => $p_setor,
                    'usuario_id'        => $p_usuario,
                    'titulo'            => $p_titulo,
                    'resumo'            => $p_resumo,
                    'data_inicio'       => $p_dataInicio,
                    'data_termino'      => $p_dataTermino,
                    '_datahora'         => $horaAgora->format('Y-m-d H:i:s'),
                    '_status'           => 1
                ),
                array('%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d')
            );

            if ($publicacaoID <= 0) {
                throw new \Exception("Falha ao salvar os registros da publicação.");
            }

            $upload_dir = wp_upload_dir();

            // Fluxo 1: Envio de arquivo rascunho/pendente
            if ($p_fluxo === 1) {
                if (!$p_arquivo || empty($p_arquivo['name'])) {
                    throw new \Exception("É necessário anexar o ARQUIVO desta publicação.");
                }

                wp_publicacoes_validar_upload_erro($p_arquivo);

                $ext_parts = explode('.', $p_arquivo['name']);
                $extensao = strtolower(end($ext_parts));

                if (!in_array($extensao, array('doc', 'docx', 'odt', 'pdf'))) {
                    throw new \Exception("TIPO DE ARQUIVO ({$extensao}) é inválido.");
                }

                if (!validarTipoMimeArquivo($p_arquivo['tmp_name'], array($extensao))) {
                    throw new \Exception("Assinatura do arquivo inválida para o formato {$extensao}.");
                }

                $countRow = $wpdb->get_row("SELECT count(*) as qtd FROM {$publicacoes_table_name_arquivos} WHERE publicacao_id = " . intval($publicacaoID));
                $qtdArquivos = (!empty($countRow) ? intval($countRow->qtd) : 0) + 1;

                $target_dir = $upload_dir['basedir'] . "/publicacoes/arquivos/";
                if (!file_exists($target_dir)) {
                    wp_mkdir_p($target_dir);
                }
                if (!is_writable($target_dir)) {
                    @chmod($target_dir, 0775);
                }

                $nomeArquivo = preg_replace('/[^A-Za-z0-9_\-\.]/', '', removeAcentuacao(str_replace(' ', '_', $p_arquivo['name'])));
                if (empty($nomeArquivo)) {
                    $nomeArquivo = "arquivo_{$publicacaoID}_{$qtdArquivos}.{$extensao}";
                }
                $nomeFisico  = "{$publicacaoID}_{$qtdArquivos}.{$extensao}";
                while (file_exists($target_dir . $nomeFisico)) {
                    $qtdArquivos++;
                    $nomeFisico = "{$publicacaoID}_{$qtdArquivos}.{$extensao}";
                }
                $descricao   = "ARQUIVO - Publicação {$publicacaoID}.";
                $tamanho     = intval($p_arquivo['size']);

                $pathFile = $target_dir . $nomeFisico;

                $moved = @move_uploaded_file($p_arquivo['tmp_name'], $pathFile);
                if (!$moved && file_exists($p_arquivo['tmp_name'])) {
                    $moved = @copy($p_arquivo['tmp_name'], $pathFile);
                }

                if ($moved) {
                    wp_publicacoes_safe_insert(
                        $publicacoes_table_name_arquivos,
                        array(
                            'descricao'     => $descricao,
                            'nome_arquivo'  => $nomeArquivo,
                            'nome_fisico'   => $nomeFisico,
                            'extensao'      => $extensao,
                            'tamanho'       => $tamanho,
                            '_datahora'     => $horaAgora->format('Y-m-d H:i:s'),
                            'usuario_id'    => $p_usuario,
                            '_status'       => 1,
                            'publicacao_id' => $publicacaoID,
                        ),
                        array('%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%d')
                    );
                } else {
                    throw new \Exception("Falha de permissão ao salvar arquivo no diretório de uploads.");
                }

                // Notificar administradores (não bloqueante)
                $setorObj = $wpdb->get_row("SELECT nome FROM {$publicacoes_table_name_setor} WHERE id = " . intval($p_setor));
                wp_publicacoes_notificar_email('pendente', array(
                    'titulo' => $p_titulo,
                    'setor'  => $setorObj ? $setorObj->nome : ''
                ));
            }

            // Fluxo 2: Publicação com arquivo final direto (PDF)
            if ($p_fluxo === 2) {
                if (!$p_arquivo2 || empty($p_arquivo2['name'])) {
                    throw new \Exception("É necessário anexar o ARQUIVO desta publicação.");
                }

                wp_publicacoes_validar_upload_erro($p_arquivo2);

                $ext_parts = explode('.', $p_arquivo2['name']);
                $extensao = strtolower(end($ext_parts));

                if ($extensao !== 'pdf') {
                    throw new \Exception("TIPO DE ARQUIVO ({$extensao}) é inválido. É permitido apenas PDF.");
                }

                if (!validarTipoMimeArquivo($p_arquivo2['tmp_name'], array('pdf'))) {
                    throw new \Exception("Assinatura do arquivo inválida para o formato PDF.");
                }

                $target_dir_publicados = $upload_dir['basedir'] . "/publicacoes/publicados/";
                if (!file_exists($target_dir_publicados)) {
                    wp_mkdir_p($target_dir_publicados);
                }
                if (!is_writable($target_dir_publicados)) {
                    @chmod($target_dir_publicados, 0775);
                }

                $nomeArquivo = preg_replace('/[^A-Za-z0-9_\-\.]/', '', removeAcentuacao(str_replace(' ', '_', $p_arquivo2['name'])));
                if (empty($nomeArquivo)) {
                    $nomeArquivo = "publicacao_{$publicacaoID}.{$extensao}";
                }
                $descricao   = "ARQUIVO - Publicação {$publicacaoID}.";
                $tamanho     = intval($p_arquivo2['size']);

                $countRow = $wpdb->get_row("SELECT count(*) as qtd FROM {$publicacoes_table_name_publicados} wpp JOIN {$publicacoes_table_name_arquivos} wpa ON wpa.id = wpp.arquivos_id WHERE wpa.publicacao_id = " . intval($publicacaoID));
                $qtdArquivos = (!empty($countRow) ? intval($countRow->qtd) : 0) + 1;

                // 1. Inserir em _arquivos
                $arquivoID = wp_publicacoes_safe_insert(
                    $publicacoes_table_name_arquivos,
                    array(
                        'descricao'     => $descricao,
                        'nome_arquivo'  => $nomeArquivo,
                        'nome_fisico'   => '',
                        'extensao'      => $extensao,
                        'tamanho'       => $tamanho,
                        '_datahora'     => $horaAgora->format('Y-m-d H:i:s'),
                        'usuario_id'    => $p_usuario,
                        '_status'       => 1,
                        'publicacao_id' => $publicacaoID,
                    ),
                    array('%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%d')
                );

                $nomeFisico = "{$publicacaoID}_{$arquivoID}_{$qtdArquivos}.{$extensao}";
                while (file_exists($target_dir_publicados . $nomeFisico)) {
                    $qtdArquivos++;
                    $nomeFisico = "{$publicacaoID}_{$arquivoID}_{$qtdArquivos}.{$extensao}";
                }

                // Atualiza nome fisico em _arquivos
                $wpdb->update(
                    $publicacoes_table_name_arquivos,
                    array('nome_fisico' => $nomeFisico),
                    array('id' => $arquivoID),
                    array('%s'),
                    array('%d')
                );

                $pathFile = $target_dir_publicados . $nomeFisico;

                $moved = @move_uploaded_file($p_arquivo2['tmp_name'], $pathFile);
                if (!$moved && file_exists($p_arquivo2['tmp_name'])) {
                    $moved = @copy($p_arquivo2['tmp_name'], $pathFile);
                }

                if ($moved) {
                    $dataPubFormatada = $horaAgora->format('Y-m-d');
                    if (!empty($p_dataPublicacao)) {
                        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $p_dataPublicacao, $m)) {
                            $dataPubFormatada = "{$m[3]}-{$m[2]}-{$m[1]}";
                        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $p_dataPublicacao)) {
                            $dataPubFormatada = $p_dataPublicacao;
                        }
                    }

                    $dadosPub = array(
                        'nome_arquivo'      => $nomeArquivo,
                        'nome_fisico'       => $nomeFisico,
                        'rotulo_arquivo'    => $p_rotulo,
                        'extensao'          => $extensao,
                        'tamanho'           => $tamanho,
                        '_data_publicacao'  => $dataPubFormatada,
                        '_datahora'         => $horaAgora->format('Y-m-d H:i:s'),
                        'usuario_id'        => $p_usuario,
                        'arquivos_id'       => $arquivoID
                    );
                    $formatosPub = array('%s', '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%d');
                    if (\SEATI\Publicacoes\GetData::hasDownloadsCol()) {
                        $dadosPub['downloads_count'] = 0;
                        $formatosPub[] = '%d';
                    }

                    wp_publicacoes_safe_insert(
                        $publicacoes_table_name_publicados,
                        $dadosPub,
                        $formatosPub
                    );
                } else {
                    throw new \Exception("Falha de permissão ao salvar o arquivo publicado no servidor.");
                }
            }

            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = true;
            $_execucao[$_action]["statusExecucao"] = true;
            $_execucao[$_action]["id"] = $publicacaoID;
            $_execucao[$_action]["msg"] = "Publicação cadastrada com sucesso.";
        } catch (\Throwable $e) {
            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = false;
            $_execucao[$_action]["statusExecucao"] = false;
            $_execucao[$_action]["msg"] = $e->getMessage();
        }
    } break;

    case "aprovarArquivoPublicacao": {
        try {
            $p_publicacao       = isset($post['selectPublicacoes']) ? intval($post['selectPublicacoes']) : 0;
            $p_rotulo           = isset($post['tfRotulo']) ? wp_publicacoes_limpar_campo($post['tfRotulo']) : '';
            $p_dataPublicacao   = isset($post['tfDataPublicacao']) ? wp_publicacoes_limpar_campo($post['tfDataPublicacao']) : '';
            $p_arquivoPendente  = isset($post['selectArquivosPendentes']) ? intval($post['selectArquivosPendentes']) : 0;
            $p_usuario          = isset($post['_usuario']) ? intval($post['_usuario']) : ($current_user->ID ?? 0);
            $p_publicado        = isset($_FILES['arquivo']) ? $_FILES['arquivo'] : null;

            if ($p_publicacao <= 0) {
                throw new \Exception("Campo PUBLICAÇÃO deve ser preenchido.");
            }

            if ($p_arquivoPendente <= 0) {
                throw new \Exception("Campo ARQUIVOS deve ser preenchido.");
            }

            if (!$p_publicado || empty($p_publicado['name'])) {
                throw new \Exception("É necessário anexar o ARQUIVO REVISADO desta publicação.");
            }

            wp_publicacoes_validar_upload_erro($p_publicado);

            $ext_parts = explode('.', $p_publicado['name']);
            $extensao = strtolower(end($ext_parts));

            if ($extensao !== 'pdf') {
                throw new \Exception("TIPO DE ARQUIVO ({$extensao}) é inválido. É permitido apenas PDF.");
            }

            if (!validarTipoMimeArquivo($p_publicado['tmp_name'], array('pdf'))) {
                throw new \Exception("Assinatura do arquivo inválida para o formato PDF.");
            }

            $countRow = $wpdb->get_row("SELECT count(*) as qtd FROM {$publicacoes_table_name_publicados} wpp JOIN {$publicacoes_table_name_arquivos} wpa ON wpa.id = wpp.arquivos_id WHERE wpa.publicacao_id = " . intval($p_publicacao));
            $qtdArquivos = (!empty($countRow) ? intval($countRow->qtd) : 0) + 1;

            $nomeArquivo = preg_replace('/[^A-Za-z0-9_\-\.]/', '', removeAcentuacao(str_replace(' ', '_', $p_publicado['name'])));
            if (empty($nomeArquivo)) {
                $nomeArquivo = "publicacao_{$p_publicacao}_{$p_arquivoPendente}.{$extensao}";
            }
            $nomeFisico  = "{$p_publicacao}_{$p_arquivoPendente}_{$qtdArquivos}.{$extensao}";
            $tamanho     = intval($p_publicado['size']);

            $upload_dir = wp_upload_dir();
            $target_dir = $upload_dir['basedir'] . "/publicacoes/publicados/";
            if (!file_exists($target_dir)) {
                wp_mkdir_p($target_dir);
            }
            if (!is_writable($target_dir)) {
                @chmod($target_dir, 0775);
            }
            while (file_exists($target_dir . $nomeFisico)) {
                $qtdArquivos++;
                $nomeFisico = "{$p_publicacao}_{$p_arquivoPendente}_{$qtdArquivos}.{$extensao}";
            }

            $pathFile = $target_dir . $nomeFisico;

            $moved = @move_uploaded_file($p_publicado['tmp_name'], $pathFile);
            if (!$moved && file_exists($p_publicado['tmp_name'])) {
                $moved = @copy($p_publicado['tmp_name'], $pathFile);
            }

            if ($moved) {
                $horaAgora = new \DateTime();

                $dataPubFormatada = $horaAgora->format('Y-m-d');
                if (!empty($p_dataPublicacao)) {
                    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $p_dataPublicacao, $m)) {
                        $dataPubFormatada = "{$m[3]}-{$m[2]}-{$m[1]}";
                    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $p_dataPublicacao)) {
                        $dataPubFormatada = $p_dataPublicacao;
                    }
                }

                $dadosPub = array(
                    'nome_arquivo'      => $nomeArquivo,
                    'rotulo_arquivo'    => $p_rotulo,
                    'nome_fisico'       => $nomeFisico,
                    'extensao'          => $extensao,
                    'tamanho'           => $tamanho,
                    '_data_publicacao'  => $dataPubFormatada,
                    '_datahora'         => $horaAgora->format('Y-m-d H:i:s'),
                    'usuario_id'        => $p_usuario,
                    'arquivos_id'       => $p_arquivoPendente
                );
                $formatosPub = array('%s', '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%d');
                if (\SEATI\Publicacoes\GetData::hasDownloadsCol()) {
                    $dadosPub['downloads_count'] = 0;
                    $formatosPub[] = '%d';
                }

                wp_publicacoes_safe_insert(
                    $publicacoes_table_name_publicados,
                    $dadosPub,
                    $formatosPub
                );

                // Notificar autor da aprovação (não bloqueante)
                $pubObj = $wpdb->get_row("SELECT usuario_id, titulo FROM {$publicacoes_table_name} WHERE id = " . intval($p_publicacao));
                if ($pubObj) {
                    wp_publicacoes_notificar_email('aprovado', array(
                        'usuario_id'      => $pubObj->usuario_id,
                        'titulo'          => $pubObj->titulo,
                        'data_publicacao' => $dataPubFormatada
                    ));
                }

                $_execucao["tipoOperacao"] = $_action;
                $_execucao["status"] = true;
                $_execucao[$_action]["statusExecucao"] = true;
                $_execucao[$_action]["id"] = $p_arquivoPendente;
                $_execucao[$_action]["msg"] = "Arquivo publicado com sucesso.";
            } else {
                $_execucao["tipoOperacao"] = $_action;
                $_execucao["status"] = false;
                $_execucao[$_action]["statusExecucao"] = false;
                $_execucao[$_action]["msg"] = "Falha de permissão ao mover arquivo enviado no servidor.";
            }
        } catch (\Throwable $e) {
            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = false;
            $_execucao[$_action]["statusExecucao"] = false;
            $_execucao[$_action]["msg"] = $e->getMessage();
        }
    } break;

    case "save": {
        try {
            $p_tipoPublicacao = isset($post['_tipoDocumento']) ? intval($post['_tipoDocumento']) : 0;
            $p_titulo         = isset($post['_titulo']) ? wp_publicacoes_limpar_campo($post['_titulo']) : '';
            $p_resumo         = isset($post['_resumo']) ? wp_publicacoes_limpar_campo($post['_resumo'], true) : '';
            $p_dataInicio     = (!empty($post['_inicio'])) ? wp_publicacoes_limpar_campo($post['_inicio']) : null;
            $p_dataTermino    = (!empty($post['_termino'])) ? wp_publicacoes_limpar_campo($post['_termino']) : null;
            $p_publicacao     = isset($post['_id']) ? intval($post['_id']) : 0;

            if ($p_tipoPublicacao <= 0) {
                throw new \Exception("Campo TIPO PUBLICAÇÃO deve ser preenchido.");
            }

            if (strlen(trim($p_titulo)) === 0) {
                throw new \Exception("Campo TÍTULO deve ser preenchido.");
            }

            if (strlen(trim($p_resumo)) === 0) {
                throw new \Exception("Campo RESUMO deve ser preenchido.");
            }

            if ($p_publicacao <= 0) {
                throw new \Exception("Publicação não identificada.");
            }

            $resUpd = $wpdb->update(
                $publicacoes_table_name,
                array(
                    'tipo_documento_id' => $p_tipoPublicacao,
                    'titulo'            => $p_titulo,
                    'resumo'            => $p_resumo,
                    'data_inicio'       => $p_dataInicio,
                    'data_termino'      => $p_dataTermino
                ),
                array('id' => $p_publicacao),
                array('%d', '%s', '%s', '%s', '%s'),
                array('%d')
            );

            if ($resUpd === false) {
                wp_publicacoes_garantir_estrutura_tabelas();
                $wpdb->update(
                    $publicacoes_table_name,
                    array(
                        'tipo_documento_id' => $p_tipoPublicacao,
                        'titulo'            => urlencode($p_titulo),
                        'resumo'            => urlencode($p_resumo),
                        'data_inicio'       => $p_dataInicio,
                        'data_termino'      => $p_dataTermino
                    ),
                    array('id' => $p_publicacao),
                    array('%d', '%s', '%s', '%s', '%s'),
                    array('%d')
                );
            }

            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = true;
            $_execucao[$_action]["statusExecucao"] = true;
            $_execucao[$_action]["id"] = $p_publicacao;
            $_execucao[$_action]["msg"] = "Publicação atualizada com sucesso.";
        } catch (\Throwable $e) {
            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = false;
            $_execucao[$_action]["statusExecucao"] = false;
            $_execucao[$_action]["msg"] = $e->getMessage();
        }
    } break;

    case "edit": {
        try {
            $publicacao_id = isset($post['id']) ? intval($post['id']) : 0;
            if ($publicacao_id <= 0) {
                throw new \Exception("ID da publicação inválido.");
            }

            $query = "SELECT 
                    p.id,
                    p.titulo,
                    p.resumo,
                    DATE_FORMAT(p.data_inicio, '%Y-%m-%d') as dataInicio,
                    DATE_FORMAT(p.data_termino, '%Y-%m-%d') as dataTermino,
                    DATE_FORMAT(p._datahora, '%d/%m/%Y %H:%i:%s') as _datahora,
                    p.usuario_id,
                    p.tipo_documento_id,
                    td.nome as tipo_documento,
                    p.setor_id,
                    s.nome as setor,
                    p._status 
                FROM {$publicacoes_table_name} p 
                    JOIN {$publicacoes_table_name_tipodocumento} td ON p.tipo_documento_id = td.id 
                    JOIN {$publicacoes_table_name_setor} s ON p.setor_id = s.id 
                WHERE p._status = 1 AND p.id = " . intval($publicacao_id);

            $myrow = $wpdb->get_row($query);

            if (!$myrow) {
                throw new \Exception("Publicação não encontrada.");
            }

            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = true;
            $_execucao[$_action]["statusExecucao"] = true;
            $_execucao[$_action]["publicacao"] = array(
                '_id'               => $myrow->id,
                '_titulo'           => urldecode($myrow->titulo ?? ''),
                '_resumo'           => urldecode($myrow->resumo ?? ''),
                '_inicio'           => $myrow->dataInicio,
                '_termino'          => $myrow->dataTermino,
                '_usuario'          => $myrow->usuario_id,
                '_tipodocumento_id' => $myrow->tipo_documento_id,
                '_nomeSetor'        => urldecode($myrow->setor ?? '')
            );
        } catch (\Throwable $e) {
            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = false;
            $_execucao[$_action]["statusExecucao"] = false;
            $_execucao[$_action]["msg"] = $e->getMessage();
        }
    } break;

    case "edicao_datapublicacao": {
        try {
            $p_id = isset($post['_id']) ? intval($post['_id']) : 0;
            if ($p_id <= 0) {
                throw new \Exception("ID do arquivo publicado inválido.");
            }

            $rawDate = isset($post['tfPublicacao']) ? trim(urldecode($post['tfPublicacao'])) : '';

            $publicacao = null;
            if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $rawDate, $m)) {
                $publicacao = new \DateTime("{$m[3]}-{$m[2]}-{$m[1]}");
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
                $publicacao = new \DateTime($rawDate);
            } else {
                $publicacao = new \DateTime();
            }

            $wpdb->update(
                $publicacoes_table_name_publicados,
                array('_data_publicacao' => $publicacao->format('Y-m-d')),
                array('id' => $p_id),
                array('%s'),
                array('%d')
            );

            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = true;
            $_execucao[$_action]["statusExecucao"] = true;
            $_execucao[$_action]["novaData"] = $publicacao->format('d/m/Y');
            $_execucao[$_action]["id"] = $p_id;
            $_execucao[$_action]["msg"] = "Data atualizada com sucesso.";
        } catch (\Throwable $e) {
            $_execucao["tipoOperacao"] = $_action;
            $_execucao["status"] = false;
            $_execucao[$_action]["statusExecucao"] = false;
            $_execucao[$_action]["msg"] = $e->getMessage();
        }
    } break;

    case "buscar_publicacoes": {
        $filtros = array(
            'termo' => isset($post['termo']) ? sanitize_text_field($post['termo']) : '',
            'tipo'  => isset($post['tipo']) && is_numeric($post['tipo']) ? intval($post['tipo']) : '',
            'setor' => isset($post['setor']) && is_numeric($post['setor']) ? intval($post['setor']) : '',
            'ano'   => isset($post['ano']) && is_numeric($post['ano']) ? intval($post['ano']) : '',
            'page'  => isset($post['page']) && is_numeric($post['page']) ? intval($post['page']) : 1,
            'limit' => isset($post['limit']) && is_numeric($post['limit']) ? intval($post['limit']) : 10,
        );

        $resultado = \SEATI\Publicacoes\GetData::buscarPublicacoes($filtros);
        wp_publicacoes_send_json(array(
            'status' => true,
            'data'   => $resultado
        ));
    } break;

    case "wComboFacil": {
        $keyQuery = isset($post['idExec']) ? trim($post['idExec']) : '';
        $wvalor   = isset($post['wvalor']) ? trim($post['wvalor']) : '';

        switch ($keyQuery) {
            case 'tipoDocumento': {
                $query = "SELECT id, nome, _fluxo FROM {$publicacoes_table_name_tipodocumento} WHERE _status = 1 ORDER BY nome ASC";
                $myrows = $wpdb->get_results($query);

                $resultado = array();
                $dados = array();

                if (!empty($myrows)) {
                    $resultado['itens'] = true;
                    $x = 0;
                    foreach ($myrows as $item) {
                        $dados[$x]['text']       = urldecode($item->nome ?? '');
                        $dados[$x]['value']      = (int) $item->id;
                        $dados[$x]['fluxo']      = (int) $item->_fluxo;
                        $dados[$x]['selecionar'] = ($wvalor !== '' && (string)$item->id === (string)$wvalor) ? 'S' : 'N';
                        $x++;
                    }
                    $resultado['dados'] = $dados;
                }

                wp_publicacoes_send_json($resultado);
            } break;

            case 'publicacoesCadastradas': {
                $query = "SELECT DISTINCT p.id, p.titulo 
                          FROM {$publicacoes_table_name} p 
                          LEFT JOIN {$publicacoes_table_name_arquivos} wpa ON p.id = wpa.publicacao_id 
                          LEFT JOIN {$publicacoes_table_name_publicados} wpp ON wpa.id = wpp.arquivos_id 
                          WHERE wpa.id IS NOT NULL AND wpp.id IS NULL AND p._status = 1
                          ORDER BY p.id DESC";

                $myrows = $wpdb->get_results($query);

                $resultado = array();
                $dados = array();

                if (!empty($myrows)) {
                    $resultado['itens'] = true;
                    $x = 0;
                    foreach ($myrows as $item) {
                        $dados[$x]['text']  = urldecode($item->titulo ?? '');
                        $dados[$x]['value'] = (int) $item->id;
                        $x++;
                    }
                    $resultado['dados'] = $dados;
                }

                wp_publicacoes_send_json($resultado);
            } break;

            case 'arquivosPendentes': {
                $pub_val = intval($wvalor);
                $myrows = array();

                if ($pub_val > 0) {
                    $query = "SELECT wpa.id, wpa.nome_arquivo, wpa.nome_fisico, wpa.descricao, wpa.extensao, DATE_FORMAT(wpa._datahora, '%d/%m/%Y %H:%i') as datahora
                             FROM {$publicacoes_table_name_arquivos} wpa 
                             LEFT JOIN {$publicacoes_table_name_publicados} wpp ON wpa.id = wpp.arquivos_id 
                             WHERE wpa.id IS NOT NULL AND wpp.id IS NULL AND wpa._status = 1 AND wpa.publicacao_id = " . intval($pub_val) . "
                             ORDER BY wpa.id DESC";
                    $myrows = $wpdb->get_results($query);
                }

                $resultado = array();
                $dados = array();
                $upload_dir = wp_upload_dir();
                $base_arquivos_url = $upload_dir['baseurl'] . "/publicacoes/arquivos/";

                if (!empty($myrows)) {
                    $resultado['itens'] = true;
                    $x = 0;
                    foreach ($myrows as $item) {
                        $dados[$x]['text']        = urldecode($item->nome_arquivo ?? '');
                        $dados[$x]['value']       = (int) $item->id;
                        $dados[$x]['descricao']   = urldecode($item->descricao ?? '');
                        $dados[$x]['extensao']    = strtoupper($item->extensao ?? '');
                        $dados[$x]['datahora']    = $item->datahora ?? '';
                        $dados[$x]['nome_fisico'] = $item->nome_fisico ?? '';
                        $dados[$x]['url']         = !empty($item->nome_fisico) ? ($base_arquivos_url . $item->nome_fisico) : '';
                        $x++;
                    }
                    $resultado['dados'] = $dados;
                }

                wp_publicacoes_send_json($resultado);
            } break;
        }
    } break;
}

wp_publicacoes_send_json($_execucao);
