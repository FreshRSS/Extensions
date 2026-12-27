<?php

return [
	'share' => [
		'feedback' => [
			'failed' => 'Não foi possível enviar o email. Contacte o seu administrador.',
			'fields_required' => 'Todos os campos são obrigatórios.',
			'sent' => 'O email foi enviado.',
		],
		'form' => [
			'cancel' => 'Cancelar',
			'content' => 'Conteúdo',
			'content_default' => "Olá,\n\nTalvez ache este artigo bastante interessante!\n\n%s – %s\n\n---\n\nEste email foi enviado por %s através do %s ( %s )",
			'send' => 'Enviar',
			'subject' => 'Assunto',
			'subject_default' => 'Achei este artigo interessante!',
			'to' => 'Para',
		],
		'intro' => 'Está prestes a partilhar este artigo por email: “<strong>%s</strong>”',
		'title' => 'Partilhar um artigo por email',
		'manage' => [
			'default_recipient' => 'Destinatário predefinido',
			'default_recipient_help' => 'Preenche o campo “Para” ao partilhar um artigo. Deixe em branco para não ter um destinatário predefinido.',
			'mailer' => 'Sistema de envio de email',
			'mail' => 'PHP <code>mail()</code>',
			'smtp' => 'SMTP (enviar a partir de %s)',
			'error' => 'Erro',
			'help' => 'Altere a ligação PHP <code>mail()</code>/SMTP em <kbd>config.php</kbd>: consulte a <a href="https://freshrss.github.io/FreshRSS/en/admins/05_Configuring_email_validation.html#configure-the-smtp-server" target="_blank">documentação</a>'
		],
	],
];
