<?php
declare(strict_types=1);

final class UnsafeAutologinExtension extends Minz_Extension {
	#[\Override]
	public function init(): void {
		$this->registerHook(Minz_HookType::ActionExecute, $this->handleLogin(...));
	}

	/**
	 * @throws FreshRSS_Context_Exception
	 * @throws Minz_ConfigurationNamespaceException
	 * @throws Minz_ConfigurationException
	 * @throws Minz_PermissionDeniedException
	 */
	public function handleLogin(): bool {
		if (!Minz_Request::is('auth', 'login') || FreshRSS_Context::systemConf()->auth_type !== 'form') {
			return true;
		}

		$username = Minz_Request::paramString('u');
		$password = Minz_Request::paramString('p', plaintext: true);

		if ($username === '' || $password === '') {
			return true;
		}

		// Same checks as the login form of FreshRSS
		$config = FreshRSS_user_Controller::checkUsername($username) && FreshRSS_user_Controller::userExists($username) ?
			FreshRSS_UserConfiguration::getForUser($username) : null;

		$s = $config->passwordHash ?? '';
		$ok = $config !== null && $config->enabled && $s !== '' && FreshRSS_FormAuth::checkCredentials($username, $s, $password);

		if ($ok) {
			FreshRSS_Context::initUser($username);
			FreshRSS_FormAuth::deleteCookie();
			Minz_Session::regenerateID(session_name() ?: 'FreshRSS');	// The session cookie has a name specific to each instance since FreshRSS 1.31.1
			Minz_Session::_params([
				Minz_User::CURRENT_USER => $username,
				'passwordHash' => $s,
				'lastReauth' => false,
				'csrf' => false,
			]);
			FreshRSS_Auth::giveAccess();

			Minz_Translate::init(FreshRSS_Context::userConf()->language);

			FreshRSS_UserDAO::touch();

			Minz_Request::good(_t('feedback.auth.login.success'), ['c' => 'index', 'a' => 'index']);
			return false;
		}

		// Same log message and HTTP status as the login form of FreshRSS, e.g. for fail2ban
		$ip_address = Minz_Request::connectionRemoteAddress();
		Minz_Log::warning("Password mismatch for user={$username}, ip_address={$ip_address} (unsafe autologin)");
		Minz_Request::setBadNotification(_t('feedback.auth.login.invalid'));
		Minz_Request::forward(['c' => 'auth', 'a' => 'login'], redirect: true, httpCode: 403);
		return false;
	}
}
