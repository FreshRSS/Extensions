<?php

return [
	'share' => [
		'feedback' => [
			'failed' => 'No se puede enviar el correo; contacta con tu administrador.',
			'fields_required' => 'Todos los campos son obligatorios.',
			'sent' => 'Se envió el correo.',
		],
		'form' => [
			'cancel' => 'Cancelar',
			'content' => 'Contenido',
			'content_default' => "Hola:\n\n¡Puede que este artículo te parezca muy interesante!\n\n%s – %s\n\n---\n\nEste correo lo ha enviado %s a través de %s ( %s )",
			'send' => 'Enviar',
			'subject' => 'Asunto',
			'subject_default' => '¡Este artículo me pareció interesante!',
			'to' => 'Para',
		],
		'intro' => 'Vas a compartir este artículo por correo: «<strong>%s</strong>»',
		'title' => 'Compartir un artículo por correo',
		'manage' => [
			'default_recipient' => 'Destinatario predeterminado',
			'default_recipient_help' => 'Rellena el campo «Para» al compartir un artículo. Déjalo vacío para no tener destinatario predeterminado.',
			'mailer' => 'Sistema de envío de correo',
			'mail' => 'PHP <code>mail()</code>',
			'smtp' => 'SMTP (enviar desde %s)',
			'error' => 'Error',
			'help' => 'Cambia entre PHP <code>mail()</code> y una conexión SMTP en <kbd>config.php</kbd>: consulta la <a href="https://freshrss.github.io/FreshRSS/en/admins/05_Configuring_email_validation.html#configure-the-smtp-server" target="_blank">documentación</a>'
		],
	],
];
