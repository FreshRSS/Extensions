# Unsafe Autologin

You can install this extension to bring back unsafe autologin functionality after enabling it.

This extension should not be used on public multi-user instances.
It is especially advised to not use this extension, unless only as a last resort, since your password may end up in plaintext in server logs.
The login links are not protected by the Form Captcha extension.

## Changelog

* 1.0.4 [2026-12-08]
	* Compatibility with the session cookie names specific to each instance of FreshRSS 1.31.1
* 1.0.3 [2026-12-06]
	* Refuse disabled users, like the login form of FreshRSS
	* Log failed logins with the IP address in the log of FreshRSS and answer them with HTTP 403, like the login form of FreshRSS (e.g. for fail2ban)
* 1.0.2 [2026-10-15]
	* Refactor registerHook calls to use first class callable syntax available starting from PHP 8.1+
* 1.0.1 [2026-03-14]
	* Ensure controller is hooked properly, even when other extensions are also hooking the same controller, by using new `Minz_HookType::ActionExecute` hook
* 1.0.0 [2025-11-23]
	* Initial release
