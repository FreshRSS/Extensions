<?php

declare(strict_types=1);

final class WordHighlighterExtension extends Minz_Extension
{
	public string $word_highlighter_conf = '';
	public bool $enable_in_article = false;
	public bool $enable_logs = false;
	public bool $case_sensitive = false;
	public bool $separate_word_search = false;

	/**
	 * @throws FreshRSS_Context_Exception
	 * @throws Minz_ConfigurationNamespaceException
	 * @throws Minz_PermissionDeniedException
	 */
	#[\Override]
	public function init(): void {
		$this->registerTranslates();
		$this->registerHook(Minz_HookType::JsVars, $this->jsVars(...));
		$this->migrateLegacyFiles(retry: false);

		// register CSS for WordHighlighter:
		Minz_View::appendStyle($this->getFileUrl('style.css'));

		Minz_View::appendScript($this->getFileUrl('mark.min.js'), cond: false, defer: false, async: false);

		Minz_View::appendScript($this->getFileUrl('word-highlighter.js'));
	}

	/**
	 * @param array<string,mixed> $vars
	 * @return array<string,mixed>
	 */
	public function jsVars(array $vars): array {
		$name = $this->getName();
		// $vars values are mixed; copy an existing array before adding the configuration key.
		$extensionVars = [];
		if (isset($vars[$name]) && is_array($vars[$name])) {
			$extensionVars = $vars[$name];
		}
		$extensionVars['configuration'] = $this->getWordHighlighterConfiguration();
		$vars[$name] = $extensionVars;
		return $vars;
	}

	/**
	 * @throws FreshRSS_Context_Exception
	 * @throws Minz_ConfigurationNamespaceException
	 * @throws Minz_PermissionDeniedException
	 */
	#[\Override]
	public function handleConfigureAction(): void {
		$this->registerTranslates();
		$this->migrateLegacyFiles(retry: true);

		if (Minz_Request::isPost()) {
			// setUserConfigurationValue() saves on every call. Edge has no multi-key
			// write, so the flat keys are stored one at a time.
			$this->setUserConfigurationValue(
				'words',
				$this->normalizeWords(preg_split('/\r\n|\n|\r/', Minz_Request::paramString('words_list', true)) ?: [])
			);
			$this->setUserConfigurationValue('enable_in_article', Minz_Request::paramBoolean('enable-in-article'));
			$this->setUserConfigurationValue('enable_logs', Minz_Request::paramBoolean('enable_logs'));
			$this->setUserConfigurationValue('case_sensitive', Minz_Request::paramBoolean('case_sensitive'));
			$this->setUserConfigurationValue('separate_word_search', Minz_Request::paramBoolean('separate_word_search'));
		}

		$configuration = $this->getWordHighlighterConfiguration();
		$this->word_highlighter_conf = implode("\n", $configuration['words']);
		$this->enable_in_article = $configuration['enable_in_article'];
		$this->enable_logs = $configuration['enable_logs'];
		$this->case_sensitive = $configuration['case_sensitive'];
		$this->separate_word_search = $configuration['separate_word_search'];
	}

	/**
	 * Settings from the user configuration, or from the legacy per-user files
	 * (`static/config.<user>.json` of 0.0.2 to 0.0.5, `static/config-words.<user>.txt` before) until they are copied or saved once.
	 * @return array{words:list<string>,enable_in_article:bool,enable_logs:bool,case_sensitive:bool,separate_word_search:bool}
	 */
	private function getWordHighlighterConfiguration(): array {
		$storedWords = $this->getUserConfigurationArray('words');
		if ($storedWords === null) {
			$current_user = Minz_User::name() ?? '';
			if ($current_user === '') {
				$current_user = Minz_Session::paramString('currentUser');
			}
			$configuration = $this->readLegacyConfiguration($current_user) ?? [];
		} else {
			$configuration = [
				'words' => $storedWords,
				'enable_in_article' => $this->getUserConfigurationBool('enable_in_article'),
				'enable_logs' => $this->getUserConfigurationBool('enable_logs'),
				'case_sensitive' => $this->getUserConfigurationBool('case_sensitive'),
				'separate_word_search' => $this->getUserConfigurationBool('separate_word_search'),
			];
		}
		return $this->normalizeConfiguration($configuration);
	}

