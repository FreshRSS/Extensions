<?php

return array(
	'llm_classification' => array(
		'api' => array(
			'title' => 'Configuração da API',
			'url' => 'URL da API',
			'url_help' => 'URL base de uma API compatível com OpenAI (ex.: <code>https://api.openai.com/v1</code>)',
			'key' => 'Chave da API',
			'key_help' => 'Token Bearer para autenticação',
			'model' => 'Modelo',
			'model_help' => 'Nome do modelo (ex.: gpt-4o-mini)',
			'timeout' => 'Tempo limite (segundos)',
			'max_tokens' => 'Máximo de tokens de resposta',
			'max_tokens_help' => 'Número máximo de tokens que o LLM pode gerar (0 = predefinição do fornecedor)',
			'max_retries' => 'Máximo de novas tentativas',
			'max_retries_help' => 'Número de novas tentativas em caso de erros temporários (tempo esgotado, resposta inválida, 500). 0 = sem novas tentativas.',
			'allow_thinking' => 'Permitir o modo de raciocínio<br />(se disponível)',
			'allow_thinking_help' => 'Permite o modo de raciocínio (<i>reasoning</i>) nos modelos que o suportam. Desmarque para o desativar, por exemplo, para obter respostas mais curtas.',
		),
		'prompts' => array(
			'title' => 'Prompts',
			'system' => 'Prompt de sistema (só de leitura)',
			'user' => 'Prompt do utilizador',
			'user_help' => 'Marcadores disponíveis:  <code>{title}</code>, <code>{content}</code>, <code>{author}</code>, <code>{url}</code>, <code>{feed_url}</code>, <code>{feed_name}</code>, <code>{date}</code>, <code>{tags}</code>',
			'max_content_length' => 'Comprimento máximo do conteúdo (caracteres)',
			'max_content_length_help' => 'Número máximo de caracteres do marcador {content} (0 = ilimitado)',
		),
		'tags' => array(
			'title' => 'Classificação por etiquetas',
			'enable' => 'Ativar a classificação por etiquetas',
			'prefix' => 'Prefixo das etiquetas',
			'prefix_help' => 'Prefixo acrescentado a cada etiqueta devolvida pelo LLM (ex.: "llm/")',
			'allowed' => 'Etiquetas permitidas (uma por linha)',
			'allowed_help' => 'Se estiver preenchido, só estas etiquetas são aceites na resposta do LLM. Vazio = todas as etiquetas permitidas.',
		),
		'filter' => array(
			'title' => 'Condições para etiquetar',
			'search' => 'Filtros de pesquisa',
			'search_help' => 'Classificar só os artigos que correspondam a pelo menos um destes filtros. Deixe em branco para classificar todos os artigos.',
		),
		'default_prompt' => 'Classifique o seguinte artigo.

Título: {title}
Autor: {author}
Data: {date}
URL: {url}
Feed: {feed_name} ({feed_url})
Etiquetas existentes: {tags}

Conteúdo:
{content}',
	),
);
