<?php

return array(
	'form_captcha' => array(
		'protected_pages' => 'Páginas protegidas',
		'pages' => array(
			'register' => 'Registo',
			'login' => 'Entrar',
		),
		'captcha_provider' => 'Fornecedor de CAPTCHA',
		'providers' => array(
			'none' => 'Nenhum',
			'site_key' => array(
				'label' => 'Chave do site (pública)',
				'placeholder' => 'Introduza aqui a chave do site…',
			),
			'secret_key' => array(
				'label' => 'Chave secreta (privada)',
				'placeholder' => 'Introduza aqui a chave secreta…',
			),
			'min_score' => array(
				'label' => 'Pontuação mínima',
				'help' => 'De 0.0 (muito provavelmente um bot) a 1.0 (muito provavelmente um humano). A Google recomenda 0.5.',
			),
		),
		'invalid_captcha' => 'CAPTCHA inválido, tente novamente.',
		'clear_fields' => 'Limpar campos',
		'ext_must_be_enabled' => 'A extensão tem de estar ativada para a página de configuração funcionar corretamente.',
		'help' => array(
			'turnstile' => '<a target="_blank" href="https://www.cloudflare.com/application-services/products/turnstile/">Site do Turnstile</a> | <a target="_blank" href="https://www.cloudflare.com/privacypolicy/">Política de privacidade da Cloudflare</a> | <a target="_blank" href="https://www.cloudflare.com/website-terms/">Termos de serviço da Cloudflare</a>',
			'recaptcha' => '<a target="_blank" href="https://developers.google.com/recaptcha">Site do reCAPTCHA</a> | <a target="_blank"href="https://policies.google.com/privacy">Política de privacidade da Google</a> | <a target="_blank" href="https://policies.google.com/terms">Termos de serviço da Google</a>',
			'hcaptcha' => '<a target="_blank" href="https://www.hcaptcha.com/">Site do hCaptcha</a> | <a target="_blank" href="https://www.hcaptcha.com/privacy">Política de privacidade do hCaptcha</a> | <a target="_blank" href="https://www.hcaptcha.com/terms">Termos de serviço do hCaptcha</a>',
		),
		'send_client_ip' => 'Enviar o endereço IP do cliente',
	),
);