	/**
	 * @param array<mixed> $configuration
	 * @return array{words:list<string>,enable_in_article:bool,enable_logs:bool,case_sensitive:bool,separate_word_search:bool}
	 */
	private function normalizeConfiguration(array $configuration): array {
		return [
			'words' => $this->normalizeWords(is_array($configuration['words'] ?? null) ? $configuration['words'] : []),
			'enable_in_article' => ($configuration['enable_in_article'] ?? false) === true,
			'enable_logs' => ($configuration['enable_logs'] ?? false) === true,
			'case_sensitive' => ($configuration['case_sensitive'] ?? false) === true,
			'separate_word_search' => ($configuration['separate_word_search'] ?? false) === true,
		];
	}

	/**
	 * Versions up to 0.0.5 saved the settings of each user in `static/config.<user>.json` and `static/config.<user>.js`
	 * (before 0.0.2: `static/config-words.<user>.txt` and `static/config-words.<user>.js`),
	 * and FreshRSS serves the `.js` files of `static/` to anyone (`p/ext.php`), so anyone knowing a username could read the words.
	 * Once after the update, at the first page of any logged-in user (FreshRSS has no hook for the update of an extension),
	 * the settings of every user are copied into that user's configuration if it has no words yet
	 * (also for users who have the extension disabled, for when they enable it), then the files are deleted (also those of deleted users).
	 * Nothing is written for an anonymous reader. Once no file is left, this costs one `scandir()` of `static/` per page.
	 * Files that are left (e.g. read-only extension folder, or a user configuration that cannot be saved) are named in the logs (of the administrators),
	 * and remembered in the system configuration of the extension, so that pages do not try them again until they change:
	 * only the configuration page of the extension does (e.g. after fixing the permissions).
	 * @param bool $retry also try the files left at the last try, and name them again in the logs if they are still left
	 * @throws FreshRSS_Context_Exception
	 * @throws Minz_ConfigurationNamespaceException
	 * @throws Minz_PermissionDeniedException
	 */
	private function migrateLegacyFiles(bool $retry): void {
		if (!FreshRSS_Auth::hasAccess()) {
			return;
		}
		$legacyFiles = $this->findLegacyFiles();
		$fileNames = array_merge([], ...array_values($legacyFiles));
		sort($fileNames);
		$filesLeftBefore = $this->getSystemConfigurationArray('legacy_files_left');
		$staticPath = join_path($this->getPath(), 'static');
		// Nothing left, or only the files left at the last try
		if ($fileNames === ($filesLeftBefore ?? []) && ($fileNames === [] || !$retry)) {
			return;
		}

		foreach ($legacyFiles as $username => $files) {
			$paths = array_map(static fn(string $file): string => join_path($staticPath, $file), $files);
			// Keep the files if one cannot be read (then not served either), or if the settings cannot be saved
			if (array_filter($paths, static fn(string $path): bool => !is_readable($path)) === [] && $this->copyLegacyConfiguration((string)$username)) {
				foreach ($paths as $path) {
					@unlink($path);
				}
			}
		}

		$filesLeft = array_merge([], ...array_values($this->findLegacyFiles()));
		sort($filesLeft);
		if ($filesLeft !== [] && ($filesLeft !== ($filesLeftBefore ?? []) || $retry)) {
			// Relative to the `extensions` folder (no full path of the server in the logs)
			$folder = basename($this->getPath()) . '/static/';
			$message = 'Word highlighter: the settings of previous versions, which anyone can read, could not be moved: delete these files by hand: ' .
				implode(', ', array_map(static fn(string $file): string => $folder . $file, $filesLeft));
			Minz_Log::warning($message, ADMIN_LOG);
			if (FreshRSS_Auth::hasAccess('admin')) {
				// Also in the log of the current user, shown in FreshRSS; not for other users, as the file names contain usernames
				Minz_Log::warning($message);
			}
		}
		if ($filesLeft !== ($filesLeftBefore ?? [])) {
			$this->setSystemConfigurationValue('legacy_files_left', $filesLeft === [] ? null : $filesLeft);
		}
	}

