<?php

return [
	'share' => [
		'feedback' => [
			'failed' => 'E-posta gönderilemedi, lütfen yöneticinizle iletişime geçin.',
			'fields_required' => 'Tüm alanlar zorunludur.',
			'sent' => 'E-posta gönderildi.',
		],
		'form' => [
			'cancel' => 'İptal',
			'content' => 'İçerik',
			'content_default' => "Merhaba,\n\nBu makale ilgini çekebilir!\n\n%s – %s\n\n---\n\nBu e-posta %s tarafından %s ( %s ) üzerinden gönderildi",
			'send' => 'Gönder',
			'subject' => 'Konu',
			'subject_default' => 'Bu makaleyi ilginç buldum!',
			'to' => 'Alıcı',
		],
		'intro' => 'Bu makaleyi e-posta ile paylaşmak üzeresiniz: “<strong>%s</strong>”',
		'title' => 'Bir makaleyi e-posta ile paylaş',
		'manage' => [
			'default_recipient' => 'Varsayılan alıcı',
			'default_recipient_help' => 'Bir makale paylaşılırken “Alıcı” alanını önceden doldurur. Varsayılan alıcı istemiyorsanız boş bırakın.',
			'mailer' => 'Posta sistemi',
			'mail' => 'PHP <code>mail()</code>',
			'smtp' => 'SMTP (%s adresinden gönder)',
			'error' => 'Hata',
			'help' => '<kbd>config.php</kbd> içinde PHP <code>mail()</code>/SMTP bağlantısını değiştirin: bkz. <a href="https://freshrss.github.io/FreshRSS/en/admins/05_Configuring_email_validation.html#configure-the-smtp-server" target="_blank">belgeler</a>'
		],
	],
];
