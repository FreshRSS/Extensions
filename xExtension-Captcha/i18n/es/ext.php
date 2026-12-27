<?php

return array(
	'form_captcha' => array(
		'protected_pages' => 'Páginas protegidas',
		'pages' => array(
			'register' => 'Registro',
			'login' => 'Inicio de sesión',
		),
		'captcha_provider' => 'Proveedor de CAPTCHA',
		'providers' => array(
			'none' => 'Ninguno',
			'site_key' => array(
				'label' => 'Clave del sitio (pública)',
				'placeholder' => 'Introduce aquí la clave del sitio…',
			),
			'secret_key' => array(
				'label' => 'Clave secreta (privada)',
				'placeholder' => 'Introduce aquí la clave secreta…',
			),
			'min_score' => array(
				'label' => 'Puntuación mínima',
				'help' => 'De 0.0 (muy probablemente un bot) a 1.0 (muy probablemente una persona). Google recomienda 0.5.',
			),
		),
		'invalid_captcha' => 'Captcha no válido, inténtalo de nuevo.',
		'clear_fields' => 'Vaciar los campos',
		'ext_must_be_enabled' => 'La extensión debe estar activada para que la página de configuración funcione correctamente.',
		'help' => array(
			'turnstile' => '<a target="_blank" href="https://www.cloudflare.com/application-services/products/turnstile/">Sitio web de Turnstile</a> | <a target="_blank" href="https://www.cloudflare.com/privacypolicy/">Política de privacidad de Cloudflare</a> | <a target="_blank" href="https://www.cloudflare.com/website-terms/">Términos del servicio de Cloudflare</a>',
			'recaptcha' => '<a target="_blank" href="https://developers.google.com/recaptcha">Sitio web de reCAPTCHA</a> | <a target="_blank"href="https://policies.google.com/privacy">Política de privacidad de Google</a> | <a target="_blank" href="https://policies.google.com/terms">Términos del servicio de Google</a>',
			'hcaptcha' => '<a target="_blank" href="https://www.hcaptcha.com/">Sitio web de hCaptcha</a> | <a target="_blank" href="https://www.hcaptcha.com/privacy">Política de privacidad de hCaptcha</a> | <a target="_blank" href="https://www.hcaptcha.com/terms">Términos del servicio de hCaptcha</a>',
		),
		'send_client_ip' => 'Enviar la dirección IP del cliente',
	),
);
