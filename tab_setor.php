<div class="row">
    <div class="col">
        <!-- Setores CADASTRADOS -->
        <div class='panel panel-default'>
            <div class='card-header'>
                <h3 class='panel-title'><strong>SETORES CADASTRADOS</strong></h3>
            </div>
            <div class='card-body'>
                <?php
                    $table_setor = $wpdb->prefix . 'publicacoes_setor';
                    $query = "SELECT id, nome FROM {$table_setor} ORDER BY nome ASC";
                    $myrows = $wpdb->get_results($query);

                    if (empty($myrows)) {
                        echo "<div class='alert alert-primary' style='margin-top: 20px' role='alert'>Nenhum registro cadastrado.</div>";
                    } else {
                        echo "
                        <table class='table'>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>NOME</th>
                                    <th style='text-align: center; width: 200px;'>AÇÃO</th>
                                </tr>
                            </thead>
                            <tbody>
                        ";

                        foreach ($myrows as $dados) {
                            $id_setor = intval($dados->id);
                            $nome_setor = esc_html($dados->nome);
                            echo "
                                <tr>
                                    <td>{$id_setor}</td>
                                    <td>{$nome_setor}</td>
                                    <td style='text-align: center;'>
                                        <button type='button' class='btn btn-remover-setor btn-danger' data-item='{$id_setor}' title='Remover Setor'><i class='fas fa-trash'></i></button>
                                    </td>
                                </tr>
                            ";
                        }
                        echo "</tbody></table>";
                    }
                ?>
            </div>
        </div>
    </div>
    <div class="col-4">
        <!-- NOVO SETOR -->
        <div class="mb-2">
            <div class='card-header' style="cursor: pointer;" data-toggle="collapse" data-target="#cardFormNovosetor">
                <h3 class='panel-title'>
                    <strong>NOVO</strong>
                </h3>
            </div>
            <div id="cardFormNovosetor" class='card-body collapse' style='border-left: 1px solid #ccccccc7;border-bottom: 1px solid #ccccccc7;border-right: 1px solid #ccccccc7;'>
                <form class="form" enctype="multipart/form-data" role="form">
                    <input type="hidden" name="_action" id="_action" value="new-setor" />
                    <input type="hidden" name="_id" id="_id" value="" />
                    <div class="row">
                        <div class="col-xs-12 col-md-12">
                            <div class="form-group">
                                <label for="tfTituloSetor" class="col-xs-12 col-sm-2 control-label"><small>NOME:</small></label>
                                <div class="col">
                                    <input type="text" class="form-control" name="tfTitulo" id="tfTituloSetor" required />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-2">
                        <div class="col-xs-12 col-md-12">
                            <div class="form-group">
                                <div class="col text-center">
                                    <button type="button" class="btn btn-salvar-novo-setor btn-success"><i class="fas fa-file-download"></i> &nbsp; Salvar</button>
                                    <button type="button" class="btn btn-cancelar-novo-setor btn-danger"><i class="fas fa-ban"></i> &nbsp; Cancelar</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
