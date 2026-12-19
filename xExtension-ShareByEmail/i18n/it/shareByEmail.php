<?php

return [
	'share' => [
		'feedback' => [
			'failed' => 'L’email non può essere inviata, contatta il tuo amministratore.',
			'fields_required' => 'Tutti i campi sono obbligatori.',
			'sent' => 'L’email è stata inviata.',
		],
		'form' => [
			'cancel' => 'Annulla',
			'content' => 'Contenuto',
			'content_default' => "Ciao,\n\nquesto articolo potrebbe interessarti!\n\n%s – %s\n\n---\n\nQuesta email è stata inviata da %s tramite %s ( %s )",
			'send' => 'Invia',
			'subject' => 'Oggetto',
			'subject_default' => 'Ho trovato interessante questo articolo!',
			'to' => 'A',
		],
		'intro' => 'Stai per condividere questo articolo via email: “<strong>%s</strong>”',
		'title' => 'Condividi un articolo via email',
		'manage' => [
			'default_recipient' => 'Destinatario predefinito',
			'default_recipient_help' => 'Precompila il campo “A” quando condividi un articolo. Lascia vuoto per non avere un destinatario predefinito.',
			'mailer' => 'Sistema di invio',
			'mail' => 'PHP <code>mail()</code>',
			'smtp' => 'SMTP (invio da %s)',
			'error' => 'Errore',
			'help' => 'Per passare da PHP <code>mail()</code> a una connessione SMTP e viceversa, modifica <kbd>config.php</kbd>: vedi la <a href="https://freshrss.github.io/FreshRSS/en/admins/05_Configuring_email_validation.html#configure-the-smtp-server" target="_blank">documentazione</a>'
		],
	],
];