	/**
	 * Files of previous versions in `static/`, by username.
	 * @return array<string,list<string>>
	 */
	private function findLegacyFiles(): array {
		$legacyFiles = [];
		foreach (scandir(join_path($this->getPath(), 'static')) ?: [] as $file) {
			if (preg_match('/^(?|config\.(.+)\.(?:json|js)|config-words\.(.+)\.(?:txt|js))$/', $file, $matches) === 1) {
				$legacyFiles[$matches[1]][] = $file;
			}
		}
		return $legacyFiles;
	}

	/**
	 * Copy the settings of the files of previous versions into the configuration of a user, if it has no words yet.
	 * @return bool false if they could not be saved, or the configuration of the user cannot be read (the files are then kept)
	 * @throws FreshRSS_Context_Exception
	 * @throws Minz_ConfigurationNamespaceException
	 */
	private function copyLegacyConfiguration(string $username): bool {
		$userPath = join_path(USERS_PATH, $username);
		if (!FreshRSS_user_Controller::checkUsername($username) || !is_dir($userPath)) {
			return true;	// Deleted user: only delete the files
		}
		if (!is_readable(join_path($userPath, 'config.php'))) {
			// E.g. a user created by a CLI command run as root: not a deleted user, and loading would give the default configuration
			return false;
		}
		$legacyConfiguration = $this->readLegacyConfiguration($username);
		if ($legacyConfiguration === null) {
			return true;	// Nothing to copy, e.g. a `.js` without its `.json` (0.0.5 always wrote both)
		}
		$configuration = $this->normalizeConfiguration($legacyConfiguration);

		if ($username === Minz_User::name()) {
			// The configuration of the current request, which FreshRSS may save again later in the request
			if ($this->getUserConfigurationArray('words') !== null) {
				return true;
			}
			// The words last: they tell that the settings have been copied
			foreach (['enable_in_article', 'enable_logs', 'case_sensitive', 'separate_word_search', 'words'] as $key) {
				$this->setUserConfigurationValue($key, $configuration[$key]);
			}
			// setUserConfigurationValue() does not tell whether saving worked
			return FreshRSS_Context::userConf()->save();
		}

		// Another user, as FreshRSS_user_Controller::updateUser() does
		$userConfiguration = FreshRSS_UserConfiguration::getForUser($username);
		if ($userConfiguration === null) {
			return false;
		}
		$extensions = $userConfiguration->hasParam('extensions') ? $userConfiguration->extensions : [];
		$settings = $extensions[$this->getName()] ?? [];
		if (is_array($settings['words'] ?? null)) {
			return true;
		}
		$extensions[$this->getName()] = array_merge($settings, $configuration);
		$userConfiguration->extensions = $extensions;
		return $userConfiguration->save();
	}

	/**
	 * Settings of a user in the files of previous versions (never written now), or null if there are none.
	 * @return array<mixed>|null
	 */
	private function readLegacyConfiguration(string $username): ?array {
		if (!FreshRSS_user_Controller::checkUsername($username)) {
			return null;
		}

		$staticPath = join_path($this->getPath(), 'static');
		$configFileJson = join_path($staticPath, 'config.' . $username . '.json');
		if (!is_file($configFileJson) || !is_readable($configFileJson)) {
			// Before 0.0.2: only the words, one per line, without those of one character; the options were those of the defaults
			$wordsFile = join_path($staticPath, 'config-words.' . $username . '.txt');
			$words = is_file($wordsFile) && is_readable($wordsFile) ? file_get_contents($wordsFile) : false;
			if (!is_string($words)) {
				return null;
			}
			return ['words' => array_filter(preg_split('/\r\n|\n|\r/', $words) ?: [], static fn(string $word): bool => strlen(trim($word)) > 1)];
		}

		try {
			$legacyConfiguration = json_decode(file_get_contents($configFileJson) ?: '', true, 8, JSON_THROW_ON_ERROR);
		} catch (JsonException $exception) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			// Ignore invalid legacy configuration.
			return [];
		}

		return is_array($legacyConfiguration) ? $legacyConfiguration : [];
	}

	/**
	 * @param array<mixed> $words
	 * @return list<string>
	 */
	private function normalizeWords(array $words): array {
		$result = [];
		foreach ($words as $word) {
			if (is_string($word) && trim($word) !== '') {
				$result[] = trim($word);
			}
		}
		return array_values(array_unique($result));
	}
}
