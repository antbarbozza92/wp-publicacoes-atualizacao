<?php
/**
 * Template de Exibição Pública das Publicações
 */

$td_param = isset($_GET['td']) && is_numeric($_GET['td']) ? intval($_GET['td']) : null;
$id_param = isset($_GET['id']) && is_numeric($_GET['id']) ? intval($_GET['id']) : null;

$upload_info = wp_upload_dir();
$dirUploads = $upload_info['baseurl'] . "/publicacoes/publicados/";

if ($id_param === null) {
    // Renderiza a lista interativa com filtros em tempo real, busca instantânea e visualizador de PDF
    echo wp_publicacoes_shortcode(array(
        'tipo'   => ($td_param !== null) ? (string) $td_param : '',
        'limite' => 12,
        'busca'  => 'sim'
    ));
} else {
    // Exibição detalhada de uma única publicação
    $item = \SEATI\Publicacoes\GetData::getPublicacao($id_param);

    if ($item) {
        $titulo = esc_html(urldecode($item->titulo ?? ''));
        $resumo = nl2br(esc_html(urldecode($item->resumo ?? '')));
        $datapublicacao = esc_html($item->_datahora ?? '');
        $tipoDoc = esc_html(urldecode($item->tipo_documento ?? ''));
        $setor = esc_html(urldecode($item->setor ?? ''));

        $arquivos = \SEATI\Publicacoes\GetData::getArquivosPublicados($id_param);
        ?>
        <div class="wp-publicacao-detalhe" style="margin: 25px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
            <div style="margin-bottom: 20px;">
                <a href="<?php echo esc_url(remove_query_arg('id')); ?>" class="btn btn-sm btn-outline-secondary" style="display: inline-flex; align-items: center; gap: 5px; text-decoration: none; padding: 6px 14px; border: 1px solid #cbd5e0; border-radius: 4px; color: #4a5568; background: #fff;">
                    <i class="fas fa-arrow-left"></i> Voltar para a lista
                </a>
            </div>

            <div class="card" style="border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); background: #fff; padding: 25px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 15px; margin-bottom: 12px; flex-wrap: wrap;">
                    <h2 style="margin: 0; font-size: 22px; color: #1a202c; font-weight: 700;"><?php echo $titulo; ?></h2>
                    <span class="badge" style="background: #2b6cb0; color: #fff; padding: 5px 10px; border-radius: 4px; font-size: 13px;"><?php echo $tipoDoc; ?></span>
                </div>

                <p style="font-size: 13px; color: #718096; margin-bottom: 15px;">
                    <i class="fas fa-building"></i> <?php echo $setor; ?> &bull; <i class="far fa-clock"></i> Publicado em <?php echo $datapublicacao; ?>
                </p>

                <?php if ($item->tipo_documento === 'EDITAIS' && !empty($item->dataInicio) && !empty($item->dataTermino)) : ?>
                    <div style="background: #ebf8ff; border-left: 4px solid #3182ce; padding: 10px 15px; border-radius: 4px; margin-bottom: 18px;">
                        <i class="far fa-calendar-alt" style="color: #2b6cb0;"></i> <strong>Período:</strong> <?php echo esc_html($item->dataInicio); ?> a <?php echo esc_html($item->dataTermino); ?>
                    </div>
                <?php endif; ?>

                <div style="color: #4a5568; line-height: 1.7; font-size: 15px; margin-bottom: 25px;">
                    <?php echo $resumo; ?>
                </div>

                <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">

                <h4 style="font-size: 17px; color: #2d3748; margin-bottom: 15px;"><i class="fas fa-paperclip"></i> Arquivos Disponíveis:</h4>

                <?php if (!empty($arquivos)) : ?>
                    <ul style="list-style: none; padding: 0; margin: 0;">
                        <?php foreach ($arquivos as $arquivo) :
                            $nome_arq = !empty($arquivo->rotulo_arquivo) ? urldecode($arquivo->rotulo_arquivo) : urldecode($arquivo->nome_arquivo);
                            $nA = esc_html(strtoupper(str_replace(strrchr($nome_arq, '.'), '', $nome_arq)));
                            $data_pub = esc_html($arquivo->data_publicacao ?? '');
                            $fileUrl = $dirUploads . esc_attr($arquivo->arquivo_publicado ?? '');
                            $isPdf = (isset($arquivo->extensao) && strtolower($arquivo->extensao) === 'pdf')
                                || (!empty($arquivo->arquivo_publicado) && strpos(strtolower($arquivo->arquivo_publicado), '.pdf') !== false);
                            $downloads = intval($arquivo->downloads_count ?? 0);
                        ?>
                            <li style="padding: 12px 16px; margin-bottom: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <i class="fas fa-file-pdf" style="color: #e53e3e; font-size: 24px;"></i>
                                    <div>
                                        <strong style="color: #2d3748; font-size: 15px;"><?php echo $nA; ?></strong>
                                        <br>
                                        <small style="color: #718096;">Publicado em <?php echo $data_pub; ?> &bull; <span class="wp-pub-download-count" data-id="<?php echo esc_attr($arquivo->publicado_id); ?>"><?php echo $downloads; ?></span> downloads</small>
                                    </div>
                                </div>
                                <div style="display: flex; gap: 8px;">
                                    <?php if ($isPdf) : ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary btn-preview-pdf" data-id="<?php echo esc_attr($arquivo->publicado_id); ?>" data-url="<?php echo esc_url($fileUrl); ?>" data-titulo="<?php echo esc_attr($nA); ?>" style="padding: 6px 14px; border: 1px solid #3182ce; color: #3182ce; background: #fff; border-radius: 4px; cursor: pointer;">
                                            <i class="fas fa-eye"></i> Visualizar
                                        </button>
                                    <?php endif; ?>
                                    <a href="<?php echo esc_url($fileUrl); ?>" target="_blank" download class="btn btn-sm btn-primary btn-track-download" data-id="<?php echo esc_attr($arquivo->publicado_id); ?>" style="padding: 6px 14px; background: #3182ce; color: #fff; text-decoration: none; border-radius: 4px; border: none; display: inline-flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-download"></i> Baixar
                                    </a>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else : ?>
                    <p style="color: #718096; font-style: italic;">Nenhum arquivo anexado a esta publicação.</p>
                <?php endif; ?>
            </div>

            <!-- Modal de Visualização de PDF (Preview) -->
            <div id="pdfPreviewModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 999999;">
                <div class="wp-pub-pdf-backdrop" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1;"></div>
                <div class="wp-pub-pdf-dialog" style="position: relative; z-index: 2; max-width: 960px; width: 94%; height: 88vh; margin: 4vh auto; background: #fff; border-radius: 8px; display: flex; flex-direction: column; box-shadow: 0 15px 35px rgba(0,0,0,0.4); overflow: hidden;">
                    <div style="padding: 12px 20px; background: #1a202c; color: #fff; display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                        <h5 id="pdfPreviewModalTitle" style="margin: 0; font-size: 16px; color: #fff; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Visualização do Documento</h5>
                        <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
                            <a id="pdfPreviewExternalLink" href="#" target="_blank" rel="noopener" style="color: #90cdf4; font-size: 13px; text-decoration: none; padding: 4px 10px; border: 1px solid #4a5568; border-radius: 4px;"><i class="fas fa-external-link-alt"></i> Abrir em nova aba</a>
                            <button type="button" class="btn-fechar-pdf-modal" title="Fechar" style="background: none; border: none; color: #fff; font-size: 24px; line-height: 1; cursor: pointer; padding: 0 4px;">&times;</button>
                        </div>
                    </div>
                    <div style="flex: 1; position: relative; background: #525659;">
                        <iframe id="pdfPreviewIframe" src="" style="width: 100%; height: 100%; border: none; display: block;" allowfullscreen></iframe>
                    </div>
                    <div style="padding: 10px 20px; background: #f8f9fa; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 10px;">
                        <a id="pdfPreviewDownloadLink" href="#" target="_blank" download class="btn btn-sm btn-primary btn-track-download" data-id="" style="padding: 6px 15px; border-radius: 4px; background: #3182ce; color: #fff; text-decoration: none; font-size: 13px;"><i class="fas fa-download"></i> Baixar PDF</a>
                        <button type="button" class="btn btn-secondary btn-fechar-pdf-modal" style="padding: 6px 15px; border-radius: 4px; border: 1px solid #cbd5e0; background: #e2e8f0; color: #333; cursor: pointer; font-size: 13px;">Fechar</button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}