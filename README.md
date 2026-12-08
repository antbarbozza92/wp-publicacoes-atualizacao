# WP-Publicações — UEMASUL

**Versão:** 2.1.6  
**Compatibilidade:** WordPress 6.x+ | PHP 8.1+ / PHP 8.2+ / PHP 8.3+ / PHP 8.5  
**Ambiente:** Homologação e Produção  
**Desenvolvimento:** SEATI — Secretaria Adjunta de Tecnologia da Informação / UEMASUL  

---

## 📌 1. Visão Geral

O **WP-Publicações** é o módulo oficial da **Universidade Estadual da Região Tocantina do Maranhão (UEMASUL)** para gerenciamento, controle setorial, aprovação formal e publicação eletrônica de documentos institucionais, incluindo:

- **Editais** (Processos seletivos, concursos, chamadas públicas);
- **Portarias** institucionais e setoriais;
- **Resoluções** dos conselhos universitários (CONSUN / CONSEPE);
- **Seletivos e Concursos**;
- **Convênios e Termos de Estágio**.

O módulo oferece separação estrita por setores/pró-reitorias, fluxo de homologação em duas etapas (Fluxo 1 e Fluxo 2), visualizador integrado de PDF em modal (com rolagem nativa e sem necessidade de download forçado), métricas automáticas de downloads sincronizadas em tempo real e barreira de segurança contra uploads maliciosos.

---

## 👥 2. Perfis de Usuário e Matriz de Permissões (ACL)

O plugin registra e mantém automaticamente no WordPress as permissões e papéis necessários:

| Papel (Role) | Slug WordPress | Finalidade Institucional | Capacidades (Capabilities) Concedidas |
| :--- | :--- | :--- | :--- |
| **PUB Secretarias** | `user-pub` | Publicador de setor / Pró-Reitoria | `read`, `level_0`, `manage_publicacoes`, `upload_files`, `edit_posts` |
| **ADMPUB Secretarias** | `user-admpub` | Administrador de Publicações da Reitoria / SEATI | `read`, `level_0`, `manage_publicacoes`, `approve_publicacoes`, `upload_files`, `edit_posts` |
| **Administrador** | `administrator` | Administração Geral do Portal | Todas as capacidades nativas + `manage_publicacoes`, `approve_publicacoes`, `upload_files` |

### ⚙️ Comportamento por Perfil:
1. **`user-pub` (PUB Secretarias):**
   - Acesso exclusivo ao menu **Publicações**.
   - Publica dentro do seu setor de trabalho vinculado em seu perfil de usuário. Caso ainda não tenha setor fixado, pode selecionar o setor no momento do cadastro.
   - Envia documentos no **Fluxo 1** (rascunhos DOC, DOCX, ODT ou PDF para revisão) ou publica diretamente no **Fluxo 2** (quando permitido pelo tipo documental).
2. **`user-admpub` (ADMPUB Secretarias):**
   - Acesso irrestrito a todos os setores institucionais e aba **SETORES**.
   - Acesso ao painel de **Aprovação de Publicações**, podendo homologar rascunhos, definir rótulos públicos e anexar os PDFs finais revisados.
   - Pode publicar diretamente para qualquer setor através de seletor dinâmico no formulário de Nova Publicação.
   - Pode editar publicações cadastradas por qualquer usuário e adicionar arquivos avulsos (retificações, erratas, resultados).

---

## 🔄 3. Fluxos de Trabalho (Workflows) e Painel Administrativo

### Fluxo 1 — Envio Setorial com Revisão e Homologação
1. O colaborador setorial acessa **Publicações > NOVA PUBLICAÇÃO**.
2. Seleciona um tipo documental do Fluxo 1 (ex.: *EDITAIS*, *SELETIVOS*, *CONCURSOS*).
3. Preenche Título, Resumo, Período de vigência (se edital) e anexa o arquivo original (formatos: `.doc`, `.docx`, `.odt` ou `.pdf`).
4. O arquivo é validado por assinatura binária (MIME-type) e armazenado com segurança em `wp-content/uploads/publicacoes/arquivos/` (sem risco de colisão de nomes físicos).
5. Notificação por e-mail é enviada aos administradores de forma não-bloqueante (`wp_publicacoes_notificar_email`).
6. A equipe da Reitoria / ADMPUB acessa o painel **APROVAR PUBLICAÇÃO** (ou clica no botão de atalho **"Aprovar"** diretamente no card da publicação pendente), seleciona a publicação no **Seletor Visual Completo com busca instantânea** (que exibe o título integral sem cortes, setor, data e quantidade de arquivos), confere os dados e baixa o rascunho original, informa a data oficial de publicação, o rótulo público (ex.: *Edital nº 01/2026 - Abertura*) e envia o PDF final assinado.
7. O PDF oficial é armazenado em `wp-content/uploads/publicacoes/publicados/` e passa a constar instantaneamente no portal público.

### Fluxo 2 — Publicação Direta de Documentos Oficiais
1. Utilizado para documentos que já nascem em formato final assinado (ex.: *PORTARIAS*, *RESOLUÇÕES*, *CONVÊNIOS*).
2. O usuário preenche Título, Resumo, Rótulo do Arquivo, Data de Publicação e anexa diretamente o arquivo em `.pdf`.
3. O documento é disponibilizado imediatamente no portal e registrado em `wp_publicacoes_publicados`.

