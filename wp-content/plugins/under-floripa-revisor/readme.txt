=== Revisor Under Floripa ===
Requires at least: 6.5
Requires PHP: 8.1
Stable tag: 1.5.0
License: GPL-2.0-or-later

Revisão de ortografia, gramática e estilo da casa com o Claude, no editor de blocos. As correções aparecem como sugestões para aceitar ou ignorar.

== Instalação ==
1. Plugins › Adicionar novo › Enviar plugin › escolha o .zip › Instalar › Ativar.
2. Configurações do site › Claude (IA) › cole a chave da API Anthropic › Atualizar. O modelo, o esforço e o estilo da casa ficam em Configurações › Revisor Under Floripa.
3. No editor do post, clique no ícone ABC no topo (ou ⋮ › Revisar texto) e em "Revisar texto".

== Observações ==
* Os textos do plugin seguem o idioma do perfil de cada usuário (português ou inglês). As explicações das correções são sempre em português.
* A chave também pode ficar no wp-config.php: define( 'UNDER_FLORIPA_REVISOR_API_KEY', 'sk-ant-...' );
* Cada revisão é um pedido à API, cobrado na conta Anthropic.
* Revisa título, parágrafos, títulos de seção, listas, citações, legendas e botões.
* Se o post não tiver resumo (excerpt) ou tags, sugere um resumo de até 160 caracteres e de 3 a 8 tags, reaproveitando as tags que já existem no site. Dá para editar o resumo e desmarcar tags antes de aceitar.
* Título e linha fina não podem estar em caixa alta. Notícias (não resenhas) começam com a linha fina: um título H2 que complementa o título, sem negrito e sem itálico. Se o post não começa assim, o painel mostra um aviso com o botão "Transformar em H2".
