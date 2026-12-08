<div class="row">
    <div class="col-lg-8 col-md-7 mb-3">
        <!-- Publicações CADASTRADAS -->
        <div class='panel panel-default'>
            <div class='card-header'>
                <h3 class='panel-title'><strong>PUBLICAÇÕES CADASTRADAS</strong></h3>
            </div>
            <div class='card-body'>
            
                <?php
                    $upload_dir = wp_upload_dir();
                    $meses = array(1 => "Janeiro", 2 => "Fevereiro", 3 => "Março", 4 => "Abril", 5 => "Maio", 6 => "Junho", 7 => "Julho", 8 => "Agosto", 9 => "Setembro", 10 => "Outubro", 11 => "Novembro", 12 => "Dezembro");

                    $limit_por_pagina = 20;
                    $param = array();

                    $user_roles = (array) ($current_user->roles ?? array());
                    $is_admin = in_array('administrator', $user_roles) || current_user_can('manage_options');
                    $is_admpub = in_array('user-admpub', $user_roles) || current_user_can('approve_publicacoes');
                    $can_manage_all = $is_admin || $is_admpub;
                    $user_setor_id = isset($setor->id) ? intval($setor->id) : 0;

                    // Parâmetros do filtro
                    $flt_ano    = isset($_GET['ano']) && trim($_GET['ano']) !== '' ? intval($_GET['ano']) : '';
                    $flt_tipo   = isset($_GET['tipo']) && trim($_GET['tipo']) !== '' ? intval($_GET['tipo']) : '';
                    $flt_setor  = isset($_GET['setor']) && trim($_GET['setor']) !== '' ? intval($_GET['setor']) : '';
                    $flt_status = isset($_GET['status_pub']) ? sanitize_text_field($_GET['status_pub']) : '';
                    $flt_busca  = isset($_GET['busca']) ? sanitize_text_field(wp_unslash($_GET['busca'])) : '';

                    if ($flt_ano !== '') {
                        $param[] = " AND YEAR(p._datahora) = " . intval($flt_ano);
                    }
                    if ($flt_tipo !== '') {
                        $param[] = " AND p.tipo_documento_id = " . intval($flt_tipo);
                    }
                    if ($can_manage_all && $flt_setor !== '') {
                        $param[] = " AND p.setor_id = " . intval($flt_setor);
                    }
                    if ($flt_status === 'publicado') {
                        $param[] = " AND EXISTS (SELECT 1 FROM {$publicacoes_table_name_arquivos} wpa_f JOIN {$publicacoes_table_name_publicados} wpp_f ON wpp_f.arquivos_id = wpa_f.id WHERE wpa_f.publicacao_id = p.id AND wpa_f._status = 1)";
                    } elseif ($flt_status === 'pendente') {
                        $param[] = " AND NOT EXISTS (SELECT 1 FROM {$publicacoes_table_name_arquivos} wpa_f JOIN {$publicacoes_table_name_publicados} wpp_f ON wpp_f.arquivos_id = wpa_f.id WHERE wpa_f.publicacao_id = p.id AND wpa_f._status = 1)";
                    }
                    if ($flt_busca !== '') {
                        $like_busca = '%' . $wpdb->esc_like($flt_busca) . '%';
                        $like_busca_enc = '%' . $wpdb->esc_like(urlencode($flt_busca)) . '%';
                        $param[] = $wpdb->prepare(" AND (p.titulo LIKE %s OR p.resumo LIKE %s OR p.titulo LIKE %s OR p.resumo LIKE %s)", $like_busca, $like_busca, $like_busca_enc, $like_busca_enc);
                    }

                    $tiposDocFiltro = \SEATI\Publicacoes\GetData::getTipoDocumento();
                    $todosSetoresFiltro = $wpdb->get_results("SELECT id, nome FROM {$publicacoes_table_name_setor} ORDER BY nome ASC");

                    if ($can_manage_all) {
                        $listaAno = $wpdb->get_results("SELECT DISTINCT YEAR(_datahora) as ano FROM {$publicacoes_table_name} WHERE _status = 1 AND _datahora IS NOT NULL ORDER BY ano DESC");
                        $queryQtdReg = "SELECT count(p.id) as qtd FROM {$publicacoes_table_name} p WHERE p._status = 1 ";
                    } else {
                        $listaAno = $wpdb->get_results("SELECT DISTINCT YEAR(_datahora) as ano FROM {$publicacoes_table_name} WHERE _status = 1 AND setor_id = {$user_setor_id} AND _datahora IS NOT NULL ORDER BY ano DESC");
                        $queryQtdReg = "SELECT count(p.id) as qtd FROM {$publicacoes_table_name} p WHERE p._status = 1 AND p.setor_id = {$user_setor_id} ";
                    }

                    if (!empty($param)) {
                        $queryQtdReg .= implode(" ", $param);
                    }

                    $countResult = $wpdb->get_results($queryQtdReg);
                    $qtdRegistros = (!empty($countResult) && isset($countResult[0]->qtd)) ? intval($countResult[0]->qtd) : 0;

                    $qtdPages = ($limit_por_pagina > 0) ? ceil($qtdRegistros / $limit_por_pagina) : 1;
                    $qtdPages = max(1, intval($qtdPages));

                    $page = (isset($_GET['pg']) && is_numeric($_GET['pg'])) ? max(1, intval($_GET['pg'])) : 1;
                    if ($page > $qtdPages) {
                        $page = $qtdPages;
                    }

                    if ($page == 1) {
                        $registroInicial = 0;
                        $lnkAnterior = "";
                        $lnkProximo = "&pg=" . ($page + 1);
                    } else {
                        $registroInicial = (($page - 1) * $limit_por_pagina);
                        $lnkAnterior = "&pg=" . ($page - 1);
                        $lnkProximo  = "&pg=" . ($page + 1);
                    }

                    if ($page >= $qtdPages) {
                        $lnkProximo = "";
                    }

                    $qS = $_GET;
                    unset($qS['pg']);
                    $qS = http_build_query($qS);
                    $temFiltroAtivo = ($flt_ano !== '' || $flt_tipo !== '' || $flt_setor !== '' || $flt_status !== '' || $flt_busca !== '');
                ?>

                <!-- FILTRO COMPLETO -->
                <div class="card p-3 mb-3 wp-pub-admin-filters" style="margin-top:0px; max-width: none; background-color: #f8fafc; border: 1px solid #e2e8f0;">
                    <form id="formFiltroPublicacoesAdmin" class="m-0">
                        <div class="row align-items-end">
                            <div class="col-md-2 col-sm-6 mb-2">
                                <label for="fltAno">Ano:</label>
                                <select id="fltAno" name="fltAno" data-qs="<?php echo esc_attr($qS); ?>" class="form-control">
                                    <option value="">Todos os Anos</option>
                                    <?php
                                        if (!empty($listaAno)) {
                                            foreach ($listaAno as $itemAno) {
                                                if (empty($itemAno->ano)) continue;
                                                $ano = esc_attr($itemAno->ano);
                                                $selected = ((string)$flt_ano === (string)$ano) ? ' selected="selected"' : '';
                                                echo "<option value='{$ano}'{$selected}>{$ano}</option>";
                                            }
                                        }
                                    ?>
                                </select>
                            </div>

                            <div class="col-md-3 col-sm-6 mb-2">
                                <label for="fltTipo">Tipo de Publicação:</label>
                                <select id="fltTipo" name="fltTipo" data-qs="<?php echo esc_attr($qS); ?>" class="form-control">
                                    <option value="">Todos os Tipos</option>
                                    <?php
                                        if (!empty($tiposDocFiltro)) {
                                            foreach ($tiposDocFiltro as $tDoc) {
                                                $tId = esc_attr($tDoc->id);
                                                $tNome = esc_html(urldecode($tDoc->nome ?? ''));
                                                $selected = ((string)$flt_tipo === (string)$tId) ? ' selected="selected"' : '';
                                                echo "<option value='{$tId}'{$selected}>{$tNome}</option>";
                                            }
                                        }
                                    ?>
                                </select>
                            </div>

                            <?php if ($can_manage_all) : ?>
                            <div class="col-md-3 col-sm-6 mb-2">
                                <label for="fltSetor">Setor:</label>
                                <select id="fltSetor" name="fltSetor" data-qs="<?php echo esc_attr($qS); ?>" class="form-control">
                                    <option value="">Todos os Setores</option>
                                    <?php
                                        if (!empty($todosSetoresFiltro)) {
                                            foreach ($todosSetoresFiltro as $sItem) {
                                                $sId = esc_attr($sItem->id);
                                                $sNome = esc_html(urldecode($sItem->nome ?? ''));
                                                $selected = ((string)$flt_setor === (string)$sId) ? ' selected="selected"' : '';
                                                echo "<option value='{$sId}'{$selected}>{$sNome}</option>";
                                            }
                                        }
                                    ?>
                                </select>
                            </div>
                            <?php endif; ?>

                            <div class="col-md-2 col-sm-6 mb-2">
                                <label for="fltStatus">Status:</label>
                                <select id="fltStatus" name="fltStatus" data-qs="<?php echo esc_attr($qS); ?>" class="form-control">
                                    <option value="">Todos</option>
                                    <option value="publicado" <?php selected($flt_status, 'publicado'); ?>>Publicado</option>
                                    <option value="pendente" <?php selected($flt_status, 'pendente'); ?>>Pendente</option>
                                </select>
                            </div>

                            <div class="col-md-2 col-sm-12 mb-2 text-center">
                                <label>Registros:</label>
                                <div class="badge badge-primary px-3 py-2" style="font-size: 15px; display: inline-block;"><?php echo $qtdRegistros; ?></div>
                            </div>
                        </div>

                        <div class="row align-items-center mt-2 pt-2" style="border-top: 1px solid #e2e8f0;">
                            <div class="col-md-7 col-sm-12 mb-2 mb-md-0">
                                <div class="input-group">
                                    <input type="text" id="fltBusca" name="fltBusca" class="form-control" placeholder="Buscar por título, número ou resumo da publicação..." value="<?php echo esc_attr($flt_busca); ?>">
                                    <div class="input-group-append">
                                        <button type="submit" id="btnFiltrarBuscaAdmin" class="btn btn-primary btn-sm px-3">
                                            <i class="fas fa-search"></i> Filtrar
                                        </button>
                                        <?php if ($temFiltroAtivo) : ?>
                                            <button type="button" id="btnLimparFiltrosAdmin" class="btn btn-outline-secondary btn-sm px-3" title="Limpar todos os filtros">
                                                <i class="fas fa-times"></i> Limpar
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-5 col-sm-12 d-flex justify-content-md-end justify-content-center">
                                <nav aria-label="Page navigation" class="m-0">
                                    <ul class="pagination m-0">
                                        <li class='page-item <?php echo empty($lnkAnterior) ? "disabled" : ""; ?>'>
                                            <a class='page-link' href="<?php echo !empty($lnkAnterior) ? '?' . esc_attr($qS . $lnkAnterior) : '#'; ?>" aria-label="Previous">
                                                <span aria-hidden="true">&laquo; Anterior</span>
                                            </a>
                                        </li>
                                        <li class='page-item disabled'><span class='page-link text-dark font-weight-bold'><?php echo "Pág. {$page} de {$qtdPages}"; ?></span></li>
                                        <li class='page-item <?php echo empty($lnkProximo) ? "disabled" : ""; ?>'>
                                            <a class='page-link' href="<?php echo !empty($lnkProximo) ? '?' . esc_attr($qS . $lnkProximo) : '#'; ?>" aria-label="Next">
                                                <span aria-hidden="true">Próxima &raquo;</span>
                                            </a>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    </form>
                </div>

                <?php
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
                        td._fluxo as fluxo,
                        p.setor_id,
                        s.nome as setor,
                        p._status 
                        FROM {$publicacoes_table_name} p 
                            JOIN {$publicacoes_table_name_tipodocumento} td ON p.tipo_documento_id = td.id 
                            JOIN {$publicacoes_table_name_setor} s ON p.setor_id = s.id ";
                    
                    if ($can_manage_all) {
                        $query .= " WHERE p._status = 1 ";
                    } else {
                        $query .= " WHERE p._status = 1 AND s.id = {$user_setor_id} ";
                    }

                    if (!empty($param)) {
                        $query .= implode(" ", $param);
                    }
                
                    $query .= " ORDER BY p._datahora DESC LIMIT {$registroInicial}, {$limit_por_pagina}";

                    $myrows = $wpdb->get_results($query);

                    if (empty($myrows)) {
                        echo "<div class='alert alert-primary' style='margin-top: 20px' role='alert'>Nenhum registro cadastrado.</div>";
                    } else {
                        $downloadsColSqlAdmin = \SEATI\Publicacoes\GetData::hasDownloadsCol()
                            ? "COALESCE(wpp.downloads_count, 0) as downloads_count,"
                            : "0 as downloads_count,";

                        foreach ($myrows as $dados) {
                            $dados_id = intval($dados->id);
                            $sql = "SELECT 
                                    wpa.id as id, 
                                    wpa.publicacao_id as publicacao_id, 
                                    wpa.nome_arquivo as nome_arquivo, 
                                    wpa.nome_fisico as nome_fisico, 
                                    wpa.usuario_id as usuario_id, 
                                    wpa.descricao as descricao, 
                                    wpa.extensao as extensao, 
                                    wpa.tamanho as tamanho, 
                                    DATE_FORMAT(wpa._datahora, '%d/%m/%Y %H:%i') as _datahora, 
                                    wpp.id as publicado_id, 
                                    wpp.rotulo_arquivo as label, 
                                    wpp.nome_fisico as arquivo_publicado, 
                                    {$downloadsColSqlAdmin}
                                    DATE_FORMAT(wpp._data_publicacao, '%d/%m/%Y') as data_publicacao, 
                                    DATE_FORMAT(wpp._datahora, '%d/%m/%Y %H:%i') as data_cadastro 
                                FROM {$publicacoes_table_name_arquivos} wpa 
                                    LEFT JOIN {$publicacoes_table_name_publicados} wpp ON wpp.arquivos_id = wpa.id 
                                WHERE wpa._status = 1 AND wpa.publicacao_id = {$dados_id} 
                                ORDER BY wpa._datahora ASC";

                            $myFiles = $wpdb->get_results($sql);
                            $htmlArquivos = "";
                            $strCol = array();
                            $statusPublicacao = false;
                            $temArquivoPendente = false;

                            if (!empty($myFiles)) {
                                foreach ($myFiles as $arquivo) {
                                    $usuario = get_userdata($arquivo->usuario_id);
                                    $nome_autor = ($usuario && isset($usuario->first_name) && !empty($usuario->first_name)) ? $usuario->first_name : (($usuario && isset($usuario->user_login)) ? $usuario->user_login : 'Sistema');

                                    $tamanhoArquivo = number_format(($arquivo->tamanho ?? 0) / 1048576, 2) . ' MB';

                                    $arquivoPublicado = "";
                                    if ($arquivo->publicado_id != null) {
                                        $statusPublicacao = true;
                                        $arquivoPublicado = "                                    
                                            <div class='row'>
                                                <div class='col p-0'>
                                                    <div class='form-row text-left' style='padding-top: 20px !important; height: 70px;'>
                                                        <small style='position: absolute; left: 5px; top: 2px;'>PUBLICADO</small>
                                                        <div class='col-4' style='text-align: right;'>
                                                            <button type='button' class='btn btn-primary btn-sm btn-editar-data-publicacao' title='Editar data de publicação' data-arquivo='" . esc_attr($arquivo->publicado_id) . "'><span class='fas fa-calendar-alt'></span></button>
                                                            <a href='" . esc_url($upload_dir['baseurl'] . "/publicacoes/publicados/" . $arquivo->arquivo_publicado) . "' title='Download Arquivo Publicado' target='_blank'>
                                                                <button type='button' class='btn btn-sm btn-info m-1'><i class='fas fa-file-pdf'></i></button>
                                                            </a>
                                                        </div>
                                                        <div class='col-8'>
                                                            <p><small>Cadastro: <strong>" . esc_html($arquivo->data_cadastro) . "</strong></small> <br>
                                                            <small>Publicação: <strong>" . esc_html($arquivo->data_publicacao) . "</strong></small><br>
                                                            <span class='badge badge-secondary' title='Downloads realizados'><i class='fas fa-download'></i> <span class='wp-pub-admin-download-count' data-publicado-id='" . esc_attr($arquivo->publicado_id) . "'>" . intval($arquivo->downloads_count ?? 0) . "</span> downloads</span></p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        ";
                                    } else {
                                        $temArquivoPendente = true;
                                    }

                                    $downLinkArquivo = '';
                                    if ($dados->fluxo == 1) {
                                        $downLinkArquivo = "<a href='" . esc_url($upload_dir['baseurl'] . "/publicacoes/arquivos/" . $arquivo->nome_fisico) . "' title='Download Arquivo' target='_blank'><button type='button' class='btn btn-sm btn-info'><i class='fas fa-file-download'></i></button></a>";
                                    }

                                    $rawLabel = !empty($arquivo->label) ? urldecode($arquivo->label) : '';
                                    $rawNomeArq = !empty($arquivo->nome_arquivo) ? urldecode($arquivo->nome_arquivo) : '';

                                    if (!empty($rawLabel)) {
                                        $titNomeArquivo = "<strong title='RÓTULO DO ARQUIVO'>" . esc_html($rawLabel) . "</strong><br><small title='NOME DO ARQUIVO'>" . esc_html($rawNomeArq) . "</small>";
                                    } else {
                                        $titNomeArquivo = "<strong title='NOME DO ARQUIVO'>" . esc_html($rawNomeArq) . "</strong>";
                                    }

                                    $strCol[] = "
                                    <div class='card p-0' style='max-width: none;'>
                                        <div class='card-header'>
                                            <div class='row'>
                                                <div class='col-md-8'>{$titNomeArquivo}</div>
                                                <div class='col-md-4 text-right'>
                                                    {$downLinkArquivo}
                                                    <button type='button' class='btn btn-danger btn-sm btn-remover-arquivo' data-arquivo='" . esc_attr($arquivo->id) . "'><i class='fas fa-trash-alt'></i></button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class='card-body' style='min-height: 100px;'>
                                            <div class='row'>
                                                <div class='col p-0'>
                                                    <div class='form-group p-2 m-0 text-center' style='padding-top: 20px !important; position: relative; height: 50px;'>
                                                        <small style='position: absolute; left: 5px; top: 2px;'>EXTENSÃO</small><small>" . esc_html($arquivo->extensao) . "</small>
                                                    </div>
                                                </div>
                                                <div class='col p-0'>
                                                    <div class='form-group p-2 m-0 text-center' style='padding-top: 20px !important; position: relative; height: 50px;'>
                                                        <small style='position: absolute; left: 5px; top: 2px;'>TAMANHO</small><small>{$tamanhoArquivo}</small>
                                                    </div>
                                                </div>
                                            </div>
                                            {$arquivoPublicado}
                                            <span class='label label-primary' style='position: absolute; left: 5px; bottom: 2px; font-size:12px; line-height: 12px;'><small>por: <strong>" . esc_html($nome_autor) . "</strong> em <strong>" . esc_html($arquivo->_datahora) . "</strong></small></span>
                                        </div>
                                    </div>
                                    ";
                                }
                            }

                            $maxColunas = 3;
                            $col = 0;
                            $htmlArquivos .= "<div class='row'>";
                            foreach ($strCol as $card) {
                                $htmlArquivos .= "<div class='col-4'>{$card}</div>";
                                $col++;
                                if ($col == $maxColunas) {
                                    $htmlArquivos .= "</div><div class='row'>";
                                    $col = 0;
                                }
                            }
                            $htmlArquivos .= "</div>";

                            $dono = get_userdata($dados->usuario_id);
                            $nome_dono = ($dono && isset($dono->user_login)) ? $dono->user_login : 'Sistema';

                            $strStatus = $statusPublicacao 
                                ? "<span class='badge badge-success'>PUBLICADO</span>" 
                                : "<span class='badge badge-danger'>PENDENTE DE ANÁLISE</span>";

                            $strPeriodo = ($dados->tipo_documento === "EDITAIS") 
                                ? "<p title='Período' style='cursor: default;'>Período: " . esc_html($dados->dataInicio) . " a " . esc_html($dados->dataTermino) . ".</p>" 
                                : "";

                            $pode_editar = ($can_manage_all || ($current_user->ID == $dados->usuario_id));

                            $titulo_decodificado = urldecode($dados->titulo ?? '');
                            $resumo_decodificado = urldecode($dados->resumo ?? '');

                            if ($pode_editar) {
                                $btnAprovarRapido = ($temArquivoPendente && ($is_admpub || $is_admin))
                                    ? "<button type='button' class='btn btn-success btn-atalho-aprovar' title='Selecionar para Aprovar Publicação' data-publicacao='" . esc_attr($dados->id) . "'><i class='fas fa-check-circle'></i> Aprovar</button> "
                                    : "";
                                $btnUploadAvulso = ($dados->fluxo == 1) 
                                    ? "<button type='button' class='btn btn-primary btn-upload-arquivo' title='Enviar arquivo' data-nome-publicacao='" . esc_attr($titulo_decodificado) . "' data-publicacao='" . esc_attr($dados->id) . "'><i class='fas fa-save'></i></button>" 
                                    : "";
                                $btnEdicao = "<button type='button' class='btn btn-primary btn-editar-publicacao' title='Editar' data-publicacao='" . esc_attr($dados->id) . "'><i class='fas fa-edit'></i></button>";
                                $btnRemover = "<button type='button' class='btn btn-danger btn-remover-publicacao' title='Remover' data-publicacao='" . esc_attr($dados->id) . "'><i class='fas fa-trash-alt'></i></button>";
                            } else {
                                $btnAprovarRapido = "";
                                $btnUploadAvulso = "";
                                $btnEdicao = "";
                                $btnRemover = "";
                            }

                            echo "
                                <div class='card p-0 mb-2' style='max-width: none;'>
                                    <div class='card-header'>
                                        <div class='row align-items-center'>
                                            <div class='col-md-8' style='cursor: pointer; word-wrap: break-word; overflow-wrap: break-word;' data-toggle='collapse' data-target='#cardDetailPublicacao_{$dados->id}'>
                                                <i class='fas fa-chevron-right'></i> &nbsp; <strong>" . esc_html($titulo_decodificado) . " 
                                                <br>
                                                <span class='badge badge-primary' style='cursor: default;' title='Tipo de documento'>" . esc_html(urldecode($dados->tipo_documento ?? '')) . "</span>
                                                <span class='badge badge-primary' style='cursor: default;' title='Setor'>" . esc_html(urldecode($dados->setor ?? '')) . "</span></strong>
                                                {$strStatus} - <small style='cursor: default;' title='Data de cadastro'>" . esc_html($dados->_datahora) . " por: <strong>" . esc_html($nome_dono) . "</strong></small>
                                            </div>
                                            <div class='col-md-4 text-right'>
                                                {$btnAprovarRapido}
                                                {$btnUploadAvulso}
                                                {$btnEdicao}
                                                {$btnRemover}
                                            </div>
                                        </div>
                                    </div>
                                    <div id='cardDetailPublicacao_{$dados->id}' class='card-body collapse'>
                                        <p title='Resumo' style='cursor: default;'>" . nl2br(esc_html($resumo_decodificado)) . "</p>
                                        {$strPeriodo}
                                        <p class='m-0' style='border-bottom: 1px solid #ccccccc7;'><strong>Arquivos:</strong> {$htmlArquivos}</p>
                                    </div>
                                </div>
                            ";
                        }
                    }
                ?>

                <!-- TELA MODAL DE UPLOAD ARQUIVO AVULSO -->
                <div id="modAddArquivoAvulso" class="modal fade">
                    <form class="form-horizontal" enctype="multipart/form-data" role="form">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <div class="col"><h5 class="modal-title">Adicionar arquivo</h5></div>
                                    <div class="col-1 align-middle"><button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Fechar</span></button></div>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="_action" value="upload_arquivo" />
                                    <input type="hidden" name="_id" id="modal_upload_publicacao_id" value="" />
                                    <input type="hidden" name="_usuario" value="<?php echo esc_attr($current_user->ID); ?>" />
                                    <div class="row">
                                        <div class="col-md-10">
                                            <div class="form-group">
                                                <label class="col-sm-4 control-label"><small>PUBLICAÇÃO:</small></label>
                                                <div id="nome-publicacao-arquivo" class="col-sm-8" style="font-weight:bold;"></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="descricao-arquivo-avulso" class="row">
                                        <div class="col">
                                            <div class="form-group">
                                                <label for="arquivo-avulso-descricao" class="col-sm-4 control-label"><small>DESCRIÇÃO:</small></label>
                                                <div class="col">
                                                    <textarea class="form-control" id="arquivo-avulso-descricao" name="arquivo-avulso-descricao" placeholder="Descrição do arquivo enviado" required></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-xs-12 col-md-12">
                                            <div class="form-group">
                                                <label for="arquivo-avulso-file" class="col control-label"><small>ARQUIVO:</small><br><span class="badge badge-info">PERMITIDO ARQUIVOS: DOC, DOCX, ODT E PDF</span></label>
                                                <div class="col">
                                                    <div class="row">
                                                        <div class="col"><input type="file" class="form-control" required name="arquivo-avulso-file" id="arquivo-avulso-file" placeholder="Arquivo contendo aviso" required></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-danger" data-dismiss="modal">Fechar</button>
                                    <button type="button" class="btn btn-success btn-send-arquivo-avulso">Salvar arquivo</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- TELA MODAL DE EDIÇÃO PUBLICAÇÃO -->
                <div id="modEditaPublicacao" class="modal fade">
                    <form class="form" enctype="multipart/form-data" role="form">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h4 class="modal-title">EDITAR PUBLICAÇÃO</h4>
                                    <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Fechar</span></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="_action" id="_action" value="save" />
                                    <input type="hidden" name="_id" id="_id" value="" />
                                    <input type="hidden" name="_usuario" id="_usuario" value="<?php echo esc_attr($current_user->ID); ?>" />
                                    <input type="hidden" name="_setor" id="_setor" value="<?php echo esc_attr($user_setor_id); ?>" />
                                    <div class="row">
                                        <div class="col">
                                            <div class="form-group">
                                                <label class="col-xs-12 col control-label"><small>USUÁRIO:</small></label>
                                                <div class="col">
                                                    <span id="_nomeUsuario"><?php echo esc_html($current_user->user_login); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col">
                                            <div class="form-group">
                                                <label class="col-xs-12 col control-label"><small>SETOR:</small></label>
                                                <div class="col">
                                                    <span id="_nomeSetor"><?php echo esc_html($setor->nome ?? ''); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col">
                                            <div class="form-group">
                                                <label for="_tipoDocumento" class="col-xs-12 col control-label"><small>TIPO DE PUBLICAÇÃO:</small></label>
                                                <div class="col">
                                                    <select class="custom-select" name="_tipoDocumento" id="_tipoDocumento" style="width: 100%; height: 40px !important;" required>
                                                        <option value="">SELECIONE...</option>
                                                        <?php
                                                        $tiposDocAll = \SEATI\Publicacoes\GetData::getTipoDocumento();
                                                        foreach ($tiposDocAll as $tipoDocItem) {
                                                            echo '<option value="' . esc_attr($tipoDocItem->id) . '" data-fluxo="' . esc_attr($tipoDocItem->_fluxo) . '">' . esc_html(urldecode($tipoDocItem->nome)) . '</option>';
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-xs-12 col-md-12">
                                            <div class="form-group">
                                                <label for="_titulo" class="col-xs-12 col-sm-2 control-label"><small>TÍTULO:</small></label>
                                                <div class="col">
                                                    <input type="text" class="form-control" name="_titulo" id="_titulo" required />
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-xs-12 col-md-12">
                                            <div class="form-group">
                                                <label for="_resumo" class="col-xs-12 col-sm-2 control-label"><small>RESUMO:</small></label>
                                                <div class="col">
                                                    <textarea class="form-control" name="_resumo" id="_resumo" placeholder="Resumo da publicação..." required></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row disabled-edicao display-edital">
                                        <div class="col">
                                            <div class="form-group">
                                                <label for="_inicio" class="col-xs-12 col-sm-4 control-label"><small>INÍCIO:</small></label>
                                                <div class="col">
                                                    <div class="row">
                                                        <div class="col"><input type="date" class="form-control" name="_inicio" id="_inicio"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col">
                                            <div class="form-group">
                                                <label for="_termino" class="col-xs-12 col-sm-4 control-label"><small>TÉRMINO:</small></label>
                                                <div class="col">
                                                    <div class="row">
                                                        <div class="col"><input type="date" class="form-control" name="_termino" id="_termino"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-danger" data-dismiss="modal">Fechar</button>
                                    <button type="button" class="btn btn-success btn-salvar-edicaopublicacao">Salvar</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- TELA MODAL DE EDIÇÃO DATA DE PUBLICAÇÃO -->
                <div id="modAddEditaDataPublicacao" class="modal fade">
                    <form name="frmEdicaoArquivo" id="frmEdicaoArquivo" method="post">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h4 class="modal-title">Editar data de publicação</h4>
                                    <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Fechar</span></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="_action" id="_action" value="edicao_datapublicacao" />
                                    <input type="hidden" name="_id" id="_id" value="" />
                                    <div class="row" style="margin-bottom: 10px;">
                                        <div class="col">
                                            <div class="form-group">
                                                <label for="tfPublicacao" class="col-sm control-label">Data de publicação:</label>
                                                <div class="col-sm-8">
                                                    <input type="date" class="form-control" name="tfPublicacao" id="tfPublicacao" value="<?php echo esc_attr(date('Y-m-d')); ?>" required>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-danger" data-dismiss="modal">Fechar</button>
                                    <button type="button" class="btn btn-success btn-salvar-data-publicacao">Salvar</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>
    <div class="col-lg-4 col-md-5">
        <!-- NOVA PUBLICAÇÃO -->
        <div class="mb-3">
            <div class='card-header' style="cursor: pointer;" data-toggle="collapse" data-target="#cardFormNovaPublicacao">
                <h3 class='panel-title m-0 d-flex justify-content-between align-items-center'>
                    <strong><i class="fas fa-plus-circle text-primary mr-1"></i> NOVA PUBLICAÇÃO</strong>
                    <i class="fas fa-chevron-down small text-muted"></i>
                </h3>
            </div>
            <div id="cardFormNovaPublicacao" class='card-body collapse' style='border-left: 1px solid #ccccccc7;border-bottom: 1px solid #ccccccc7;border-right: 1px solid #ccccccc7;'>
                <form class="form" enctype="multipart/form-data" role="form">
                    <input type="hidden" name="_action" id="_action" value="new" />
                    <input type="hidden" name="_id" id="_id" value="" />
                    <input type="hidden" name="_usuario" id="_usuario" value="<?php echo esc_attr($current_user->ID); ?>" />
                    <input type="hidden" name="_fluxo" id="_fluxo" value="" />
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label mb-1"><small>USUÁRIO:</small></label>
                                <div class="font-weight-bold"><?php echo esc_html($current_user->user_login); ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label mb-1"><small>SETOR:</small></label>
                                <div>
                                    <?php
                                    $todosSetores = $wpdb->get_results("SELECT id, nome FROM {$publicacoes_table_name_setor} ORDER BY nome ASC");
                                    if ($can_manage_all || empty($user_setor_id)) {
                                    ?>
                                        <select name="_setor" id="_setor" class="custom-select" style="width: 100%;" required>
                                            <option value="">Selecione o setor...</option>
                                            <?php foreach ($todosSetores as $sItem) { ?>
                                                <option value="<?php echo esc_attr($sItem->id); ?>" <?php echo ($user_setor_id == $sItem->id) ? 'selected="selected"' : ''; ?>>
                                                    <?php echo esc_html($sItem->nome); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    <?php } else { ?>
                                        <input type="hidden" name="_setor" id="_setor" value="<?php echo esc_attr($user_setor_id); ?>" />
                                        <div class="font-weight-bold"><?php echo esc_html($setor->nome ?? ''); ?></div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="selTipo" class="control-label mb-1"><small>TIPO DE PUBLICAÇÃO:</small></label>
                        <select class="custom-select" name="selTipo" id="selTipo" style="width: 100%;" required>
                            <option value="">SELECIONE...</option>
                            <?php
                            if (empty($tiposDocAll)) {
                                $tiposDocAll = \SEATI\Publicacoes\GetData::getTipoDocumento();
                            }
                            foreach ($tiposDocAll as $tipoDocItem) {
                                echo '<option value="' . esc_attr($tipoDocItem->id) . '" data-fluxo="' . esc_attr($tipoDocItem->_fluxo) . '">' . esc_html(urldecode($tipoDocItem->nome)) . '</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div id="cardCamposComuns" style="display: none;">
                        <div class="form-group">
                            <label for="tfTitulo" class="control-label mb-1"><small>TÍTULO:</small></label>
                            <input type="text" class="form-control" name="tfTitulo" id="tfTitulo" required />
                        </div>

                        <div class="form-group">
                            <label for="tfResumo" class="control-label mb-1"><small>RESUMO:</small></label>
                            <textarea class="form-control" name="tfResumo" id="tfResumo" rows="3" placeholder="Resumo da publicação..." required></textarea>
                        </div>

                        <div class="row disabled-edicao display-edital" style="display: none;">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="tfDataInicio" class="control-label mb-1"><small>INÍCIO:</small></label>
                                    <input type="date" class="form-control" name="tfDataInicio" id="tfDataInicio">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="tfDataTermino" class="control-label mb-1"><small>TÉRMINO:</small></label>
                                    <input type="date" class="form-control" name="tfDataTermino" id="tfDataTermino">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- FLUXO 1 -->
                    <div id="cardFormFluxo1" style="display: none;">
                        <div class="mb-2" style="background-color: #2C497F; height: 3px;">&nbsp;</div>
                        <div class="form-group">
                            <label for="arquivo" class="control-label mb-1"><small>ARQUIVO:</small><br><span class="badge badge-info">PERMITIDO ARQUIVOS: DOC, DOCX, ODT E PDF</span></label>
                            <input type="file" class="form-control" name="arquivo" id="arquivo" placeholder="Arquivo contendo aviso">
                        </div>
                    </div>

                    <!-- FLUXO 2 -->
                    <div id="cardFormFluxo2" style="display: none;">
                        <div class="mb-2" style="background-color: #BAD29F; height: 3px;">&nbsp;</div>
                        <div class="form-group">
                            <label for="tfDataPublicacao" class="control-label mb-1"><small>DATA DE PUBLICAÇÃO:</small></label>
                            <input type="date" class="form-control" name="tfDataPublicacao" id="tfDataPublicacao" value="<?php echo date('Y-m-d'); ?>" />
                        </div>

                        <div class="form-group">
                            <label for="tfRotulo" class="control-label mb-1"><small>RÓTULO DO ARQUIVO:</small></label>
                            <input type="text" class="form-control" name="tfRotulo" id="tfRotulo" placeholder="Ex: Edital nº 01/2026" />
                        </div>

                        <div class="form-group">
                            <label for="arquivo2" class="control-label mb-1"><small>ARQUIVO:</small><br><span class="badge badge-info">PERMITIDO ARQUIVOS: PDF</span></label>
                            <input type="file" class="form-control" name="arquivo2" id="arquivo2" placeholder="Arquivo em PDF">
                        </div>
                    </div>

                    <div id="cardFormBts" class="row mt-2" style="display: none;">
                        <div class="col-12 text-center">
                            <button type="button" class="btn btn-salvar-publicacao btn-success"><i class="fas fa-file-download"></i> &nbsp; Salvar</button>
                            <button type="button" class="btn btn-cancelar-publicacao btn-danger"><i class="fas fa-ban"></i> &nbsp; Cancelar</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <?php if (in_array('user-admpub', (array) ($current_user->roles ?? array())) || $is_admin) {
            $t_pub = $wpdb->prefix . 'publicacoes';
            $t_arq = $wpdb->prefix . 'publicacoes_arquivos';
            $t_pbd = $wpdb->prefix . 'publicacoes_publicados';
            $t_td  = $wpdb->prefix . 'publicacoes_tipo_documento';
            $t_set = $wpdb->prefix . 'publicacoes_setor';
            $pubsPendentes = $wpdb->get_results("
                SELECT p.id, p.titulo, DATE_FORMAT(p._datahora, '%d/%m/%Y') as data_cad, td.nome as tipo_doc, s.nome as setor_nome, COUNT(wpa.id) as qtd_arquivos
                FROM {$t_pub} p 
                JOIN {$t_arq} wpa ON p.id = wpa.publicacao_id 
                LEFT JOIN {$t_pbd} wpp ON wpa.id = wpp.arquivos_id 
                LEFT JOIN {$t_td} td ON p.tipo_documento_id = td.id
                LEFT JOIN {$t_set} s ON p.setor_id = s.id
                WHERE wpa._status = 1 AND wpp.id IS NULL AND p._status = 1
                GROUP BY p.id, p.titulo, p._datahora, td.nome, s.nome
                ORDER BY p.id DESC
            ");
            $qtdPubsPendentes = is_array($pubsPendentes) ? count($pubsPendentes) : 0;
        ?>
            <!-- APROVAR PUBLICAÇÃO -->
            <div>
                <div id="headerFormAprovacaoPublicacao" class='card-header' style="cursor: pointer;" data-toggle="collapse" data-target="#cardFormAprovacaoPublicacao">
                    <h3 class='panel-title m-0 d-flex justify-content-between align-items-center'>
                        <span><strong><i class="fas fa-check-double text-success mr-1"></i> APROVAR PUBLICAÇÃO</strong></span>
                        <span class="badge <?php echo $qtdPubsPendentes > 0 ? 'badge-danger' : 'badge-secondary'; ?>" title="Publicações aguardando aprovação">
                            <?php echo $qtdPubsPendentes; ?> pendente<?php echo $qtdPubsPendentes !== 1 ? 's' : ''; ?>
                        </span>
                    </h3>
                </div>
                <div id="cardFormAprovacaoPublicacao" class='card-body collapse' style='border-left: 1px solid #ccccccc7;border-bottom: 1px solid #ccccccc7;border-right: 1px solid #ccccccc7;'>
                    <form class="form" enctype="multipart/form-data" role="form">
                        <input type="hidden" name="_action" id="_action" value="aprovarArquivoPublicacao" />
                        <input type="hidden" name="_id" id="_id" value="" />
                        <input type="hidden" name="_usuario" id="_usuario" value="<?php echo esc_attr($current_user->ID); ?>" />
                        <input type="hidden" name="_setor" id="_setor" value="<?php echo esc_attr($user_setor_id); ?>" />
                        <div class="row">
                            <div class="col-6">
                                <div class="form-group mb-2">
                                    <label class="control-label mb-0"><small>USUÁRIO:</small></label>
                                    <div class="font-weight-bold small"><?php echo esc_html($current_user->user_login); ?></div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group mb-2">
                                    <label class="control-label mb-0"><small>SETOR:</small></label>
                                    <div class="font-weight-bold small"><?php echo esc_html($setor->nome ?? 'Administração'); ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="selectPublicacoes" class="control-label mb-1">
                                <small><strong>1. SELECIONE A PUBLICAÇÃO PENDENTE:</strong></small>
                            </label>

                            <!-- Select sincronizado para envio do formulário -->
                            <select class="custom-select mb-2" name="selectPublicacoes" id="selectPublicacoes" style="width: 100%; display: none;" required>
                                <option value="">SELECIONE A PUBLICAÇÃO...</option>
                                <?php
                                if (!empty($pubsPendentes)) {
                                    foreach ($pubsPendentes as $pubPendente) {
                                        echo '<option value="' . esc_attr($pubPendente->id) . '">' . esc_html(urldecode($pubPendente->titulo)) . '</option>';
                                    }
                                }
                                ?>
                            </select>

                            <!-- Seletor Visual Completo (sem cortar o texto na tela) -->
                            <div class="wp-pub-pendentes-picker" id="wpPubPendentesPicker">
                                <?php if (!empty($pubsPendentes)) : ?>
                                    <div class="wp-pub-pendentes-search-wrap">
                                        <input type="text" id="inputBuscaPubPendente" class="form-control form-control-sm" placeholder="🔍 Filtrar publicação pendente pelo título ou setor..." />
                                    </div>
                                    <ul class="wp-pub-pendentes-list" id="listaPublicacoesPendentesVisuais">
                                        <?php foreach ($pubsPendentes as $pubPendente) :
                                            $pId     = intval($pubPendente->id);
                                            $pTitulo = urldecode($pubPendente->titulo ?? '');
                                            $pTipo   = urldecode($pubPendente->tipo_doc ?? '');
                                            $pSetor  = urldecode($pubPendente->setor_nome ?? '');
                                            $pData   = $pubPendente->data_cad ?? '';
                                            $pQtdArq = intval($pubPendente->qtd_arquivos ?? 1);
                                        ?>
                                            <li class="wp-pub-pendente-item"
                                                data-id="<?php echo esc_attr($pId); ?>"
                                                data-titulo="<?php echo esc_attr($pTitulo); ?>">
                                                <span class="pub-item-title"><?php echo esc_html($pTitulo); ?></span>
                                                <div class="pub-item-meta">
                                                    <span class="badge badge-primary"><?php echo esc_html($pTipo); ?></span>
                                                    <span class="badge badge-info"><?php echo esc_html($pSetor); ?></span>
                                                    <span><i class="far fa-calendar-alt"></i> <?php echo esc_html($pData); ?></span>
                                                    <span class="badge badge-warning"><?php echo $pQtdArq; ?> arq.</span>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else : ?>
                                    <div class="p-3 text-center text-muted small">
                                        <i class="fas fa-check-circle text-success mb-1" style="font-size: 18px;"></i><br>
                                        Nenhuma publicação pendente de aprovação no momento.
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Resumo completo da publicação selecionada -->
                            <div id="selectedPublicacaoBanner" class="wp-pub-selected-banner" style="display: none;">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <small class="text-uppercase font-weight-bold d-block text-primary">Publicação Selecionada:</small>
                                        <strong id="selectedPublicacaoTexto" style="font-size: 13px; color: #1a202c;"></strong>
                                    </div>
                                    <button type="button" id="btnTrocarPubSelecionada" class="btn btn-sm btn-link p-0 ml-2" title="Trocar publicação">Trocar</button>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="selectArquivosPendentes" class="control-label mb-1">
                                <small><strong>2. ARQUIVO PENDENTE PARA APROVAÇÃO:</strong></small>
                            </label>
                            <select class="custom-select" name="selectArquivosPendentes" id="selectArquivosPendentes" style="width: 100%;" required>
                                <option value="">Selecione uma publicação acima...</option>
                            </select>
                            <div id="infoArquivoPendenteBox" class="wp-pub-arquivo-pendente-card" style="display: none;"></div>
                        </div>

                        <div class="form-group">
                            <label for="tfDataPublicacaoAprova" class="control-label mb-1"><small><strong>3. DATA DE PUBLICAÇÃO:</strong></small></label>
                            <input type="date" class="form-control" name="tfDataPublicacao" id="tfDataPublicacaoAprova" value="<?php echo esc_attr(date('Y-m-d')); ?>" required />
                        </div>

                        <div class="form-group">
                            <label for="tfRotuloAprova" class="control-label mb-1"><small><strong>4. RÓTULO DO ARQUIVO:</strong></small></label>
                            <input type="text" class="form-control" name="tfRotulo" id="tfRotuloAprova" placeholder="Ex: Edital nº 01/2026 - Abertura" required />
                        </div>

                        <div class="form-group disabled-edicao">
                            <label for="arquivoAprova" class="control-label mb-1">
                                <small><strong>5. ARQUIVO REVISADO (FINAL):</strong></small><br>
                                <span class="badge badge-info">PERMITIDO ARQUIVOS: PDF</span>
                            </label>
                            <input type="file" class="form-control" required name="arquivo" id="arquivoAprova" accept=".pdf,application/pdf" placeholder="Arquivo em PDF">
                        </div>

                        <div class="row mt-3">
                            <div class="col-12 text-center">
                                <button type="button" class="btn btn-salvar-arquivo-aprovado btn-success"><i class="fas fa-check"></i> &nbsp; Aprovar e Publicar</button>
                                <button type="button" class="btn btn-cancelar-publicacao btn-danger"><i class="fas fa-ban"></i> &nbsp; Cancelar</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php } ?>
    </div>
</div>
