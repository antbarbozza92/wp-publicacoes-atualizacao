/**
 * WP-Publicações - Script do Portal Público
 * Gerencia busca em tempo real, filtros dinâmicos, visualizador de PDF e paginação AJAX.
 */
(function ($) {
    'use strict';

    // Evita inicialização duplicada caso o script seja incluído mais de uma vez na página
    if (window.wpPublicacoesFrontendLoaded) {
        return;
    }
    window.wpPublicacoesFrontendLoaded = true;

    var timerBusca = null;

    function getAjaxUrl() {
        if (typeof window.wpPublicacoesFrontend !== 'undefined' && window.wpPublicacoesFrontend.ajaxUrl) {
            return window.wpPublicacoesFrontend.ajaxUrl;
        }
        var container = $('#wp-publicacoes-container');
        if (container.length > 0 && container.data('ajax-url')) {
            return container.data('ajax-url');
        }
        return '/wp-admin/admin-ajax.php';
    }

    function getUploadsBase() {
        if (typeof window.wpPublicacoesFrontend !== 'undefined' && window.wpPublicacoesFrontend.uploadsBase) {
            return window.wpPublicacoesFrontend.uploadsBase;
        }
        var container = $('#wp-publicacoes-container');
        if (container.length > 0 && container.data('uploads-base')) {
            return container.data('uploads-base');
        }
        return '/wp-content/uploads';
    }

    function carregarPublicacoes(page) {
        var container = $('#wp-publicacoes-container');
        if (container.length === 0) return;

        var lista = $('#wp-publicacoes-lista');
        var loading = $('#wp-publicacoes-loading');
        var pagination = $('#wp-publicacoes-paginacao');

        page = page || 1;

        var params = {
            action: 'publicacoes_buscar',
            termo: $('#fltBuscaPublicacoes').val() || '',
            tipo: $('#fltTipoPublicacao').val() || container.data('tipo-fixo') || '',
            setor: $('#fltSetorPublicacao').val() || container.data('setor-fixo') || '',
            ano: $('#fltAnoPublicacao').val() || '',
            page: page,
            limit: container.data('limite') || 10
        };

        loading.show();
        lista.css('opacity', '0.4');

        $.ajax({
            type: 'POST',
            url: getAjaxUrl(),
            data: params,
            dataType: 'json',
            success: function (res) {
                loading.hide();
                lista.css('opacity', '1');

                if (res && res.status && res.data) {
                    renderizarItens(res.data.itens);
                    renderizarPaginacao(res.data.page, res.data.total_pages);
                    $('#wp-publicacoes-total-count').text(res.data.total);
                } else {
                    lista.html('<div class="alert alert-info" style="padding: 15px; margin: 15px 0; background: #f8f9fa; border-left: 4px solid #0056b3;">Nenhuma publicação encontrada para os filtros selecionados.</div>');
                    pagination.empty();
                    $('#wp-publicacoes-total-count').text('0');
                }
            },
            error: function () {
                loading.hide();
                lista.css('opacity', '1');
                lista.html('<div class="alert alert-danger" style="padding: 15px; margin: 15px 0; background: #fff5f5; border-left: 4px solid #e53e3e; color: #c53030;">Erro ao carregar publicações. Tente novamente.</div>');
            }
        });
    }

    function renderizarItens(itens) {
        var lista = $('#wp-publicacoes-lista');
        lista.empty();

        if (!itens || itens.length === 0) {
            lista.html('<div class="alert alert-info" style="padding: 15px; margin: 15px 0; background: #f8f9fa; border-left: 4px solid #0056b3;">Nenhuma publicação encontrada com os critérios informados.</div>');
            return;
        }

        var html = '';
        var uploadBase = getUploadsBase();

        $.each(itens, function (i, item) {
            var arquivosHtml = '';
            if (item.arquivos && item.arquivos.length > 0) {
                arquivosHtml += '<ul class="wp-pub-arquivos-list" style="list-style: none; padding: 0; margin-top: 15px;">';
                $.each(item.arquivos, function (j, arq) {
                    var nomeExibicao = arq.rotulo_arquivo || arq.nome_arquivo || 'Documento';
                    var fileUrl = uploadBase + '/publicacoes/publicados/' + arq.arquivo_publicado;
                    var isPdf = (arq.extensao && arq.extensao.toLowerCase() === 'pdf') || (arq.arquivo_publicado && arq.arquivo_publicado.toLowerCase().indexOf('.pdf') !== -1);
                    var downloads = arq.downloads_count ? parseInt(arq.downloads_count) : 0;

                    arquivosHtml += '<li style="padding: 10px 14px; margin-bottom: 8px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">';
                    arquivosHtml += '  <div style="display: flex; align-items: center; gap: 10px;">';
                    arquivosHtml += '    <i class="fas fa-file-pdf" style="color: #e53e3e; font-size: 22px;"></i>';
                    arquivosHtml += '    <div><strong style="color: #2d3748;">' + escapeHtml(nomeExibicao) + '</strong><br><small style="color: #718096;">Publicado em ' + escapeHtml(arq.data_publicacao || item._datahora) + ' &bull; <span class="wp-pub-download-count" data-id="' + arq.publicado_id + '">' + downloads + '</span> downloads</small></div>';
                    arquivosHtml += '  </div>';
                    arquivosHtml += '  <div style="display: flex; gap: 8px;">';

                    if (isPdf) {
                        arquivosHtml += '    <button type="button" class="btn btn-sm btn-outline-primary btn-preview-pdf" data-id="' + arq.publicado_id + '" data-url="' + encodeURI(fileUrl) + '" data-titulo="' + escapeHtml(nomeExibicao) + '" style="padding: 5px 12px; border: 1px solid #3182ce; color: #3182ce; background: #fff; border-radius: 4px; cursor: pointer;"><i class="fas fa-eye"></i> Visualizar</button>';
                    }

                    arquivosHtml += '    <a href="' + encodeURI(fileUrl) + '" target="_blank" download class="btn btn-sm btn-primary btn-track-download" data-id="' + arq.publicado_id + '" style="padding: 5px 12px; background: #3182ce; color: #fff; border-radius: 4px; text-decoration: none; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;"><i class="fas fa-download"></i> Baixar</a>';
                    arquivosHtml += '  </div>';
                    arquivosHtml += '</li>';
                });
                arquivosHtml += '</ul>';
            }

            var periodoHtml = '';
            if (item.tipo_documento === 'EDITAIS' && item.dataInicio && item.dataTermino) {
                periodoHtml = '<div style="background: #ebf8ff; border-left: 4px solid #3182ce; padding: 6px 12px; border-radius: 4px; font-size: 13px; color: #2b6cb0; margin-bottom: 10px;"><i class="far fa-calendar-alt"></i> <strong>Período:</strong> ' + escapeHtml(item.dataInicio) + ' a ' + escapeHtml(item.dataTermino) + '</div>';
            }

            html += '<div class="card mb-3 wp-pub-card" style="border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 18px; background: #fff;">';
            html += '  <div class="card-body" style="padding: 20px;">';
            html += '    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 8px;">';
            html += '      <h4 style="margin: 0; font-size: 18px; color: #1a202c; font-weight: 600;">' + escapeHtml(item.titulo) + '</h4>';
            html += '      <span class="badge" style="background: #2b6cb0; color: #fff; padding: 4px 8px; border-radius: 4px; font-size: 12px;">' + escapeHtml(item.tipo_documento) + '</span>';
            html += '    </div>';
            html += '    <p style="font-size: 12px; color: #718096; margin-bottom: 10px;"><i class="fas fa-building"></i> ' + escapeHtml(item.setor) + ' &bull; <i class="far fa-clock"></i> ' + escapeHtml(item._datahora) + '</p>';
            html += '    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 10px;">' + escapeHtml(item.resumo).replace(/\n/g, '<br>') + '</p>';
            html += periodoHtml;
            html += arquivosHtml;
            html += '  </div>';
            html += '</div>';
        });

        lista.html(html);
    }

    function renderizarPaginacao(current, total) {
        var container = $('#wp-publicacoes-paginacao');
        container.empty();

        if (total <= 1) return;

        var html = '<ul class="pagination justify-content-center" style="display: flex; list-style: none; gap: 4px; justify-content: center; padding: 0; flex-wrap: wrap;">';

        if (current > 1) {
            html += '<li class="page-item"><a class="page-link btn btn-sm btn-outline-secondary" href="#" data-page="' + (current - 1) + '" style="padding: 5px 10px; border: 1px solid #cbd5e0; border-radius: 4px; color: #4a5568; text-decoration: none;">&laquo; Anterior</a></li>';
        }

        for (var p = 1; p <= total; p++) {
            if (p === current) {
                html += '<li class="page-item active"><span class="page-link btn btn-sm btn-primary" style="background: #0056b3; border-color: #0056b3; color: #fff; padding: 5px 10px; border-radius: 4px;">' + p + '</span></li>';
            } else if (p === 1 || p === total || (p >= current - 2 && p <= current + 2)) {
                html += '<li class="page-item"><a class="page-link btn btn-sm btn-outline-secondary" href="#" data-page="' + p + '" style="padding: 5px 10px; border: 1px solid #cbd5e0; border-radius: 4px; color: #4a5568; text-decoration: none;">' + p + '</a></li>';
            } else if (p === current - 3 || p === current + 3) {
                html += '<li class="page-item disabled"><span class="page-link btn btn-sm" style="border: none; padding: 5px 10px; color: #999;">...</span></li>';
            }
        }

        if (current < total) {
            html += '<li class="page-item"><a class="page-link btn btn-sm btn-outline-secondary" href="#" data-page="' + (current + 1) + '" style="padding: 5px 10px; border: 1px solid #cbd5e0; border-radius: 4px; color: #4a5568; text-decoration: none;">Próxima &raquo;</a></li>';
        }

        html += '</ul>';
        container.html(html);
    }

    function escapeHtml(text) {
        if (!text) return '';
        return $('<div>').text(text).html();
    }

    // Eventos de Filtro em Tempo Real com Delegated Listeners
    $(document).on('input keyup paste', '#fltBuscaPublicacoes', function () {
        clearTimeout(timerBusca);
        timerBusca = setTimeout(function () {
            carregarPublicacoes(1);
        }, 300);
    });

    $(document).on('change', '#fltTipoPublicacao, #fltSetorPublicacao, #fltAnoPublicacao', function () {
        carregarPublicacoes(1);
    });

    $(document).on('click', '#btnLimparFiltrosPublicacoes', function (e) {
        e.preventDefault();
        $('#fltBuscaPublicacoes').val('');
        $('#fltTipoPublicacao').val('');
        $('#fltSetorPublicacao').val('');
        $('#fltAnoPublicacao').val('');
        carregarPublicacoes(1);
    });

    // Evento de Paginação
    $(document).on('click', '#wp-publicacoes-paginacao a.page-link', function (e) {
        e.preventDefault();
        var page = $(this).data('page');
        if (page) {
            carregarPublicacoes(page);
            $('html, body').animate({
                scrollTop: $('#wp-publicacoes-container').offset().top - 80
            }, 300);
        }
    });

    // Garante que o Modal de Preview exista diretamente no body e sem conflito de z-index com Bootstrap 5
    function ensurePdfModalInBody() {
        var modal = $('#pdfPreviewModal');
        // Se existir mais de um modal ou se o modal existente tiver .modal-backdrop legado ou sem btn-track-download/target no link do modal, recria limpo no body
        if (modal.length !== 1 || modal.find('.modal-backdrop').length > 0 || modal.find('.wp-pub-pdf-dialog').length === 0 || !modal.find('#pdfPreviewDownloadLink').hasClass('btn-track-download') || !modal.find('#pdfPreviewDownloadLink').attr('target')) {
            $('[id="pdfPreviewModal"]').remove();
            var modalHtml = '' +
                '<div id="pdfPreviewModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 999999;">' +
                '  <div class="wp-pub-pdf-backdrop" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1;"></div>' +
                '  <div class="wp-pub-pdf-dialog" style="position: relative; z-index: 2; max-width: 960px; width: 94%; height: 88vh; margin: 4vh auto; background: #fff; border-radius: 8px; display: flex; flex-direction: column; box-shadow: 0 15px 35px rgba(0,0,0,0.4); overflow: hidden; pointer-events: auto;">' +
                '    <div style="padding: 12px 20px; background: #1a202c; color: #fff; display: flex; justify-content: space-between; align-items: center; gap: 10px;">' +
                '      <h5 id="pdfPreviewModalTitle" style="margin: 0; font-size: 16px; color: #fff; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Visualização do Documento</h5>' +
                '      <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">' +
                '        <a id="pdfPreviewExternalLink" href="#" target="_blank" rel="noopener" style="color: #90cdf4; font-size: 13px; text-decoration: none; padding: 4px 10px; border: 1px solid #4a5568; border-radius: 4px;"><i class="fas fa-external-link-alt"></i> Abrir em nova aba</a>' +
                '        <button type="button" class="btn-fechar-pdf-modal" title="Fechar" style="background: none; border: none; color: #fff; font-size: 24px; line-height: 1; cursor: pointer; padding: 0 4px;">&times;</button>' +
                '      </div>' +
                '    </div>' +
                '    <div style="flex: 1; position: relative; background: #525659; z-index: 3;">' +
                '      <iframe id="pdfPreviewIframe" src="" style="width: 100%; height: 100%; border: none; display: block; pointer-events: auto;" allowfullscreen></iframe>' +
                '    </div>' +
                '    <div style="padding: 10px 20px; background: #f8f9fa; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 10px;">' +
                '      <a id="pdfPreviewDownloadLink" href="#" target="_blank" download class="btn btn-sm btn-primary btn-track-download" data-id="" style="padding: 6px 15px; border-radius: 4px; background: #3182ce; color: #fff; text-decoration: none; font-size: 13px;"><i class="fas fa-download"></i> Baixar PDF</a>' +
                '      <button type="button" class="btn btn-secondary btn-fechar-pdf-modal" style="padding: 6px 15px; border-radius: 4px; border: 1px solid #cbd5e0; background: #e2e8f0; color: #333; cursor: pointer; font-size: 13px;">Fechar</button>' +
                '    </div>' +
                '  </div>' +
                '</div>';
            $('body').append(modalHtml);
            modal = $('#pdfPreviewModal');
        } else if (!modal.parent().is('body')) {
            modal.appendTo('body');
        }
        return modal;
    }

    // Modal de Visualização de PDF
    $(document).off('click.wppubPreview', '.btn-preview-pdf').on('click.wppubPreview', '.btn-preview-pdf', function (e) {
        e.preventDefault();
        var btn = $(this);
        var url = btn.attr('data-url') || btn.data('url');
        var titulo = btn.attr('data-titulo') || btn.data('titulo') || 'Visualização do Documento';
        var arqId = btn.attr('data-id') || btn.data('id') || btn.closest('li').find('.btn-track-download').attr('data-id') || '';

        if (!url) return;

        var modal = ensurePdfModalInBody();
        modal.find('#pdfPreviewModalTitle').text(titulo);
        modal.find('#pdfPreviewExternalLink').attr('href', url);
        modal.find('#pdfPreviewDownloadLink').attr('href', url).attr('data-id', arqId).data('id', arqId);
        modal.find('#pdfPreviewIframe').attr('src', url);
        modal.fadeIn(200);
        $('body').addClass('modal-open');
    });

    $(document).off('click.wppubClosePreview', '.btn-fechar-pdf-modal, #pdfPreviewModal .wp-pub-pdf-backdrop, #pdfPreviewModal .modal-backdrop').on('click.wppubClosePreview', '.btn-fechar-pdf-modal, #pdfPreviewModal .wp-pub-pdf-backdrop, #pdfPreviewModal .modal-backdrop', function (e) {
        e.preventDefault();
        $('#pdfPreviewModal').fadeOut(200, function () {
            $('#pdfPreviewIframe').attr('src', '');
        });
        $('body').removeClass('modal-open');
    });

    $(document).on('keydown.wppubEscPreview', function (e) {
        if (e.key === 'Escape' && $('#pdfPreviewModal').is(':visible')) {
            $('#pdfPreviewModal').fadeOut(200, function () {
                $('#pdfPreviewIframe').attr('src', '');
            });
            $('body').removeClass('modal-open');
        }
    });

    // Tracking de Download (com trava de debounce e keepalive para nunca cancelar durante o download)
    $(document).off('click.wppubTrack', '.btn-track-download').on('click.wppubTrack', '.btn-track-download', function () {
        var btn = $(this);
        if (btn.data('tracking-busy')) {
            return;
        }
        btn.data('tracking-busy', true);
        setTimeout(function () {
            btn.data('tracking-busy', false);
        }, 1000);

        var arqId = btn.attr('data-id') || btn.data('id');
        if (arqId) {
            var countSpan = $('.wp-pub-download-count[data-id="' + arqId + '"]');
            if (countSpan.length > 0) {
                var atual = parseInt(countSpan.first().text(), 10) || 0;
                countSpan.text(atual + 1);
            }

            var ajaxUrl = getAjaxUrl();
            if (typeof window.fetch === 'function' && typeof window.FormData === 'function') {
                var fd = new FormData();
                fd.append('action', 'publicacoes_track_download');
                fd.append('arquivo_id', arqId);
                fetch(ajaxUrl, {
                    method: 'POST',
                    body: fd,
                    keepalive: true,
                    credentials: 'same-origin'
                }).then(function (resp) {
                    return resp.json();
                }).then(function (res) {
                    if (res && res.success && res.data && typeof res.data.downloads_count !== 'undefined') {
                        $('.wp-pub-download-count[data-id="' + arqId + '"]').text(res.data.downloads_count);
                    }
                }).catch(function () {});
            } else if (navigator.sendBeacon && typeof window.FormData === 'function') {
                var beaconData = new FormData();
                beaconData.append('action', 'publicacoes_track_download');
                beaconData.append('arquivo_id', arqId);
                navigator.sendBeacon(ajaxUrl, beaconData);
            } else {
                $.post(ajaxUrl, {
                    action: 'publicacoes_track_download',
                    arquivo_id: arqId
                });
            }
        }
    });

    // Carregamento Inicial
    $(document).ready(function () {
        if ($('#wp-publicacoes-container').length > 0) {
            carregarPublicacoes(1);
        }
    });

    // Fallback de carregamento caso o document ready já tenha passado
    setTimeout(function () {
        if ($('#wp-publicacoes-container').length > 0 && $('#wp-publicacoes-lista').is(':empty')) {
            carregarPublicacoes(1);
        }
    }, 500);

})(jQuery);
