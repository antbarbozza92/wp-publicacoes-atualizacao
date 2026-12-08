<?php
namespace SEATI\Publicacoes;

if (!class_exists('\SEATI\Publicacoes\GetData')) {
class GetData
{
    public static $quantidade_itens_page = 10;

    /**
     * Retorna os tipos de documentos cadastrados.
     *
     * @param int|null $id
     * @return array
     */
    public static function getTipoDocumento($id = null)
    {
        global $wpdb;
        $table_tipodocumento = $wpdb->prefix . 'publicacoes_tipo_documento';

        if ($id !== null && is_numeric($id)) {
            $id = intval($id);
            $query = "SELECT id, nome, _status, _fluxo FROM {$table_tipodocumento} WHERE id = {$id} ORDER BY nome ASC";
        } else {
            $query = "SELECT id, nome, _status, _fluxo FROM {$table_tipodocumento} WHERE _status = 1 ORDER BY nome ASC";
        }

        $myrows = $wpdb->get_results($query);
        return is_array($myrows) ? $myrows : array();
    }

    /**
     * Retorna os setores cadastrados.
     *
     * @return array
     */
    public static function getSetores()
    {
        global $wpdb;
        $table_setor = $wpdb->prefix . 'publicacoes_setor';
        $query = "SELECT id, nome FROM {$table_setor} ORDER BY nome ASC";
        $myrows = $wpdb->get_results($query);
        return is_array($myrows) ? $myrows : array();
    }

    /**
     * Retorna os anos que possuem publicações registradas.
     *
     * @return array
     */
    public static function getAnosDisponiveis()
    {
        global $wpdb;
        $table_publicacoes = $wpdb->prefix . 'publicacoes';
        $table_publicados = $wpdb->prefix . 'publicacoes_publicados';
        $table_arquivos = $wpdb->prefix . 'publicacoes_arquivos';

        $query = "SELECT DISTINCT YEAR(COALESCE(wpp._data_publicacao, p._datahora)) as ano 
                  FROM {$table_publicacoes} p 
                  JOIN {$table_arquivos} wpa ON p.id = wpa.publicacao_id 
                  JOIN {$table_publicados} wpp ON wpa.id = wpp.arquivos_id 
                  WHERE p._status = 1 AND wpp.id IS NOT NULL 
                  ORDER BY ano DESC";

        $myrows = $wpdb->get_results($query);
        return is_array($myrows) ? $myrows : array();
    }

    /**
     * Retorna todas as publicações que possuem arquivos publicados.
     *
     * @param int $limit
     * @param int|null $tipoDocumento
     * @return array
     */
    public static function getUltimasPublicacoes($limit = 10, $tipoDocumento = null)
    {
        global $wpdb;
        $table_publicacoes      = $wpdb->prefix . 'publicacoes';
        $table_tipodocumento    = $wpdb->prefix . 'publicacoes_tipo_documento';
        $table_setor            = $wpdb->prefix . 'publicacoes_setor';
        $table_arquivos         = $wpdb->prefix . 'publicacoes_arquivos';
        $table_publicados       = $wpdb->prefix . 'publicacoes_publicados';

        $limit = max(1, intval($limit));

        $sql = "SELECT 
            p.id,
            p.titulo,
            p.resumo,
            DATE_FORMAT(p.data_inicio, '%d/%m/%Y') as dataInicio,
            DATE_FORMAT(p.data_termino, '%d/%m/%Y') as dataTermino,
            DATE_FORMAT(p._datahora, '%d/%m/%Y %H:%i:%s') as _datahora,
            p.usuario_id,
            p.tipo_documento_id,
            td.nome as tipo_documento,
            p.setor_id,
            s.nome as setor,
            p._status, 
            COALESCE(
                (SELECT MAX(wpp_sub._data_publicacao) 
                 FROM {$table_publicados} wpp_sub 
                 JOIN {$table_arquivos} wpa_sub ON wpa_sub.id = wpp_sub.arquivos_id 
                 WHERE wpa_sub.publicacao_id = p.id),
                p._datahora
            ) as ultima_publicacao
            FROM {$table_publicacoes} p 
                LEFT JOIN {$table_tipodocumento} td ON p.tipo_documento_id = td.id 
                LEFT JOIN {$table_setor} s ON p.setor_id = s.id
                JOIN {$table_arquivos} wpa ON p.id = wpa.publicacao_id
                JOIN {$table_publicados} wpp ON wpa.id = wpp.arquivos_id
            WHERE p._status = 1 AND wpp.id IS NOT NULL";

        if ($tipoDocumento !== null && is_numeric($tipoDocumento)) {
            $tipoDocInt = intval($tipoDocumento);
            $sql .= " AND td.id = {$tipoDocInt}";
        }

        $sql .= " GROUP BY p.id ORDER BY ultima_publicacao DESC, p.id DESC LIMIT {$limit}";

        $myrows = $wpdb->get_results($sql);
        return is_array($myrows) ? $myrows : array();
    }

    /**
     * Verifica de forma segura se a coluna downloads_count existe no banco
     * garantindo 100% de compatibilidade sem alteração de tabelas na migração.
     *
     * @return bool
     */
    public static function hasDownloadsCol()
    {
        static $hasCol = null;
        if ($hasCol === null) {
            global $wpdb;
            $table_publicados = $wpdb->prefix . 'publicacoes_publicados';
            $cols = $wpdb->get_col("DESC {$table_publicados}", 0);
            $hasCol = (!empty($cols) && in_array('downloads_count', $cols));
        }
        return $hasCol;
    }

    /**
     * Retorna os arquivos aprovados de uma publicação.
     *
     * @param int $publicacaoId
     * @return array
     */
    public static function getArquivosPublicados($publicacaoId)
    {
        global $wpdb;
        $publicacaoId = intval($publicacaoId);
        if ($publicacaoId <= 0) {
            return array();
        }

        $table_arquivos   = $wpdb->prefix . 'publicacoes_arquivos';
        $table_publicados = $wpdb->prefix . 'publicacoes_publicados';
        $downloadsColSql  = self::hasDownloadsCol() ? "COALESCE(wpp.downloads_count, 0) as downloads_count," : "0 as downloads_count,";

        $query = "SELECT 
            wpa.id as id, 
            wpa.publicacao_id as publicacao_id, 
            wpa.nome_arquivo as nome_arquivo, 
            wpa.nome_fisico as nome_fisico, 
            wpa.usuario_id as usuario_id, 
            wpa.descricao as descricao, 
            COALESCE(NULLIF(wpp.extensao, ''), wpa.extensao, 'pdf') as extensao, 
            COALESCE(wpp.tamanho, wpa.tamanho) as tamanho, 
            DATE_FORMAT(wpa._datahora, '%d/%m/%Y %H:%i') as _datahora, 
            
            wpp.id as publicado_id, 
            wpp.nome_fisico as arquivo_publicado,  
            wpp.rotulo_arquivo as rotulo_arquivo, 
            {$downloadsColSql}
            DATE_FORMAT(wpp._data_publicacao, '%d/%m/%Y') as data_publicacao,
            DATE_FORMAT(wpp._datahora, '%d/%m/%Y %H:%i') as data_cadastro
        FROM {$table_arquivos} wpa 
            JOIN {$table_publicados} wpp ON wpp.arquivos_id = wpa.id 
        WHERE wpa._status = 1 AND wpa.publicacao_id = {$publicacaoId} 
        ORDER BY wpp._data_publicacao DESC, wpp.id DESC";

        $myrows = $wpdb->get_results($query);
        return is_array($myrows) ? $myrows : array();
    }

    /**
     * Incrementa o contador de downloads de um arquivo publicado.
     *
     * @param int $arquivoPublicadoId
     * @return bool
     */
    public static function registrarDownload($arquivoPublicadoId)
    {
        global $wpdb;
        $arquivoPublicadoId = intval($arquivoPublicadoId);
        if ($arquivoPublicadoId <= 0) {
            return false;
        }

        if (self::hasDownloadsCol()) {
            $table_publicados = $wpdb->prefix . 'publicacoes_publicados';
            $updated = $wpdb->query(
                $wpdb->prepare(
                    "UPDATE {$table_publicados} SET downloads_count = COALESCE(downloads_count, 0) + 1 WHERE id = %d LIMIT 1",
                    $arquivoPublicadoId
                )
            );
            if ($updated === 0) {
                $wpdb->query(
                    $wpdb->prepare(
                        "UPDATE {$table_publicados} SET downloads_count = COALESCE(downloads_count, 0) + 1 WHERE arquivos_id = %d LIMIT 1",
                        $arquivoPublicadoId
                    )
                );
            }
        }
        return true;
    }

    /**
     * Busca avançada multi-critério com suporte a filtros em tempo real e paginação.
     *
     * @param array $filtros
     * @return array
     */
    public static function buscarPublicacoes($filtros = array())
    {
        global $wpdb;
        $table_publicacoes      = $wpdb->prefix . 'publicacoes';
        $table_tipodocumento    = $wpdb->prefix . 'publicacoes_tipo_documento';
        $table_setor            = $wpdb->prefix . 'publicacoes_setor';
        $table_arquivos         = $wpdb->prefix . 'publicacoes_arquivos';
        $table_publicados       = $wpdb->prefix . 'publicacoes_publicados';

        $limit = isset($filtros['limit']) && is_numeric($filtros['limit']) ? max(1, intval($filtros['limit'])) : 10;
        $page  = isset($filtros['page']) && is_numeric($filtros['page']) ? max(1, intval($filtros['page'])) : 1;

        $where = " WHERE p._status = 1 AND wpp.id IS NOT NULL ";

        // Filtro por termo de busca
        if (!empty($filtros['termo'])) {
            $termo = trim($filtros['termo']);
            $termoLike = $wpdb->esc_like($termo);
            $where .= " AND (p.titulo LIKE '%{$termoLike}%' OR p.resumo LIKE '%{$termoLike}%' OR wpp.rotulo_arquivo LIKE '%{$termoLike}%' OR wpp.nome_arquivo LIKE '%{$termoLike}%') ";
        }

        // Filtro por tipo de documento
        if (!empty($filtros['tipo']) && is_numeric($filtros['tipo'])) {
            $tipoInt = intval($filtros['tipo']);
            $where .= " AND td.id = {$tipoInt} ";
        }

        // Filtro por setor
        if (!empty($filtros['setor']) && is_numeric($filtros['setor'])) {
            $setorInt = intval($filtros['setor']);
            $where .= " AND s.id = {$setorInt} ";
        }

        // Filtro por ano
        if (!empty($filtros['ano']) && is_numeric($filtros['ano'])) {
            $anoInt = intval($filtros['ano']);
            $where .= " AND (YEAR(wpp._data_publicacao) = {$anoInt} OR (wpp._data_publicacao IS NULL AND YEAR(p._datahora) = {$anoInt})) ";
        }

        $countQuery = "SELECT COUNT(DISTINCT p.id) as total 
                       FROM {$table_publicacoes} p 
                       LEFT JOIN {$table_tipodocumento} td ON p.tipo_documento_id = td.id 
                       LEFT JOIN {$table_setor} s ON p.setor_id = s.id
                       JOIN {$table_arquivos} wpa ON p.id = wpa.publicacao_id
                       JOIN {$table_publicados} wpp ON wpa.id = wpp.arquivos_id
                       {$where}";

        $countRow = $wpdb->get_row($countQuery);
        $total = !empty($countRow) ? intval($countRow->total) : 0;
        $total_pages = max(1, ceil($total / $limit));

        if ($page > $total_pages) {
            $page = $total_pages;
        }

        $offset = ($page - 1) * $limit;

        $query = "SELECT 
            p.id,
            p.titulo,
            p.resumo,
            DATE_FORMAT(p.data_inicio, '%d/%m/%Y') as dataInicio,
            DATE_FORMAT(p.data_termino, '%d/%m/%Y') as dataTermino,
            DATE_FORMAT(p._datahora, '%d/%m/%Y %H:%i:%s') as _datahora,
            p.usuario_id,
            p.tipo_documento_id,
            td.nome as tipo_documento,
            p.setor_id,
            s.nome as setor,
            p._status,
            COALESCE(MAX(wpp._data_publicacao), p._datahora) as ultima_publicacao
            FROM {$table_publicacoes} p 
                LEFT JOIN {$table_tipodocumento} td ON p.tipo_documento_id = td.id 
                LEFT JOIN {$table_setor} s ON p.setor_id = s.id
                JOIN {$table_arquivos} wpa ON p.id = wpa.publicacao_id
                JOIN {$table_publicados} wpp ON wpa.id = wpp.arquivos_id
            {$where}
            GROUP BY p.id
            ORDER BY ultima_publicacao DESC, p.id DESC
            LIMIT {$offset}, {$limit}";

        $myrows = $wpdb->get_results($query);

        $itensFormatados = array();
        if (!empty($myrows)) {
            foreach ($myrows as $row) {
                $arquivos = self::getArquivosPublicados($row->id);
                $itensFormatados[] = (object) array(
                    'id'               => (int) $row->id,
                    'titulo'           => urldecode($row->titulo ?? ''),
                    'resumo'           => urldecode($row->resumo ?? ''),
                    'dataInicio'       => $row->dataInicio,
                    'dataTermino'      => $row->dataTermino,
                    '_datahora'        => $row->_datahora,
                    'tipo_documento'   => urldecode($row->tipo_documento ?? ''),
                    'tipo_documento_id'=> (int) $row->tipo_documento_id,
                    'setor'            => urldecode($row->setor ?? ''),
                    'setor_id'         => (int) $row->setor_id,
                    'arquivos'         => $arquivos
                );
            }
        }

        return array(
            'total'       => $total,
            'page'        => $page,
            'total_pages' => $total_pages,
            'limit'       => $limit,
            'itens'       => $itensFormatados
        );
    }

    /**
     * Retorna publicações filtradas por tipo de documento com suporte a paginação.
     *
     * @param int|null $tipo
     * @param int|null $pg
     * @return array
     */
    public static function getPublicacoesByTipoDocumento($tipo = null, $pg = null)
    {
        $filtros = array(
            'tipo'  => $tipo,
            'page'  => $pg,
            'limit' => self::$quantidade_itens_page
        );

        $busca = self::buscarPublicacoes($filtros);

        $lnkCategoria = ($tipo !== null && is_numeric($tipo)) ? 'td=' . intval($tipo) : '';
        $page = $busca['page'];
        $qtdPages = $busca['total_pages'];

        if ($page == 1) {
            $lnkAnterior = '?' . $lnkCategoria;
            $lnkProximo  = '?pg=' . ($page + 1) . ($lnkCategoria ? '&' . $lnkCategoria : '');
        } else {
            $lnkAnterior = '?pg=' . ($page - 1) . ($lnkCategoria ? '&' . $lnkCategoria : '');
            $lnkProximo  = '?pg=' . ($page + 1) . ($lnkCategoria ? '&' . $lnkCategoria : '');
        }

        if ($page >= $qtdPages) {
            $lnkProximo = '?' . $lnkCategoria;
        }

        return array(
            'total'          => $busca['total'],
            'page'           => $busca['page'],
            'total_pages'    => $busca['total_pages'],
            'link_anterior'  => $lnkAnterior,
            'link_posterior' => $lnkProximo,
            'dados'          => $busca['itens']
        );
    }

    /**
     * Retorna uma única publicação com seus dados completos.
     *
     * @param int $id
     * @return object|null
     */
    public static function getPublicacao($id)
    {
        global $wpdb;
        $id = intval($id);
        if ($id <= 0) {
            return null;
        }

        $table_publicacoes      = $wpdb->prefix . 'publicacoes';
        $table_tipodocumento    = $wpdb->prefix . 'publicacoes_tipo_documento';
        $table_setor            = $wpdb->prefix . 'publicacoes_setor';
        $table_arquivos         = $wpdb->prefix . 'publicacoes_arquivos';
        $table_publicados       = $wpdb->prefix . 'publicacoes_publicados';

        $query = "SELECT DISTINCT
            p.id,
            p.titulo,
            p.resumo,
            DATE_FORMAT(p.data_inicio, '%d/%m/%Y') as dataInicio,
            DATE_FORMAT(p.data_termino, '%d/%m/%Y') as dataTermino,
            DATE_FORMAT(p._datahora, '%d/%m/%Y %H:%i:%s') as _datahora,
            p.usuario_id,
            p.tipo_documento_id,
            td.nome as tipo_documento,
            p.setor_id,
            s.nome as setor,
            p._status 
        FROM {$table_publicacoes} p 
            LEFT JOIN {$table_tipodocumento} td ON p.tipo_documento_id = td.id 
            LEFT JOIN {$table_setor} s ON p.setor_id = s.id
            JOIN {$table_arquivos} wpa ON p.id = wpa.publicacao_id
            JOIN {$table_publicados} wpp ON wpa.id = wpp.arquivos_id
        WHERE p._status = 1 AND wpp.id IS NOT NULL AND p.id = {$id}";

        $myrows = $wpdb->get_results($query);

        if (!empty($myrows) && is_array($myrows)) {
            return $myrows[0];
        }

        return null;
    }

    /**
     * Dispara e-mails automáticos do fluxo de publicação.
     *
     * @param string $tipo ('pendente' ou 'aprovado')
     * @param array $dados
     * @return bool
     */
    public static function enviarNotificacaoEmail($tipo, $dados = array())
    {
        $site_name = get_bloginfo('name');
        $admin_email = get_option('admin_email');

        $headers = array('Content-Type: text/html; charset=UTF-8');

        if ($tipo === 'pendente') {
            // Notificar administradores que há publicação/arquivo para aprovar
            $users = get_users(array('role__in' => array('administrator', 'user-admpub')));
            $emails = array();
            foreach ($users as $user) {
                if (!empty($user->user_email)) {
                    $emails[] = $user->user_email;
                }
            }

            if (empty($emails)) {
                $emails[] = $admin_email;
            }

            $tituloPub = !empty($dados['titulo']) ? urldecode($dados['titulo']) : 'Nova Publicação';
            $setor = !empty($dados['setor']) ? urldecode($dados['setor']) : 'Geral';
            $assunto = "[{$site_name}] Nova publicação aguardando aprovação: {$tituloPub}";

            $mensagem = "
                <p>Olá,</p>
                <p>Uma nova publicação foi submetida e está <strong>aguardando análise/aprovação</strong> no portal:</p>
                <ul>
                    <li><strong>Título:</strong> " . esc_html($tituloPub) . "</li>
                    <li><strong>Setor:</strong> " . esc_html($setor) . "</li>
                    <li><strong>Data:</strong> " . date('d/m/Y H:i') . "</li>
                </ul>
                <p>Acesse o painel administrativo do WordPress para revisar e publicar o documento.</p>
                <hr>
                <p><small>Mensagem automática do sistema de publicações - {$site_name}.</small></p>
            ";

            return wp_mail($emails, $assunto, $mensagem, $headers);
        }

        if ($tipo === 'aprovado') {
            // Notificar autor que sua publicação foi aprovada
            $usuarioId = isset($dados['usuario_id']) ? intval($dados['usuario_id']) : 0;
            $autor = get_userdata($usuarioId);

            if ($autor && !empty($autor->user_email)) {
                $tituloPub = !empty($dados['titulo']) ? urldecode($dados['titulo']) : 'Publicação';
                $assunto = "[{$site_name}] Publicação Aprovada: {$tituloPub}";

                $mensagem = "
                    <p>Olá " . esc_html($autor->display_name ?: $autor->user_login) . ",</p>
                    <p>Sua publicação foi <strong>aprovada e publicada com sucesso</strong> no portal:</p>
                    <ul>
                        <li><strong>Título:</strong> " . esc_html($tituloPub) . "</li>
                        <li><strong>Data de Publicação:</strong> " . esc_html($dados['data_publicacao'] ?? date('d/m/Y')) . "</li>
                    </ul>
                    <p>O documento já está disponível para consulta pública.</p>
                    <hr>
                    <p><small>Mensagem automática do sistema de publicações - {$site_name}.</small></p>
                ";

                return wp_mail($autor->user_email, $assunto, $mensagem, $headers);
            }
        }

        return false;
    }
}
}
