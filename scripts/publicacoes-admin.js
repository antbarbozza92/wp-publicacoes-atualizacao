/**
 * WP-Publicações - Script do Painel Administrativo
 * Gerencia validações de formulário, fluxos de envio, combos dinâmicos e modais com feedback visual imediato.
 */
(function ($) {
    'use strict';

    $(document).ready(function () {
        var ajaxUrl = (typeof window.wpPubAdminAjaxUrl !== 'undefined' && window.wpPubAdminAjaxUrl)
            ? window.wpPubAdminAjaxUrl
            : ((typeof ajaxurl !== 'undefined' && ajaxurl)
                ? ajaxurl
                : ((typeof wpPublicacoesAdmin !== 'undefined' && wpPublicacoesAdmin.ajaxUrl) ? wpPublicacoesAdmin.ajaxUrl : '/wp-admin/admin-ajax.php'));

        var nonce = (typeof wpPublicacoesAdmin !== 'undefined' && wpPublicacoesAdmin.nonce) ? wpPublicacoesAdmin.nonce : '';

        function extractJsonFilter(rawData, type) {
            if (type === 'json' && typeof rawData === 'string') {
                var trimmed = rawData.trim();
                if (trimmed.charAt(0) !== '{' && trimmed.charAt(0) !== '[') {
                    var firstBrace = trimmed.indexOf('{');
                    var lastBrace = trimmed.lastIndexOf('}');
                    if (firstBrace !== -1 && lastBrace > firstBrace) {
                        return trimmed.substring(firstBrace, lastBrace + 1);
                    }
                }
            }
            return rawData;
        }

        function formatAjaxError(xhr, defaultMsg) {
            if (typeof window.wpPubFormatAjaxError === 'function') {
                return window.wpPubFormatAjaxError(xhr, defaultMsg);
            }
            return defaultMsg;
        }

        function displayFluxo(fluxo) {
            if (fluxo == 1) {
                $('#cardCamposComuns').slideDown();
                $('#cardFormFluxo1').slideDown();
                $('#cardFormFluxo2').slideUp();
                $('#cardFormBts').slideDown();
                $('input[name="_fluxo"]').val('1');
            } else if (fluxo == 2) {
                $('#cardCamposComuns').slideDown();
                $('#cardFormFluxo1').slideUp();
                $('#cardFormFluxo2').slideDown();
                $('#cardFormBts').slideDown();
                $('input[name="_fluxo"]').val('2');
            } else {
                $('#cardCamposComuns').slideUp();
                $('#cardFormFluxo1').slideUp();
                $('#cardFormFluxo2').slideUp();
                $('#cardFormBts').slideUp();
                $('input[name="_fluxo"]').val('');
            }
        }

        function displayEdital(isEdital) {
            if (isEdital) {
                $('.display-edital').slideDown();
            } else {
                $('.display-edital').slideUp();
            }
        }

        // Seleção do tipo de documento no formulário de Nova Publicação
        $('#selTipo').on('change', function () {
            var selectedOpt = $(this).find('option:selected');
            var fluxo = selectedOpt.data('fluxo');
            var tipoNome = selectedOpt.text().toUpperCase();

            if (fluxo) {
                displayFluxo(fluxo);
                if (tipoNome.indexOf('EDITAL') !== -1 || tipoNome.indexOf('CONCURSO') !== -1) {
                    displayEdital(true);
                } else {
                    displayEdital(false);
                }
            } else {
                displayFluxo(0);
            }
        });

        // Salvar Nova Publicação
        $(document).on('click', '.btn-salvar-publicacao', function (e) {
            e.preventDefault();
            var btn = $(this);
            var form = btn.closest('form');
            var fluxo = form.find('input[name="_fluxo"]').val();
            var tipo = form.find('select[name="selTipo"]').val();
            var titulo = form.find('#tfTitulo').val();
            var resumo = form.find('#tfResumo').val();

            if (!tipo || tipo === '') {
                alert('Por favor, selecione o TIPO DE PUBLICAÇÃO.');
                form.find('select[name="selTipo"]').focus();
                return;
            }
            if (!titulo || titulo.trim() === '') {
                alert('Por favor, preencha o TÍTULO.');
                form.find('#tfTitulo').focus();
                return;
            }
            if (!resumo || resumo.trim() === '') {
                alert('Por favor, preencha o RESUMO.');
                form.find('#tfResumo').focus();
                return;
            }

            var setor = form.find('[name="_setor"]').val();
            if (!setor || setor === '' || parseInt(setor, 10) <= 0) {
                alert('Por favor, selecione o SETOR da publicação.');
                form.find('[name="_setor"]').focus();
                return;
            }

            if (fluxo == '1') {
                var file1 = form.find('input[name="arquivo"]')[0];
                if (!file1.files || file1.files.length === 0) {
                    alert('Por favor, selecione o arquivo da publicação (DOC, DOCX, ODT ou PDF).');
                    return;
                }
            } else if (fluxo == '2') {
                var file2 = form.find('input[name="arquivo2"]')[0];
                if (!file2.files || file2.files.length === 0) {
                    alert('Por favor, selecione o arquivo em PDF da publicação.');
                    return;
                }
            }

            var formData = new FormData(form[0]);
            formData.append('action', 'publicacoes_new');
            if (nonce) formData.append('_wpnonce', nonce);

            var origHtml = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Salvando...');

            $.ajax({
                type: 'POST',
                url: ajaxUrl,
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                dataFilter: extractJsonFilter,
                success: function (res) {
                    btn.prop('disabled', false).html(origHtml);
                    if (res && res.status) {
                        alert(res.new ? res.new.msg : 'Publicação cadastrada com sucesso!');
                        form[0].reset();
                        window.location.reload();
                    } else {
                        var msg = (res && res.new && res.new.msg) ? res.new.msg : (res.msg || 'Erro ao salvar publicação.');
                        alert(msg);
                    }
                },
                error: function (xhr, status, error) {
                    btn.prop('disabled', false).html(origHtml);
                    alert(formatAjaxError(xhr, 'Erro na comunicação com o servidor: ' + error));
                }
            });
        });

        // Cancelar Nova Publicação ou Aprovação
        $('.btn-cancelar-publicacao').on('click', function (e) {
            e.preventDefault();
            var form = $(this).closest('form');
            form[0].reset();
            displayFluxo(0);
            $('#selectedPublicacaoBanner').hide();
            $('#wpPubPendentesPicker').show();
            $('.wp-pub-pendente-item').removeClass('active');
            $('#infoArquivoPendenteBox').hide().empty();
            $(this).closest('.collapse').collapse('hide');
        });

        // Salvar Novo Setor
        $(document).on('click', '.btn-salvar-novo-setor', function (e) {
            e.preventDefault();
            var btn = $(this);
            var form = btn.closest('form');
            var nome = form.find('input[name="tfTitulo"]').val();

            if (!nome || nome.trim() === '') {
                alert('Por favor, preencha o NOME do setor.');
                form.find('input[name="tfTitulo"]').focus();
                return;
            }

            var formData = new FormData(form[0]);
            formData.append('action', 'publicacoes_new_setor');
            if (nonce) formData.append('_wpnonce', nonce);

            var origHtml = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Salvando...');

            $.ajax({
                type: 'POST',
                url: ajaxUrl,
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                dataFilter: extractJsonFilter,
                success: function (res) {
                    btn.prop('disabled', false).html(origHtml);
                    if (res && res.status) {
                        alert('Setor cadastrado com sucesso!');
                        window.location.reload();
                    } else {
                        alert((res && res['new-setor'] && res['new-setor'].msg) ? res['new-setor'].msg : (res.msg || 'Erro ao cadastrar setor.'));
                    }
                },
                error: function (xhr) {
                    btn.prop('disabled', false).html(origHtml);
                    alert(formatAjaxError(xhr, 'Erro na comunicação com o servidor.'));
                }
            });
        });

        // Busca rápida na lista visual de publicações pendentes
        $(document).on('input', '#inputBuscaPubPendente', function () {
            var termo = $(this).val().toLowerCase().trim();
            $('#listaPublicacoesPendentesVisuais .wp-pub-pendente-item').each(function () {
                var textoItem = $(this).text().toLowerCase();
                if (termo === '' || textoItem.indexOf(termo) !== -1) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // Clique em um item da lista visual de publicações pendentes
        $(document).on('click', '.wp-pub-pendente-item', function () {
            var item = $(this);
            var pubId = item.attr('data-id');
            var pubTitulo = item.attr('data-titulo') || item.find('.pub-item-title').text();

            $('.wp-pub-pendente-item').removeClass('active');
            item.addClass('active');

            $('#selectedPublicacaoTexto').text(pubTitulo);
            $('#selectedPublicacaoBanner').slideDown(150);
            $('#wpPubPendentesPicker').slideUp(150);

            $('#selectPublicacoes').val(pubId).trigger('change');
        });

        // Botão para trocar a publicação selecionada e reabrir a lista completa
        $(document).on('click', '#btnTrocarPubSelecionada', function (e) {
            e.preventDefault();
            $('#selectedPublicacaoBanner').slideUp(150);
            $('#wpPubPendentesPicker').slideDown(150);
            $('#inputBuscaPubPendente').focus();
        });

        // Atalho "Aprovar" direto no card da listagem de Publicações Cadastradas
        $(document).on('click', '.btn-atalho-aprovar', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var pubId = $(this).attr('data-publicacao');
            var collapseAprova = $('#cardFormAprovacaoPublicacao');

            if (!collapseAprova.hasClass('show')) {
                collapseAprova.collapse('show');
            }

            var targetItem = $('.wp-pub-pendente-item[data-id="' + pubId + '"]');
            if (targetItem.length > 0) {
                targetItem.trigger('click');
            } else {
                $('#selectPublicacoes').val(pubId).trigger('change');
            }

            $('html, body').animate({
                scrollTop: $('#headerFormAprovacaoPublicacao').offset().top - 40
            }, 300);
        });

        // Armazena metadados dos arquivos pendentes carregados
        var arquivosPendentesCache = {};

        function renderInfoArquivoPendente(arqId) {
            var box = $('#infoArquivoPendenteBox');
            if (!arqId || !arquivosPendentesCache[arqId]) {
                box.hide().empty();
                return;
            }
            var info = arquivosPendentesCache[arqId];
            var html = '<div><strong>Arquivo original:</strong> ' + $('<div>').text(info.text || '').html() + '</div>';
            if (info.descricao) {
                html += '<div class="text-muted mt-1"><strong>Descrição:</strong> ' + $('<div>').text(info.descricao).html() + '</div>';
            }
            if (info.datahora) {
                html += '<div class="text-muted"><strong>Enviado em:</strong> ' + $('<div>').text(info.datahora).html() + '</div>';
            }
            if (info.url) {
                html += '<div class="mt-2"><a href="' + info.url + '" target="_blank" class="btn btn-sm btn-outline-info"><i class="fas fa-file-download"></i> Baixar arquivo original (' + (info.extensao || 'ARQUIVO') + ')</a></div>';
            }
            box.html(html).slideDown(150);
        }

        $(document).on('change', '#selectArquivosPendentes', function () {
            renderInfoArquivoPendente($(this).val());
        });

        // Aprovação de Publicação: Atualizar lista de arquivos pendentes ao mudar publicação
        $(document).on('change', '#selectPublicacoes', function () {
            var pubId = $(this).val();
            var selectArquivos = $('#selectArquivosPendentes');
            arquivosPendentesCache = {};
            $('#infoArquivoPendenteBox').hide().empty();
            selectArquivos.empty().append('<option value="">Carregando...</option>');

            if (!pubId) {
                selectArquivos.empty().append('<option value="">Selecione uma publicação acima...</option>');
                return;
            }

            $.ajax({
                type: 'POST',
                url: ajaxUrl,
                data: {
                    action: 'publicacoes_combo',
                    idExec: 'arquivosPendentes',
                    wvalor: pubId,
                    _wpnonce: nonce
                },
                dataType: 'json',
                dataFilter: extractJsonFilter,
                success: function (res) {
                    selectArquivos.empty().append('<option value="">Selecione o arquivo...</option>');
                    if (res && res.dados && res.dados.length > 0) {
                        $.each(res.dados, function (i, item) {
                            arquivosPendentesCache[item.value] = item;
                            selectArquivos.append('<option value="' + item.value + '">' + item.text + '</option>');
                        });
                        // Se houver apenas 1 arquivo pendente, seleciona automaticamente
                        if (res.dados.length === 1) {
                            selectArquivos.val(res.dados[0].value).trigger('change');
                        }
                    } else {
                        selectArquivos.empty().append('<option value="">Nenhum arquivo pendente</option>');
                    }
                },
                error: function () {
                    selectArquivos.empty().append('<option value="">Erro ao carregar arquivos</option>');
                }
            });
        });

        // Salvar Arquivo Aprovado
        $(document).on('click', '.btn-salvar-arquivo-aprovado', function (e) {
            e.preventDefault();
            var btn = $(this);
            var form = btn.closest('form');
            var pubId = form.find('select[name="selectPublicacoes"]').val();
            var arqId = form.find('select[name="selectArquivosPendentes"]').val();
            var dataPub = form.find('input[name="tfDataPublicacao"]').val();
            var rotulo = form.find('input[name="tfRotulo"]').val();
            var file = form.find('input[name="arquivo"]')[0];

            if (!pubId) {
                alert('Por favor, selecione a PUBLICAÇÃO.');
                return;
            }
            if (!arqId) {
                alert('Por favor, selecione o ARQUIVO PENDENTE.');
                return;
            }
            if (!dataPub) {
                alert('Por favor, informe a DATA DE PUBLICAÇÃO.');
                return;
            }
            if (!rotulo || rotulo.trim() === '') {
                alert('Por favor, informe o RÓTULO DO ARQUIVO.');
                return;
            }
            if (!file.files || file.files.length === 0) {
                alert('Por favor, anexe o ARQUIVO REVISADO em PDF.');
                return;
            }

            var formData = new FormData(form[0]);
            formData.append('action', 'publicacoes_aprovar');
            if (nonce) formData.append('_wpnonce', nonce);

            var origHtml = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Publicando...');

            $.ajax({
                type: 'POST',
                url: ajaxUrl,
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                dataFilter: extractJsonFilter,
                success: function (res) {
                    btn.prop('disabled', false).html(origHtml);
                    if (res && res.status) {
                        alert(res.aprovarArquivoPublicacao ? res.aprovarArquivoPublicacao.msg : 'Arquivo publicado com sucesso!');
                        form[0].reset();
                        window.location.reload();
                    } else {
                        var msg = (res && res.aprovarArquivoPublicacao && res.aprovarArquivoPublicacao.msg) ? res.aprovarArquivoPublicacao.msg : (res.msg || 'Erro ao aprovar publicação.');
                        alert(msg);
                    }
                },
                error: function (xhr) {
                    btn.prop('disabled', false).html(origHtml);
                    alert(formatAjaxError(xhr, 'Erro na comunicação com o servidor.'));
                }
            });
        });
    });
})(jQuery);