### Filtros Combinados no Painel Administrativo ("PUBLICAÇÕES CADASTRADAS")
- Filtro multi-critério combinável por **Ano**, **Tipo de Publicação**, **Setor**, **Status** (*Publicado* ou *Aguardando Aprovação*) e **Busca por palavra-chave** (título ou resumo).
- Sincronização automática em tempo real do contador de downloads de cada arquivo publicado a cada 5 segundos e ao alternar abas (`publicacoes_get_downloads_counts`).

---

## 🗄️ 4. Estrutura e Resiliência do Banco de Dados

O plugin opera com prefixo dinâmico `$wpdb->prefix`:

- **`{prefix}publicacoes`:** Metadados da publicação (`id`, `titulo`, `resumo`, `data_inicio`, `data_termino`, `usuario_id`, `tipo_documento_id`, `setor_id`, `_status`, `_datahora`).
- **`{prefix}publicacoes_arquivos`:** Fila de arquivos e rascunhos vinculados (`id`, `publicacao_id`, `descricao`, `nome_arquivo`, `nome_fisico`, `extensao`, `tamanho`, `usuario_id`, `_status`).
- **`{prefix}publicacoes_publicados`:** Arquivos finais oficiais visíveis ao público (`id`, `arquivos_id`, `rotulo_arquivo`, `nome_arquivo`, `nome_fisico`, `extensao`, `tamanho`, `_data_publicacao`, `downloads_count`).
- **`{prefix}publicacoes_setor`:** Setores, centros e pró-reitorias cadastradas (`id`, `nome`).
- **`{prefix}publicacoes_tipo_documento`:** Tipos documentais (`id`, `nome`, `_fluxo`, `_status`).

### Auto-Migração e Compatibilidade com Bancos Legados:
- **Coluna `downloads_count`:** Verificada e criada automaticamente em `{prefix}publicacoes_publicados` via `GetData::hasDownloadsCol()`.
- **Normalização Unicode e Auto-Upgrade (`utf8mb4`):** Textos colados do Microsoft Word (travessões `–`/`—`, aspas curvas `“”`) são normalizados automaticamente via `wp_publicacoes_normalizar_texto()`, e tabelas legadas (`latin1` / `varchar(45)`) são convertidas/expandidas automaticamente via `wp_publicacoes_safe_insert()`.

---

## 💻 5. Shortcode e Recursos do Portal Frontend

Para exibir a central pública de publicações em qualquer página institucional:

```html
[wp_publicacoes]
```

### Parâmetros Suportados:
- `tipo=""` : Filtra por ID do tipo de documento (ex.: `[wp_publicacoes tipo="1"]` para apenas Editais).
- `setor=""` : Filtra por ID de setor (ex.: `[wp_publicacoes setor="2"]`).
- `limite=""` : Quantidade de registros por página (padrão: `10`).
- `busca="sim|nao"` : Exibe ou oculta o formulário de filtros e busca em tempo real.

### Funcionalidades do Portal Público:
- **Visualizador de PDF Integrado (`#pdfPreviewModal`):** Disponível para todos os arquivos PDF publicados (tanto do Fluxo 1 quanto do Fluxo 2), utilizando modal próprio livre de conflito com `.modal-backdrop` do Bootstrap, permitindo rolagem completa das páginas e abertura em nova aba.
- **Contabilização Exata de Downloads:** Incrementa exatamente +1 por download tanto ao clicar em **"Baixar"** na listagem quanto no botão **"Baixar PDF"** dentro do modal de visualização (utilizando `fetch` com `keepalive: true` e bloqueio de duplo disparo).

---

## 🔒 6. Segurança e Validações

- **Proteção CSRF / Nonce:** Todas as ações AJAX são protegidas por nonces do WordPress (`wp_publicacoes_admin_nonce`).
- **Roteamento 100% via `admin-ajax.php` Relativo:** Todas as requisições administrativas e públicas trafegam pelo manipulador nativo `wp-admin/admin-ajax.php` relativo ao domínio/protocolo atual, evitando bloqueios de WAF, CORS ou Mixed Content em produção (`www.uemasul.edu.br`).
- **Buffer Limpo de Resposta JSON:** Uso de `ob_start()` e `wp_publicacoes_send_json()` no servidor aliado a `dataFilter` no cliente para garantir respostas JSON íntegras em PHP 8.1/8.2/8.3/8.5.
- **Validação de Assinatura MIME:** Arquivos sofrem inspeção binária com `finfo_file()` e `mime_content_type()` (sem uso da função depreciada `finfo_close()`).
- **Prevenção de SQL Injection:** Consultas parametrizadas via `$wpdb->prepare()`.

---

## 🚀 7. Checklist de Deploy para Produção

1. Enviar/extrair o pacote `wp-publicacoes.zip` em `wp-content/plugins/wp-publicacoes/` no servidor de produção.
2. Caso o tema ativo possua cópia própria da classe `Publicacoes.php` (ex.: `wp-content/themes/uemasul2018/Publicacoes.php`), atualizar também esse arquivo para manter paridade de métodos (`getArquivosPublicados`, `registrarDownload`, `hasDownloadsCol`, `enviarNotificacaoEmail`).
3. Certificar-se de que os diretórios de upload possuem permissão de escrita pelo servidor web (`www-data`):
   ```bash
   mkdir -p wp-content/uploads/publicacoes/arquivos/
   mkdir -p wp-content/uploads/publicacoes/publicados/
   chown -R www-data:www-data wp-content/uploads/publicacoes/
   chmod -R 775 wp-content/uploads/publicacoes/
   ```
4. Limpar o cache do navegador (`Ctrl+F5`) após a atualização para carregar as versões `2.1.6` dos scripts administrativos e públicos.
