<?php

return array(
	'llm_classification' => array(
		'api' => array(
			'title' => 'Configuración de la API',
			'url' => 'URL de la API',
			'url_help' => 'URL base de una API compatible con OpenAI (p. ej., <code>https://api.openai.com/v1</code>)',
			'key' => 'Clave de la API',
			'key_help' => 'Token Bearer para la autenticación',
			'model' => 'Modelo',
			'model_help' => 'Nombre del modelo (p. ej., gpt-4o-mini)',
			'timeout' => 'Tiempo de espera (segundos)',
			'max_tokens' => 'Máximo de tokens de respuesta',
			'max_tokens_help' => 'Número máximo de tokens que puede generar el LLM (0 = valor predeterminado del proveedor)',
			'max_retries' => 'Máximo de reintentos',
			'max_retries_help' => 'Número de reintentos en caso de errores transitorios (tiempo de espera agotado, respuesta no válida, 500). 0 = sin reintentos.',
			'allow_thinking' => 'Permitir el modo de razonamiento<br />(si está disponible)',
			'allow_thinking_help' => 'Permite el modo de razonamiento (<i>reasoning</i>) en los modelos que lo admiten. Desmárcalo para desactivarlo, por ejemplo, para acortar la respuesta.',
		),
		'prompts' => array(
			'title' => 'Prompts',
			'system' => 'Prompt del sistema (solo lectura)',
			'user' => 'Prompt del usuario',
			'user_help' => 'Marcadores disponibles:  <code>{title}</code>, <code>{content}</code>, <code>{author}</code>, <code>{url}</code>, <code>{feed_url}</code>, <code>{feed_name}</code>, <code>{date}</code>, <code>{tags}</code>',
			'max_content_length' => 'Longitud máxima del contenido (caracteres)',
			'max_content_length_help' => 'Número máximo de caracteres para el marcador {content} (0 = sin límite)',
		),
		'tags' => array(
			'title' => 'Clasificación por etiquetas',
			'enable' => 'Activar la clasificación por etiquetas',
			'prefix' => 'Prefijo de las etiquetas',
			'prefix_help' => 'Prefijo que se añade a cada etiqueta del LLM (p. ej., "llm/")',
			'allowed' => 'Etiquetas permitidas (una por línea)',
			'allowed_help' => 'Si se indica, solo se aceptarán estas etiquetas en la respuesta del LLM. Vacío = todas las etiquetas permitidas.',
		),
		'filter' => array(
			'title' => 'Condiciones para etiquetar',
			'search' => 'Filtros de búsqueda',
			'search_help' => 'Clasifica solo los artículos que coincidan con al menos uno de estos filtros. Déjalo vacío para clasificar todos los artículos.',
		),
		'default_prompt' => 'Clasifica el siguiente artículo.

Título: {title}
Autor: {author}
Fecha: {date}
URL: {url}
Fuente: {feed_name} ({feed_url})
Etiquetas existentes: {tags}

Contenido:
{content}',
	),
);
